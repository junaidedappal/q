<?php
ob_start();
include 'includes/header.php';
require 'includes/db.php';

if (!isset($_SESSION['loggedin']) || !in_array($_SESSION['role'], ['admin', 'supervisor'])) {
    header('location: login.php'); exit;
}

$userRole = $_SESSION['role'];
$mentor_id = intval($_GET['mentor_id'] ?? 0);
$month = intval($_GET['month'] ?? date('m'));
$year = intval($_GET['year'] ?? date('Y'));

if ($userRole === 'supervisor') {
    $m_stmt = $conn->prepare("SELECT u.name FROM mentors m JOIN users u ON m.user_id = u.id WHERE m.id = ? AND m.supervisor_id = ?");
    $m_stmt->bind_param("ii", $mentor_id, $_SESSION['id']);
} else {
    $m_stmt = $conn->prepare("SELECT u.name FROM mentors m JOIN users u ON m.user_id = u.id WHERE m.id = ?");
    $m_stmt->bind_param("i", $mentor_id);
}
$m_stmt->execute();
$mentor = $m_stmt->get_result()->fetch_assoc();
if ($userRole === 'supervisor' && !$mentor) {
    header('location: supervisor_monitoring.php');
    exit;
}
$mentor_name = $mentor['name'] ?? 'Unknown Mentor';
?>

<style>
.page-header-gradient {
    background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
}

.table thead th {
    font-size: 0.7rem;
    text-transform: uppercase;
    vertical-align: middle;
}

.header-group-onetime {
    background-color: #fff3cd !important;
    color: #856404;
    text-align: center;
}

.header-group-schedule {
    background-color: #d1e7dd !important;
    color: #0f5132;
    text-align: center;
}
</style>

<div
    class="page-header-gradient text-white p-4 mb-4 rounded-3 shadow-sm d-flex justify-content-between align-items-center">
    <div>
        <h2 class="fw-bold mb-0">Mentor Performance Audit</h2>
        <p class="mb-0 opacity-75">Reviewing: <b><?php echo htmlspecialchars($mentor_name, ENT_QUOTES, 'UTF-8'); ?></b></p>
    </div>
    <a href="supervisor_monitoring.php?month=<?php echo $month; ?>&year=<?php echo $year; ?>"
        class="btn btn-light btn-sm rounded-pill px-3">
        <i class="bi bi-arrow-left"></i> Back to Grid
    </a>
</div>

<!-- COMPACT FILTER BUTTON -->
<div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <button class="btn btn-primary shadow-sm rounded-pill px-4 fw-bold" data-bs-toggle="modal"
        data-bs-target="#auditFilterModal">
        <i class="bi bi-filter-right me-1"></i> Filter These Students
    </button>
    <div class="d-flex flex-wrap gap-2">
        <button id="btnExportExcel" class="btn btn-success btn-sm rounded-pill px-3 fw-bold shadow-sm"
            title="Download the rows matching the current filters as Excel">
            <i class="bi bi-file-earmark-excel-fill me-1"></i> Excel
        </button>
        <button id="btnExportPdf" class="btn btn-danger btn-sm rounded-pill px-3 fw-bold shadow-sm"
            title="Download the rows matching the current filters as PDF">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i> PDF
        </button>
    </div>
</div>

<div class="card shadow border-0">
    <div class="card-body p-3">
        <div class="table-responsive">
            <table id="auditTable" class="table table-hover align-middle mb-0" style="width:100%">
                <thead>
                    <tr>
                        <th rowspan="2">Sl</th>
                        <th rowspan="2">Student</th>
                        <th rowspan="2">Status</th>
                        <th rowspan="2">Fee</th>
                        <th colspan="3" class="header-group-schedule">Active Schedule</th>
                        <th colspan="3" class="header-group-onetime">Onboarding</th>
                        <th rowspan="2" class="text-end">View</th>
                    </tr>
                    <tr>
                        <th class="text-center bg-light">Dates</th>
                        <th class="text-center bg-light">Hours</th>
                        <th class="text-center bg-light">Exam</th>
                        <th class="text-center bg-light">Mat.</th>
                        <th class="text-center bg-light">Grp</th>
                        <th class="text-center bg-light">Teams</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- READ-ONLY FILTER MODAL -->
<div class="modal fade" id="auditFilterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">Filter Audit View</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="filterForm">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="small fw-bold text-muted">Status</label>
                            <select id="f_status" class="form-select">
                                <option value="">All</option>
                                <option value="active">Active</option>
                                <option value="ready">Ready</option>
                                <option value="break">Break</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="small fw-bold text-muted">Fee</label>
                            <select id="f_fee" class="form-select">
                                <option value="">All</option>
                                <option value="Paid">Paid</option>
                                <option value="Partial">Partial</option>
                                <option value="Pending">Pending</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="small fw-bold text-muted">Material</label>
                            <select id="f_mat" class="form-select">
                                <option value="">All</option>
                                <option value="1">Created</option>
                                <option value="0">Pending</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="small fw-bold text-muted">WA Group</label>
                            <select id="f_grp" class="form-select">
                                <option value="">All</option>
                                <option value="1">Created</option>
                                <option value="0">Pending</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="small fw-bold text-muted">Teams</label>
                            <select id="f_team" class="form-select">
                                <option value="">All</option>
                                <option value="1">Created</option>
                                <option value="0">Pending</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="small fw-bold text-muted">Exam Status</label>
                            <select id="f_exam" class="form-select">
                                <option value="">All</option>
                                <option value="done">Conducted</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="small fw-bold text-muted">Hours Progress</label>
                            <select id="f_progress" class="form-select">
                                <option value="">All Progress</option>
                                <option value="completed">Fully Completed (0 Hrs Left)</option>
                                <option value="pending">In Progress (Has Remaining Hrs)</option>
                                <option value="no_sch">No Schedule Set</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-link text-muted fw-bold text-decoration-none"
                        id="btnResetModal">Clear All</button>
                    <button type="button" class="btn btn-primary px-5 rounded-pill shadow"
                        onclick="applyAuditFilters()">Apply Filters</button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
$(document).ready(function() {
    var table = $('#auditTable').DataTable({
        "ajax": {
            "url": "supervisor_action.php",
            "data": {
                action: 'get_mentor_students',
                mentor_id: <?php echo $mentor_id; ?>
            }
        },
        "columns": [{
                "data": null,
                "render": (d, t, r, m) => m.row + 1
            },
            {
                "data": "name",
                "render": (d, t, r) => `<b>${d}</b><br><small>${r.class}</small>`
            },
            {
                "data": "status_badge"
            },
            {
                "data": "fee_display"
            },
            {
                "data": "schedule_dates",
                "className": "text-center"
            },
            {
                "data": "hr_display",
                "className": "text-center"
            },
            {
                "data": "check_exam",
                "className": "text-center"
            },
            {
                "data": "check_mat",
                "className": "text-center"
            },
            {
                "data": "check_grp",
                "className": "text-center"
            },
            {
                "data": "check_team",
                "className": "text-center"
            },
            {
                "data": "id",
                "className": "text-end",
                "render": (id) =>
                    `<a href="student_schedule.php?id=${id}" class="btn btn-sm btn-outline-primary py-0">View</a>`
            }
        ],
        "pageLength": 25,
        "language": {
            "search": "",
            "searchPlaceholder": "Quick search student name..."
        }
    });

    // --- CUSTOM FILTER LOGIC ---
    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        var row = table.row(dataIndex).data();

        var f_status = $('#f_status').val();
        var f_fee = $('#f_fee').val();
        var f_exam = $('#f_exam').val();
        var f_progress = $('#f_progress').val();
        var f_mat = $('#f_mat').val(),
            f_grp = $('#f_grp').val(),
            f_team = $('#f_team').val();

        // 1. Status & Fee
        // Exact match on the raw status ("inactive" contains "active", so a text search is wrong)
        if (f_status && String(row.status || '').toLowerCase() !== f_status) return false;
        if (f_fee && !row.fee_display.includes(f_fee)) return false;

        // 2. Exam Status (Check icon color)
        if (f_exam === 'done' && !row.check_exam.includes('text-success')) return false;
        if (f_exam === 'pending' && row.check_exam.includes('text-success')) return false;

        // 3. Hours Progress Logic
        var comp = parseFloat(row.completed_hours) || 0;
        var total = parseFloat(row.total_hours) || 0;

        if (f_progress === 'completed') {
            if (total === 0 || comp < total) return false;
        } else if (f_progress === 'pending') {
            if (total === 0 || comp >= total) return false;
        } else if (f_progress === 'no_sch') {
            if (total > 0) return false;
        }

        // 4. Checklist logic (Read data-val using regex)
        function checkVal(html, target) {
            if (target === "") return true;
            let m = html.match(/data-val=['"](\d)['"]/);
            return m ? m[1] === target : false;
        }

        if (!checkVal(row.check_mat, f_mat)) return false;
        if (!checkVal(row.check_grp, f_grp)) return false;
        if (!checkVal(row.check_team, f_team)) return false;

        return true;
    });

    // ==========================================
    // EXPORT (Excel / PDF)
    // Exports every row matching the current filters + search (all pages, current sort order),
    // as plain text columns instead of the table's icons/badges.
    // ==========================================
    var EXPORT_MENTOR = <?php echo json_encode($mentor_name, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var EXPORT_TITLE = <?php echo json_encode(APP_NAME, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?> + ' - Mentor Audit: ' + EXPORT_MENTOR;
    var EXPORT_HEADER = ['Sl', 'Student Name', 'Class', 'Status', 'Fee Status', 'Start Date', 'End Date',
        'Paid Hrs', 'Completed Hrs', 'Total Hrs', 'Exam', 'Material', 'WA Group', 'MS Teams'
    ];
    var EXPORT_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    function exportHtmlToText(html) {
        // DOMParser never runs scripts, unlike jQuery's .html()
        return new DOMParser().parseFromString(String(html == null ? '' : html), 'text/html').body.textContent
            .trim();
    }

    function exportDate(s) {
        var p = String(s || '').split('-');
        if (p.length !== 3) return '-';
        return p[2].substring(0, 2) + ' ' + (EXPORT_MONTHS[parseInt(p[1], 10) - 1] || p[1]) + ' ' + p[0];
    }

    function exportNum(v) {
        return parseFloat(v) || 0;
    }

    function exportCheck(v) {
        return String(v) === '1' ? 'Created' : 'Pending';
    }

    function exportFilename() {
        var d = new Date();
        var stamp = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d
            .getDate()).padStart(2, '0');
        var mentor = String(EXPORT_MENTOR).replace(/[^A-Za-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
        return 'Mentor_Audit_' + (mentor ? mentor + '_' : '') + stamp;
    }

    function buildExportBody() {
        return table.rows({
            search: 'applied',
            order: 'applied'
        }).data().toArray().map(function(r, i) {
            var status = String(r.status || '');
            return [
                i + 1,
                r.name || '',
                r.class || '',
                status.charAt(0).toUpperCase() + status.slice(1),
                exportHtmlToText(r.fee_display),
                exportDate(r.start_date),
                exportDate(r.end_date),
                exportNum(r.paid_hours),
                exportNum(r.completed_hours),
                exportNum(r.total_hours),
                parseInt(r.exam_count, 10) > 0 ? 'Conducted' : 'Pending',
                exportCheck(r.checklist_material),
                exportCheck(r.checklist_group),
                exportCheck(r.checklist_teams)
            ];
        });
    }

    function exportMessage() {
        var filters = [
            ['#f_status', 'Status'],
            ['#f_fee', 'Fee'],
            ['#f_exam', 'Exam'],
            ['#f_progress', 'Hours'],
            ['#f_mat', 'Material'],
            ['#f_grp', 'WA Group'],
            ['#f_team', 'Teams']
        ];
        var parts = [];
        filters.forEach(function(f) {
            var $sel = $(f[0]);
            if ($sel.val()) parts.push(f[1] + ': ' + $sel.find('option:selected').text());
        });
        if (table.search()) parts.push('Search: "' + table.search() + '"');
        var count = table.rows({
            search: 'applied'
        }).count();
        return 'Filters: ' + (parts.length ? parts.join(', ') : 'None (all students)') +
            '   |   Students: ' + count + '   |   Generated: ' + new Date().toLocaleString('en-IN');
    }

    new $.fn.dataTable.Buttons(table, {
        buttons: [{
                extend: 'excelHtml5',
                name: 'excel',
                title: EXPORT_TITLE,
                filename: exportFilename,
                sheetName: 'Mentor Audit',
                messageTop: exportMessage,
                autoFilter: true,
                customizeData: function(data) {
                    data.header = EXPORT_HEADER.slice();
                    data.body = buildExportBody();
                    data.footer = null;
                }
            },
            {
                extend: 'pdfHtml5',
                name: 'pdf',
                title: EXPORT_TITLE,
                filename: exportFilename,
                orientation: 'landscape',
                pageSize: 'A4',
                messageTop: exportMessage,
                customize: function(doc) {
                    // Rebuild the table from the clean export rows (the PDF button has no customizeData)
                    var rows = [EXPORT_HEADER.map(function(h) {
                        return {
                            text: h,
                            style: 'tableHeader'
                        };
                    })];
                    buildExportBody().forEach(function(r, i) {
                        rows.push(r.map(function(v, j) {
                            return {
                                text: String(v),
                                style: i % 2 ? 'tableBodyEven' : 'tableBodyOdd',
                                alignment: (j === 0 || j >= 3) ? 'center' : 'left'
                            };
                        }));
                    });

                    var tableNode = doc.content.find(function(c) {
                        return c.table;
                    });
                    tableNode.table.body = rows;
                    tableNode.table.widths = EXPORT_HEADER.map(function(h, j) {
                        return j === 1 ? '*' : 'auto';
                    });
                    tableNode.layout = {
                        hLineWidth: function(i) {
                            return i === 0 ? 0 : 0.5;
                        },
                        vLineWidth: function() {
                            return 0;
                        },
                        hLineColor: function() {
                            return '#e2e8f0';
                        },
                        paddingLeft: function() {
                            return 3;
                        },
                        paddingRight: function() {
                            return 3;
                        },
                        paddingTop: function() {
                            return 3;
                        },
                        paddingBottom: function() {
                            return 3;
                        }
                    };

                    doc.pageMargins = [20, 25, 20, 30];
                    doc.defaultStyle.fontSize = 8;
                    doc.styles.title = {
                        fontSize: 14,
                        bold: true,
                        color: '#1e3a8a',
                        alignment: 'center',
                        margin: [0, 0, 0, 4]
                    };
                    doc.styles.message = {
                        fontSize: 8,
                        color: '#475569',
                        alignment: 'center'
                    };
                    doc.styles.tableHeader = {
                        bold: true,
                        fontSize: 8,
                        color: 'white',
                        fillColor: '#224abe',
                        alignment: 'center'
                    };
                    doc.styles.tableBodyOdd = {
                        fillColor: '#eef2ff'
                    };
                    doc.styles.tableBodyEven = {};
                    doc.footer = function(page, pages) {
                        return {
                            text: 'Page ' + page + ' of ' + pages,
                            alignment: 'center',
                            fontSize: 7,
                            color: '#94a3b8',
                            margin: [0, 10, 0, 0]
                        };
                    };
                }
            }
        ]
    });

    $('#btnExportExcel').on('click', function() {
        table.button('excel:name').trigger();
    });
    $('#btnExportPdf').on('click', function() {
        table.button('pdf:name').trigger();
    });

    // Handler: Apply Filters
    window.applyAuditFilters = function() {
        table.draw();
        $('#auditFilterModal').modal('hide');
    };

    // Handler: Reset Filters (Global and Modal)
    $('#btnResetModal, #btnResetGlobal').on('click', function() {
        $('#filterForm')[0].reset(); // Clears all select boxes
        table.search('').draw(); // Clears text search and redraws custom filters
    });
});
</script>