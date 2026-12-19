<?php
include 'includes/header.php';
require 'includes/db.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header('location: login.php'); exit;
}

// Auto-Sync missing profiles
$conn->query("INSERT INTO mentors (user_id, rate_per_session, rate_per_exam)
              SELECT id, 15.00, 30.00 FROM users 
              WHERE role = 'mentor' AND id NOT IN (SELECT user_id FROM mentors)");

$sql = "SELECT m.*, u.name, u.phone, u.status, sup.name as supervisor_name,
               COALESCE(sc.total_students, 0) AS total_students,
               COALESCE(sc.active_students, 0) AS active_students
        FROM mentors m
        JOIN users u ON m.user_id = u.id
        LEFT JOIN users sup ON m.supervisor_id = sup.id
        LEFT JOIN (
            SELECT mentor_id,
                   COUNT(*) AS total_students,
                   SUM(status = 'active') AS active_students
            FROM students
            WHERE mentor_id IS NOT NULL AND COALESCE(status, '') <> 'enquiry'
            GROUP BY mentor_id
        ) sc ON sc.mentor_id = m.id
        ORDER BY active_students DESC, total_students DESC, u.name ASC";
$result = $conn->query($sql);
?>

<style>
.search-input {
    border-radius: 12px;
    padding: 0.6rem 1rem 0.6rem 2.5rem;
    border: 1px solid #e2e8f0;
}

.search-icon {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
}

.mentor-card {
    border: 1px solid rgba(0, 0, 0, 0.05);
    border-radius: 20px;
    transition: all 0.3s ease;
    height: 100%;
}

.mentor-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px -5px rgba(0, 0, 0, 0.1);
}

.rate-container {
    background: #f8fafc;
    border-radius: 15px;
    padding: 12px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.rate-item label {
    font-size: 0.6rem;
    font-weight: 800;
    color: #64748b;
    text-transform: uppercase;
    display: block;
}

.rate-item span {
    font-weight: 700;
    color: var(--slate-900);
}

.supervisor-tag {
    font-size: 0.7rem;
    background: #fff1f2;
    color: #e11d48;
    padding: 3px 10px;
    border-radius: 6px;
    font-weight: 700;
}

.btn-update-sm {
    font-size: 0.75rem;
    font-weight: 700;
    padding: 8px 20px;
    border-radius: 12px;
    background: var(--emerald-500);
    color: white;
    border: none;
}

.mentor-table-card {
    border-radius: 20px;
}

#mentorTable thead th {
    font-size: 0.7rem;
    font-weight: 800;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: .03em;
    white-space: nowrap;
}

.count-pill {
    display: inline-block;
    min-width: 2.5rem;
    padding: 4px 10px;
    border-radius: 999px;
    font-weight: 800;
    text-align: center;
}

.count-total {
    background: #f1f5f9;
    color: #0f172a;
}

.count-active {
    background: #d1fae5;
    color: #065f46;
}

.count-zero {
    background: #f8fafc;
    color: #94a3b8;
}
</style>

<div class="container pb-5">
    <div class="row align-items-center mb-4 g-3">
        <div class="col-md-6">
            <h3 class="fw-bold mb-0">Mentor Management</h3>
            <p class="text-muted small mb-0">Rates & Supervisor Assignments</p>
        </div>
        <div class="col-md-6 d-flex justify-content-md-end">
            <div class="position-relative w-100" style="max-width: 350px;">
                <i class="bi bi-search search-icon"></i>
                <input type="text" id="mentorSearch" class="form-control search-input" placeholder="Search mentors...">
            </div>
        </div>
    </div>

    <div class="card mentor-table-card shadow-sm border-0">
        <div class="card-body p-3">
            <table id="mentorTable" class="table table-hover align-middle mb-0 dt-responsive nowrap" style="width:100%">
                <thead>
                    <tr>
                        <th>Mentor</th>
                        <th class="text-center">Active Students</th>
                        <th class="text-center">Total Students</th>
                        <th>Supervisor</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Session Rate</th>
                        <th class="text-end">Exam Rate</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()):
                        $mName = htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8');
                        $mPhone = htmlspecialchars((string) $row['phone'], ENT_QUOTES, 'UTF-8');
                        $activeCount = (int) $row['active_students'];
                        $totalCount = (int) $row['total_students'];
                    ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="user-avatar me-3" style="width:36px; height:36px;">
                                    <?php echo htmlspecialchars(strtoupper(substr((string) $row['name'], 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                                <div>
                                    <div class="fw-bold"><?php echo $mName; ?></div>
                                    <small class="text-muted"><?php echo $mPhone; ?></small>
                                </div>
                            </div>
                        </td>
                        <td class="text-center" data-order="<?php echo $activeCount; ?>">
                            <span class="count-pill <?php echo $activeCount > 0 ? 'count-active' : 'count-zero'; ?>"><?php echo $activeCount; ?></span>
                        </td>
                        <td class="text-center" data-order="<?php echo $totalCount; ?>">
                            <span class="count-pill <?php echo $totalCount > 0 ? 'count-total' : 'count-zero'; ?>"><?php echo $totalCount; ?></span>
                        </td>
                        <td>
                            <?php if($row['supervisor_name']): ?>
                            <span class="supervisor-tag"><i
                                    class="bi bi-person-badge me-1"></i><?php echo htmlspecialchars((string) $row['supervisor_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php else: ?>
                            <span class="text-muted small fst-italic">Not assigned</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge <?php echo $row['status'] == 'active' ? 'bg-success' : 'bg-danger'; ?> rounded-pill">
                                <?php echo htmlspecialchars(strtoupper((string) $row['status']), ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                        <td class="text-end fw-semibold" data-order="<?php echo (float) $row['rate_per_session']; ?>">
                            ₹<?php echo number_format($row['rate_per_session'], 2); ?></td>
                        <td class="text-end fw-semibold" data-order="<?php echo (float) $row['rate_per_exam']; ?>">
                            ₹<?php echo number_format($row['rate_per_exam'], 2); ?></td>
                        <td class="text-end">
                            <button class="btn btn-update-sm edit-mentor-btn" data-id="<?php echo (int) $row['id']; ?>">
                                Configure
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="mentorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content shadow-lg border-0" style="border-radius: 25px;">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="fw-bold mb-0">Mentor Config</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="mentorRatesForm">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="update_mentor">
                    <input type="hidden" name="id" id="m_id">

                    <div class="mb-3">
                        <label class="small fw-bold text-muted mb-2 text-uppercase">Assign Supervisor</label>
                        <select name="supervisor_id" id="m_supervisor"
                            class="form-select fw-semibold border-2"></select>
                    </div>

                    <div class="row g-2">
                        <div class="col-6">
                            <label class="small fw-bold text-muted mb-2 text-uppercase">Session Rate</label>
                            <input type="number" step="0.01" name="rate_per_session" id="m_rate_s"
                                class="form-control fw-bold" required>
                        </div>
                        <div class="col-6">
                            <label class="small fw-bold text-muted mb-2 text-uppercase">Exam Rate</label>
                            <input type="number" step="0.01" name="rate_per_exam" id="m_rate_e"
                                class="form-control fw-bold" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="submit" class="btn btn-gradient-primary w-100 rounded-pill py-3 fw-bold shadow">Save
                        Configuration</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
$(document).ready(function() {
    const mModal = new bootstrap.Modal(document.getElementById('mentorModal'));

    // Mentor table: sorted by active students, then total students (click any header to re-sort)
    const mentorTable = $('#mentorTable').DataTable({
        responsive: true,
        order: [
            [1, 'desc'],
            [2, 'desc']
        ],
        columnDefs: [{
                targets: [0, 1, 2, 7],
                responsivePriority: 1
            },
            {
                targets: 7,
                orderable: false,
                searchable: false
            }
        ],
        pageLength: 25,
        dom: 'rt<"d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2"ip>',
        language: {
            emptyTable: 'No mentors found',
            zeroRecords: 'No mentors match your search'
        }
    });

    // Search logic (name or phone)
    $("#mentorSearch").on("input", function() {
        mentorTable.column(0).search($(this).val()).draw();
    });

    // Open Modal (delegated so it works on every page and in responsive child rows)
    $('#mentorTable').on('click', '.edit-mentor-btn', function(e) {
        e.stopPropagation();
        const id = $(this).data('id');
        const btn = $(this);
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        // Load supervisors first
        $.get('mentors_action.php', {
            action: 'get_supervisors'
        }, function(supRes) {
            let opts = '<option value="">No Supervisor Assigned</option>';
            supRes.data.forEach(s => opts += `<option value="${s.id}">${s.name}</option>`);
            $('#m_supervisor').html(opts);

            // Load mentor data
            $.get('mentors_action.php', {
                action: 'get_mentor',
                id: id
            }, function(res) {
                if (res.status === 'success') {
                    $('#m_id').val(res.data.id);
                    $('#m_rate_s').val(res.data.rate_per_session);
                    $('#m_rate_e').val(res.data.rate_per_exam);
                    $('#m_supervisor').val(res.data.supervisor_id);
                    btn.prop('disabled', false).html('Configure');
                    mModal.show();
                }
            }, 'json');
        }, 'json');
    });

    // Form Submit
    $('#mentorRatesForm').on('submit', function(e) {
        e.preventDefault();
        const submitBtn = $(this).find('button[type="submit"]');
        submitBtn.prop('disabled', true).html('Updating...');

        $.post('mentors_action.php', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                mModal.hide();
                Swal.fire({
                    icon: 'success',
                    title: 'Saved!',
                    text: res.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => location.reload());
            } else {
                Swal.fire('Error', res.message, 'error');
                submitBtn.prop('disabled', false).html('Save Configuration');
            }
        }, 'json');
    });
});
</script>