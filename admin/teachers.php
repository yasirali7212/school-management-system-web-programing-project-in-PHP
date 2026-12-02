<?php
/**
 * Teacher Management Module (Add, View, Edit, Delete, Search & Filter)
 * Roots School System
 */

$pageTitle = "Teacher Management";
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$pdo = getDB();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $subAction = $_POST['sub_action'] ?? '';

    // 1. ADD TEACHER
    if ($subAction === 'add') {
        $empId          = strtoupper(trim($_POST['employee_id'] ?? ''));
        $firstName      = trim($_POST['first_name'] ?? '');
        $lastName       = trim($_POST['last_name'] ?? '');
        $gender         = trim($_POST['gender'] ?? 'Female');
        $phone          = trim($_POST['phone'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $qualification  = trim($_POST['qualification'] ?? '');
        $specialization = trim($_POST['specialization'] ?? '');
        $joiningDate    = trim($_POST['joining_date'] ?? date('Y-m-d'));
        $salary         = (float)($_POST['salary'] ?? 0);
        $address        = trim($_POST['address'] ?? '');
        $status         = in_array($_POST['status'] ?? 'active', ['active', 'inactive']) ? $_POST['status'] : 'active';
        $password       = trim($_POST['password'] ?? 'teacher123');
        if (empty($password)) $password = 'teacher123';

        if (empty($empId)) {
            $maxSeq = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM teachers")->fetchColumn();
            $empId = 'EMP-' . date('Y') . '-' . str_pad((string)$maxSeq, 3, '0', STR_PAD_LEFT);
        }

        if (empty($firstName) || empty($lastName) || empty($email) || empty($phone)) {
            setFlash('danger', 'Please complete all required fields (First Name, Last Name, Phone, Official Email).');
        } else {
            // Check duplicate Employee ID / Email
            $dupEmp = $pdo->prepare("SELECT id FROM teachers WHERE employee_id = ? LIMIT 1");
            $dupEmp->execute([$empId]);
            $dupUser = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
            $dupUser->execute([$empId, $email]);

            if ($dupEmp->fetch()) {
                setFlash('danger', "Duplicate Employee ID '{$empId}'. Each teacher must have a unique Employee ID.");
            } elseif ($dupUser->fetch()) {
                setFlash('danger', "An account with Employee ID '{$empId}' or email '{$email}' already exists.");
            } else {
                try {
                    $pdo->beginTransaction();

                    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                    $userStmt = $pdo->prepare("
                        INSERT INTO users (username, email, password, role, status)
                        VALUES (?, ?, ?, 'teacher', ?)
                    ");
                    $userStmt->execute([$empId, $email, $hashedPassword, $status]);
                    $userId = (int)$pdo->lastInsertId();

                    $tStmt = $pdo->prepare("
                        INSERT INTO teachers
                        (user_id, employee_id, first_name, last_name, gender, phone, email, qualification, specialization, joining_date, salary, address, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $tStmt->execute([
                        $userId, $empId, $firstName, $lastName, $gender, $phone, $email,
                        $qualification, $specialization, $joiningDate, $salary, $address, $status
                    ]);

                    $pdo->commit();
                    setFlash('success', "Teacher '{$firstName} {$lastName}' ({$empId}) added successfully!");
                    redirect(BASE_URL . 'admin/teachers.php');
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    setFlash('danger', 'Error adding teacher: ' . $e->getMessage());
                }
            }
        }
    }

    // 2. EDIT TEACHER
    if ($subAction === 'edit') {
        $teacherId      = (int)($_POST['teacher_id'] ?? 0);
        $empId          = strtoupper(trim($_POST['employee_id'] ?? ''));
        $firstName      = trim($_POST['first_name'] ?? '');
        $lastName       = trim($_POST['last_name'] ?? '');
        $gender         = trim($_POST['gender'] ?? 'Female');
        $phone          = trim($_POST['phone'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $qualification  = trim($_POST['qualification'] ?? '');
        $specialization = trim($_POST['specialization'] ?? '');
        $joiningDate    = trim($_POST['joining_date'] ?? '');
        $salary         = (float)($_POST['salary'] ?? 0);
        $address        = trim($_POST['address'] ?? '');
        $status         = in_array($_POST['status'] ?? 'active', ['active', 'inactive']) ? $_POST['status'] : 'active';

        if ($teacherId <= 0 || empty($firstName) || empty($lastName) || empty($email) || empty($phone)) {
            setFlash('danger', 'Please complete all required fields when editing teacher.');
        } else {
            try {
                $pdo->beginTransaction();

                $curStmt = $pdo->prepare("SELECT user_id, employee_id, joining_date FROM teachers WHERE id = ? FOR UPDATE");
                $curStmt->execute([$teacherId]);
                $cur = $curStmt->fetch();
                if (!$cur) {
                    throw new Exception("Teacher record not found.");
                }

                $finalEmpId = !empty($empId) ? $empId : $cur['employee_id'];
                $finalJoinDate = !empty($joiningDate) ? $joiningDate : $cur['joining_date'];

                $dupEmp = $pdo->prepare("SELECT id FROM teachers WHERE employee_id = ? AND id != ? LIMIT 1");
                $dupEmp->execute([$finalEmpId, $teacherId]);
                if ($dupEmp->fetch()) {
                    throw new Exception("Employee ID '{$finalEmpId}' is already used by another teacher.");
                }

                $dupEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
                $dupEmail->execute([$email, $cur['user_id']]);
                if ($dupEmail->fetch()) {
                    throw new Exception("Email '{$email}' is already used by another account.");
                }

                $stmt = $pdo->prepare("
                    UPDATE teachers SET
                        employee_id = ?, first_name = ?, last_name = ?, gender = ?,
                        phone = ?, email = ?, qualification = ?, specialization = ?,
                        joining_date = ?, salary = ?, address = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $finalEmpId, $firstName, $lastName, $gender,
                    $phone, $email, $qualification, $specialization,
                    $finalJoinDate, $salary, $address, $status, $teacherId
                ]);

                if ($cur['user_id']) {
                    $uStmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, status = ? WHERE id = ?");
                    $uStmt->execute([$finalEmpId, $email, $status, $cur['user_id']]);
                }

                $pdo->commit();
                setFlash('success', "Teacher '{$firstName} {$lastName}' updated successfully.");
                redirect(BASE_URL . 'admin/teachers.php');
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                setFlash('danger', 'Update error: ' . $e->getMessage());
            }
        }
    }

    // 3. DELETE TEACHER (Transaction-safe)
    if ($subAction === 'delete') {
        $teacherId = (int)($_POST['teacher_id'] ?? 0);
        if ($teacherId > 0) {
            try {
                $pdo->beginTransaction();

                $tStmt = $pdo->prepare("SELECT user_id, first_name, last_name FROM teachers WHERE id = ?");
                $tStmt->execute([$teacherId]);
                $tRow = $tStmt->fetch();
                if (!$tRow) {
                    throw new Exception("Teacher record not found.");
                }

                // Clear class_teacher_id references safely before deletion
                $pdo->prepare("UPDATE sections SET class_teacher_id = NULL WHERE class_teacher_id = ?")->execute([$teacherId]);

                if (!empty($tRow['user_id'])) {
                    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$tRow['user_id']]);
                } else {
                    $pdo->prepare("DELETE FROM teachers WHERE id = ?")->execute([$teacherId]);
                }

                $pdo->commit();
                setFlash('success', "Teacher '{$tRow['first_name']} {$tRow['last_name']}' deleted successfully.");
                redirect(BASE_URL . 'admin/teachers.php');
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                setFlash('danger', 'Delete error: ' . $e->getMessage());
            }
        }
    }
}

// Search & Filter Parameters
$searchKeyword = trim($_GET['search'] ?? '');
$filterStatus  = trim($_GET['status'] ?? '');
$filterGender  = trim($_GET['gender'] ?? '');

$whereClauses = ["1=1"];
$params = [];

if (!empty($searchKeyword)) {
    $whereClauses[] = "(t.first_name LIKE ? OR t.last_name LIKE ? OR CONCAT(t.first_name, ' ', t.last_name) LIKE ? OR t.employee_id LIKE ? OR t.email LIKE ? OR t.specialization LIKE ? OR t.qualification LIKE ?)";
    $like = "%{$searchKeyword}%";
    $params = array_merge($params, [$like, $like, $like, $like, $like, $like, $like]);
}
if (!empty($filterStatus)) {
    $whereClauses[] = "t.status = ?";
    $params[] = $filterStatus;
}
if (!empty($filterGender)) {
    $whereClauses[] = "t.gender = ?";
    $params[] = $filterGender;
}

$whereSql = implode(' AND ', $whereClauses);

// Fetch Teachers List with assigned subjects and class-section assignments
$teachersStmt = $pdo->prepare("
    SELECT t.*,
           COUNT(DISTINCT ta.id) as total_assignments,
           GROUP_CONCAT(DISTINCT sub.subject_name ORDER BY sub.subject_name SEPARATOR ', ') as subjects_taught,
           GROUP_CONCAT(DISTINCT CONCAT(c.class_name, ' (', sec.section_name, ')') ORDER BY c.numeric_level ASC, sec.section_name ASC SEPARATOR ', ') as assigned_classes,
           (SELECT GROUP_CONCAT(CONCAT(c2.class_name, ' - Sec ', sec2.section_name) SEPARATOR ', ')
            FROM sections sec2
            JOIN classes c2 ON sec2.class_id = c2.id
            WHERE sec2.class_teacher_id = t.id) as class_teacher_of
    FROM teachers t
    LEFT JOIN teacher_assignments ta ON t.id = ta.teacher_id
    LEFT JOIN subjects sub ON ta.subject_id = sub.id
    LEFT JOIN classes c ON ta.class_id = c.id
    LEFT JOIN sections sec ON ta.section_id = sec.id
    WHERE {$whereSql}
    GROUP BY t.id
    ORDER BY t.id ASC
");
$teachersStmt->execute($params);
$teachers = $teachersStmt->fetchAll();
?>

<!-- Header & Add Button -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h3 class="page-title mb-0">Teacher Management</h3>
        <p class="page-subtitle">Manage faculty profiles, qualifications, specializations, salaries (PKR), and class assignments.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?php echo BASE_URL; ?>admin/subjects.php" class="btn btn-outline-primary btn-sm px-3">
            <i class="bi bi-diagram-3 me-1"></i> Subject Assignments
        </a>
        <button class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
            <i class="bi bi-person-plus-fill me-1"></i> Register Teacher
        </button>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="card border-0 shadow-sm p-3 mb-4">
    <form method="GET" action="" class="row g-2 align-items-center">
        <div class="col-12 col-md-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search name, Employee ID, specialization, or email..." value="<?php echo htmlspecialchars($searchKeyword); ?>">
            </div>
        </div>
        <div class="col-6 col-md-2">
            <select name="gender" class="form-select form-select-sm">
                <option value="">All Genders</option>
                <option value="Male" <?php echo ($filterGender === 'Male') ? 'selected' : ''; ?>>Male</option>
                <option value="Female" <?php echo ($filterGender === 'Female') ? 'selected' : ''; ?>>Female</option>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Employment Status</option>
                <option value="active" <?php echo ($filterStatus === 'active') ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo ($filterStatus === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-fill">Filter</button>
            <?php if (!empty($searchKeyword) || !empty($filterStatus) || !empty($filterGender)): ?>
                <a href="<?php echo BASE_URL; ?>admin/teachers.php" class="btn btn-outline-secondary btn-sm" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Teachers Table Card -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark">
            <i class="bi bi-person-badge-fill text-primary me-2"></i>Faculty Directory
        </span>
        <span class="badge bg-secondary-subtle"><?php echo count($teachers); ?> Teachers</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Faculty Member</th>
                    <th>Employee ID</th>
                    <th>Contact</th>
                    <th>Qualification &amp; Specialization</th>
                    <th>Assigned Subjects</th>
                    <th>Salary (PKR)</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($teachers)): ?>
                    <?php foreach ($teachers as $t): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="user-avatar" style="width: 34px; height: 34px; font-size: 0.8rem;">
                                        <?php echo strtoupper(substr($t['first_name'], 0, 1) . substr($t['last_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark lh-sm"><?php echo htmlspecialchars($t['first_name'] . ' ' . $t['last_name']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($t['gender']); ?> &bull; Joined <?php echo formatDate($t['joining_date']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($t['employee_id']); ?></span></td>
                            <td>
                                <div class="small fw-medium"><?php echo htmlspecialchars($t['email']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($t['phone']); ?></small>
                            </td>
                            <td>
                                <div class="fw-medium small text-dark"><?php echo htmlspecialchars($t['qualification'] ?: 'N/A'); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($t['specialization'] ?: 'General Faculty'); ?></small>
                            </td>
                            <td style="max-width: 220px;">
                                <?php if (!empty($t['subjects_taught'])): ?>
                                    <span class="small fw-medium text-dark"><?php echo htmlspecialchars($t['subjects_taught']); ?></span>
                                    <?php if (!empty($t['class_teacher_of'])): ?>
                                        <div class="mt-1"><span class="badge bg-primary-subtle text-primary">CT: <?php echo htmlspecialchars($t['class_teacher_of']); ?></span></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small">No assignments yet</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="fw-bold text-success"><?php echo formatCurrency($t['salary']); ?></span></td>
                            <td>
                                <?php if (($t['status'] ?? 'active') === 'active'): ?>
                                    <span class="badge bg-success-subtle text-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary view-teacher-btn"
                                            data-empid="<?php echo htmlspecialchars($t['employee_id']); ?>"
                                            data-name="<?php echo htmlspecialchars($t['first_name'] . ' ' . $t['last_name']); ?>"
                                            data-gender="<?php echo htmlspecialchars($t['gender']); ?>"
                                            data-phone="<?php echo htmlspecialchars($t['phone']); ?>"
                                            data-email="<?php echo htmlspecialchars($t['email']); ?>"
                                            data-qual="<?php echo htmlspecialchars($t['qualification'] ?: 'N/A'); ?>"
                                            data-spec="<?php echo htmlspecialchars($t['specialization'] ?: 'General Faculty'); ?>"
                                            data-joining="<?php echo formatDate($t['joining_date']); ?>"
                                            data-salary="<?php echo formatCurrency($t['salary']); ?>"
                                            data-status="<?php echo ucfirst(htmlspecialchars($t['status'] ?? 'active')); ?>"
                                            data-address="<?php echo htmlspecialchars($t['address'] ?: 'N/A'); ?>"
                                            data-subjects="<?php echo htmlspecialchars($t['subjects_taught'] ?: 'None assigned'); ?>"
                                            data-classes="<?php echo htmlspecialchars($t['assigned_classes'] ?: 'None assigned'); ?>"
                                            data-classteacher="<?php echo htmlspecialchars($t['class_teacher_of'] ?: 'Not assigned'); ?>"
                                            title="View Teacher Profile">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <a href="<?php echo BASE_URL; ?>admin/users.php?role=teacher&q=<?php echo urlencode($t['employee_id']); ?>" class="btn btn-outline-secondary" title="Login Credentials">
                                        <i class="bi bi-key"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-primary edit-teacher-btn"
                                            data-id="<?php echo $t['id']; ?>"
                                            data-empid="<?php echo htmlspecialchars($t['employee_id']); ?>"
                                            data-first="<?php echo htmlspecialchars($t['first_name']); ?>"
                                            data-last="<?php echo htmlspecialchars($t['last_name']); ?>"
                                            data-gender="<?php echo htmlspecialchars($t['gender']); ?>"
                                            data-phone="<?php echo htmlspecialchars($t['phone']); ?>"
                                            data-email="<?php echo htmlspecialchars($t['email']); ?>"
                                            data-qual="<?php echo htmlspecialchars($t['qualification'] ?? ''); ?>"
                                            data-spec="<?php echo htmlspecialchars($t['specialization'] ?? ''); ?>"
                                            data-joining="<?php echo htmlspecialchars($t['joining_date']); ?>"
                                            data-salary="<?php echo htmlspecialchars($t['salary']); ?>"
                                            data-address="<?php echo htmlspecialchars($t['address'] ?? ''); ?>"
                                            data-status="<?php echo htmlspecialchars($t['status'] ?? 'active'); ?>"
                                            title="Edit Teacher">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger delete-teacher-btn"
                                            data-id="<?php echo $t['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($t['first_name'] . ' ' . $t['last_name'] . ' (' . $t['employee_id'] . ')'); ?>"
                                            title="Delete Teacher">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">No faculty members matching your criteria.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ================= VIEW TEACHER PROFILE MODAL ================= -->
<div class="modal fade" id="viewTeacherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-badge me-2"></i>Faculty Member Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold text-dark mb-1" id="viewTeacherName">--</h4>
                        <span class="badge bg-primary-subtle text-primary" id="viewTeacherEmpId">--</span>
                        <span class="badge bg-success-subtle text-success ms-1" id="viewTeacherStatus">--</span>
                    </div>
                    <div class="text-sm-end">
                        <div class="small text-muted">Monthly Salary</div>
                        <div class="fw-bold text-success fs-5" id="viewTeacherSalary">--</div>
                    </div>
                </div>
                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <div class="text-muted">Qualification</div>
                        <div class="fw-semibold text-dark" id="viewTeacherQual">--</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Subject Specialization</div>
                        <div class="fw-semibold text-dark" id="viewTeacherSpec">--</div>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted">Gender</div>
                        <div class="fw-semibold text-dark" id="viewTeacherGender">--</div>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted">Contact Phone</div>
                        <div class="fw-semibold text-dark" id="viewTeacherPhone">--</div>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted">Joining Date</div>
                        <div class="fw-semibold text-dark" id="viewTeacherJoining">--</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Official Email</div>
                        <div class="fw-semibold text-dark" id="viewTeacherEmail">--</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Class Teacher Role</div>
                        <div class="fw-semibold text-primary" id="viewTeacherClassTeacher">--</div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted">Complete Address</div>
                        <div class="fw-semibold text-dark" id="viewTeacherAddress">--</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Assigned Subjects</div>
                        <div class="fw-semibold text-dark" id="viewTeacherSubjects">--</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Assigned Classes &amp; Sections</div>
                        <div class="fw-semibold text-dark" id="viewTeacherClasses">--</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ================= ADD TEACHER MODAL ================= -->
<div class="modal fade" id="addTeacherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Register Faculty Member</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="sub_action" value="add">

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Employee ID (Optional)</label>
                            <input type="text" name="employee_id" class="form-control form-control-sm" placeholder="Auto-generated if blank">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" class="form-control form-control-sm" required placeholder="e.g. Ayesha">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Last Name <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" class="form-control form-control-sm" required placeholder="e.g. Siddiqui">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Gender <span class="text-danger">*</span></label>
                            <select name="gender" class="form-select form-select-sm" required>
                                <option value="Female">Female</option>
                                <option value="Male">Male</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Phone <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control form-control-sm" required placeholder="0300-5120000">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Official Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control form-control-sm" required placeholder="teacher@roots.edu.pk">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Qualification</label>
                            <input type="text" name="qualification" class="form-control form-control-sm" placeholder="e.g. M.Sc. Mathematics">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Subject Specialization</label>
                            <input type="text" name="specialization" class="form-control form-control-sm" placeholder="e.g. Mathematics">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Joining Date <span class="text-danger">*</span></label>
                            <input type="date" name="joining_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Monthly Salary (PKR)</label>
                            <input type="number" step="500" min="0" name="salary" class="form-control form-control-sm" placeholder="65000">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Employment Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Default Password</label>
                            <input type="text" name="password" class="form-control form-control-sm" value="teacher123">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Complete Address</label>
                            <input type="text" name="address" class="form-control form-control-sm" placeholder="House, Street, Sector/Town, City">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-save me-1"></i>Save Faculty Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= EDIT TEACHER MODAL ================= -->
<div class="modal fade" id="editTeacherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Faculty Information</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="sub_action" value="edit">
                <input type="hidden" name="teacher_id" id="editTeacherId">

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Employee ID <span class="text-danger">*</span></label>
                            <input type="text" name="employee_id" id="editTeacherEmpId" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" id="editTeacherFirst" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Last Name <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" id="editTeacherLast" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Gender <span class="text-danger">*</span></label>
                            <select name="gender" id="editTeacherGender" class="form-select form-select-sm" required>
                                <option value="Female">Female</option>
                                <option value="Male">Male</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Phone <span class="text-danger">*</span></label>
                            <input type="text" name="phone" id="editTeacherPhone" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="editTeacherEmail" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Qualification</label>
                            <input type="text" name="qualification" id="editTeacherQual" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Subject Specialization</label>
                            <input type="text" name="specialization" id="editTeacherSpec" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Joining Date</label>
                            <input type="date" name="joining_date" id="editTeacherJoining" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Monthly Salary (PKR)</label>
                            <input type="number" step="500" min="0" name="salary" id="editTeacherSalary" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Employment Status</label>
                            <select name="status" id="editTeacherStatus" class="form-select form-select-sm">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Residential Address</label>
                            <input type="text" name="address" id="editTeacherAddress" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= DELETE CONFIRMATION MODAL ================= -->
<div class="modal fade" id="deleteTeacherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-body text-center p-4">
                <i class="bi bi-exclamation-triangle-fill text-danger fs-1 mb-2 d-block"></i>
                <h5 class="fw-bold">Confirm Deletion</h5>
                <p class="text-muted small">Delete teacher <strong id="deleteTeacherName"></strong>? This will safely unassign them as class teacher and remove their portal account.</p>
                <form method="POST" action="">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="sub_action" value="delete">
                    <input type="hidden" name="teacher_id" id="deleteTeacherId">
                    <div class="d-flex justify-content-center gap-2 mt-3">
                        <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger btn-sm px-3">Delete Teacher</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Administrator Management Scripts -->
<script src="<?php echo BASE_URL; ?>assets/js/admin.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
