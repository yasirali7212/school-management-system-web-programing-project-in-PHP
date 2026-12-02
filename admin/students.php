<?php
/**
 * Student Management Module (Add, View, Edit, Delete, Search, Filter, Pagination)
 * Roots School System
 */

$pageTitle = "Student Management";
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$pdo = getDB();

$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);

// Fetch classes and parents for dropdowns
$classes = $pdo->query("SELECT * FROM classes ORDER BY numeric_level ASC")->fetchAll();
$parents = $pdo->query("SELECT id, father_name, phone FROM parents ORDER BY father_name ASC")->fetchAll();
$allSections = $pdo->query("
    SELECT sec.id, sec.class_id, sec.section_name, c.class_name
    FROM sections sec
    JOIN classes c ON sec.class_id = c.id
    ORDER BY c.numeric_level ASC, sec.section_name ASC
")->fetchAll();

// =================== POST ACTIONS ===================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $subAction = $_POST['sub_action'] ?? '';

    // 1. ADD STUDENT
    if ($subAction === 'add') {
        $firstName      = trim($_POST['first_name'] ?? '');
        $lastName       = trim($_POST['last_name'] ?? '');
        $fatherName     = trim($_POST['father_name'] ?? '');
        $gender         = trim($_POST['gender'] ?? 'Male');
        $dob            = trim($_POST['dob'] ?? '');
        $admissionDate  = trim($_POST['admission_date'] ?? date('Y-m-d'));
        $admissionNo    = strtoupper(trim($_POST['admission_no'] ?? ''));
        $rollNo         = trim($_POST['roll_no'] ?? '');
        $classId        = (int)($_POST['class_id'] ?? 0);
        $sectionId      = (int)($_POST['section_id'] ?? 0);
        $parentId       = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        $phone          = trim($_POST['phone'] ?? '');
        $guardianPhone  = trim($_POST['guardian_phone'] ?? '');
        $address        = trim($_POST['address'] ?? '');
        $previousSchool = trim($_POST['previous_school'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $status         = in_array($_POST['status'] ?? 'active', ['active', 'inactive', 'graduated']) ? $_POST['status'] : 'active';
        $password       = trim($_POST['password'] ?? 'student123');
        if (empty($password)) $password = 'student123';

        // Auto-generate unique admission number if left blank
        if (empty($admissionNo)) {
            $maxSeq = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM students")->fetchColumn();
            $admissionNo = 'ADM-' . date('Y') . '-' . str_pad((string)$maxSeq, 3, '0', STR_PAD_LEFT);
            while ($pdo->query("SELECT COUNT(*) FROM students WHERE admission_no = " . $pdo->quote($admissionNo))->fetchColumn() > 0) {
                $maxSeq++;
                $admissionNo = 'ADM-' . date('Y') . '-' . str_pad((string)$maxSeq, 3, '0', STR_PAD_LEFT);
            }
        }

        if (empty($firstName) || empty($lastName) || empty($fatherName) || empty($classId) || empty($sectionId) || empty($dob) || empty($rollNo)) {
            setFlash('danger', 'Please complete all required fields (First Name, Last Name, Father/Guardian Name, DOB, Class, Section, and Roll No).');
        } else {
            // Check duplicate admission number
            $dupAdm = $pdo->prepare("SELECT id FROM students WHERE admission_no = ? LIMIT 1");
            $dupAdm->execute([$admissionNo]);

            // Validate that section belongs to class
            $secCheck = $pdo->prepare("SELECT id FROM sections WHERE id = ? AND class_id = ?");
            $secCheck->execute([$sectionId, $classId]);

            $studentUsername = $admissionNo;
            $loginEmail = !empty($email) ? $email : strtolower(str_replace([' ', '-'], '', $admissionNo)) . '@roots.edu.pk';

            $dupUser = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
            $dupUser->execute([$studentUsername, $loginEmail]);

            if ($dupAdm->fetch()) {
                setFlash('danger', "Duplicate Admission Number '{$admissionNo}'. Each student must have a unique admission number.");
            } elseif (!$secCheck->fetchColumn()) {
                setFlash('danger', 'Invalid section selected for the chosen class.');
            } elseif ($dupUser->fetch()) {
                setFlash('danger', "A login account with username '{$studentUsername}' or email '{$loginEmail}' already exists.");
            } else {
                try {
                    $pdo->beginTransaction();

                    // Auto-fill guardian phone / father name from linked parent if selected
                    if ($parentId) {
                        $pRow = $pdo->prepare("SELECT father_name, phone FROM parents WHERE id = ?");
                        $pRow->execute([$parentId]);
                        $pInfo = $pRow->fetch();
                        if ($pInfo) {
                            if (empty($fatherName)) $fatherName = $pInfo['father_name'];
                            if (empty($guardianPhone)) $guardianPhone = $pInfo['phone'];
                        }
                    }

                    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                    $userStmt = $pdo->prepare("
                        INSERT INTO users (username, email, password, role, status)
                        VALUES (?, ?, ?, 'student', ?)
                    ");
                    $userStmt->execute([$studentUsername, $loginEmail, $hashedPassword, $status === 'active' ? 'active' : 'inactive']);
                    $userId = (int)$pdo->lastInsertId();

                    // Handle Photo Upload securely
                    $photoName = 'default_avatar.png';
                    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) && $_FILES['photo']['size'] <= 2097152) {
                            $uploadDir = __DIR__ . '/../uploads/photos/';
                            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                            $photoName = 'student_' . $userId . '_' . time() . '.' . $ext;
                            move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $photoName);
                        }
                    }

                    $stStmt = $pdo->prepare("
                        INSERT INTO students
                        (user_id, admission_no, roll_no, class_id, section_id, parent_id, father_name, first_name, last_name, gender, dob, admission_date, phone, guardian_phone, email, address, previous_school, photo, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stStmt->execute([
                        $userId, $admissionNo, $rollNo, $classId, $sectionId, $parentId, $fatherName,
                        $firstName, $lastName, $gender, $dob, $admissionDate,
                        $phone, $guardianPhone, !empty($email) ? $email : null, $address, !empty($previousSchool) ? $previousSchool : null,
                        $photoName, $status
                    ]);

                    $pdo->commit();
                    setFlash('success', "Student '{$firstName} {$lastName}' ({$admissionNo}) registered successfully!");
                    redirect(BASE_URL . 'admin/students.php');
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    setFlash('danger', 'Failed to add student: ' . $e->getMessage());
                }
            }
        }
    }

    // 2. EDIT STUDENT
    if ($subAction === 'edit') {
        $studentId      = (int)($_POST['student_id'] ?? 0);
        $admissionNo    = strtoupper(trim($_POST['admission_no'] ?? ''));
        $firstName      = trim($_POST['first_name'] ?? '');
        $lastName       = trim($_POST['last_name'] ?? '');
        $fatherName     = trim($_POST['father_name'] ?? '');
        $gender         = trim($_POST['gender'] ?? 'Male');
        $dob            = trim($_POST['dob'] ?? '');
        $admissionDate  = trim($_POST['admission_date'] ?? '');
        $rollNo         = trim($_POST['roll_no'] ?? '');
        $classId        = (int)($_POST['class_id'] ?? 0);
        $sectionId      = (int)($_POST['section_id'] ?? 0);
        $parentId       = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        $phone          = trim($_POST['phone'] ?? '');
        $guardianPhone  = trim($_POST['guardian_phone'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $address        = trim($_POST['address'] ?? '');
        $previousSchool = trim($_POST['previous_school'] ?? '');
        $status         = in_array($_POST['status'] ?? 'active', ['active', 'inactive', 'graduated']) ? $_POST['status'] : 'active';

        if ($studentId <= 0 || empty($firstName) || empty($lastName) || empty($dob) || empty($rollNo) || $classId <= 0 || $sectionId <= 0) {
            setFlash('danger', 'Please complete all required fields for editing student record.');
        } else {
            // Validate duplicate admission number excluding current student
            $dupAdm = $pdo->prepare("SELECT id FROM students WHERE admission_no = ? AND id != ? LIMIT 1");
            $dupAdm->execute([$admissionNo, $studentId]);

            $secCheck = $pdo->prepare("SELECT id FROM sections WHERE id = ? AND class_id = ?");
            $secCheck->execute([$sectionId, $classId]);

            if (!empty($admissionNo) && $dupAdm->fetch()) {
                setFlash('danger', "Duplicate Admission Number '{$admissionNo}'. Another student already uses this admission number.");
            } elseif (!$secCheck->fetchColumn()) {
                setFlash('danger', 'Selected section does not belong to the selected class.');
            } else {
                try {
                    $pdo->beginTransaction();

                    $curStmt = $pdo->prepare("SELECT user_id, admission_no, admission_date FROM students WHERE id = ? FOR UPDATE");
                    $curStmt->execute([$studentId]);
                    $cur = $curStmt->fetch();
                    if (!$cur) {
                        throw new Exception("Student record not found.");
                    }

                    $finalAdmNo = !empty($admissionNo) ? $admissionNo : $cur['admission_no'];
                    $finalAdmDate = !empty($admissionDate) ? $admissionDate : $cur['admission_date'];

                    $photoUpdateSql = "";
                    $params = [
                        $finalAdmNo, $firstName, $lastName, $fatherName, $gender, $dob, $finalAdmDate, $rollNo,
                        $classId, $sectionId, $parentId, $phone, $guardianPhone, !empty($email) ? $email : null,
                        $address, !empty($previousSchool) ? $previousSchool : null, $status
                    ];

                    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) && $_FILES['photo']['size'] <= 2097152) {
                            $uploadDir = __DIR__ . '/../uploads/photos/';
                            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                            $photoName = 'student_' . $studentId . '_' . time() . '.' . $ext;
                            move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $photoName);
                            $photoUpdateSql = ", photo = ?";
                            $params[] = $photoName;
                        }
                    }

                    $params[] = $studentId;

                    $stmt = $pdo->prepare("
                        UPDATE students SET
                            admission_no = ?, first_name = ?, last_name = ?, father_name = ?,
                            gender = ?, dob = ?, admission_date = ?, roll_no = ?,
                            class_id = ?, section_id = ?, parent_id = ?,
                            phone = ?, guardian_phone = ?, email = ?,
                            address = ?, previous_school = ?, status = ?
                            {$photoUpdateSql}
                        WHERE id = ?
                    ");
                    $stmt->execute($params);

                    // Sync status and optional email to users table
                    if ($cur['user_id']) {
                        $userStatus = ($status === 'active') ? 'active' : 'inactive';
                        if (!empty($email)) {
                            $chkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                            $chkEmail->execute([$email, $cur['user_id']]);
                            if (!$chkEmail->fetch()) {
                                $pdo->prepare("UPDATE users SET email = ?, status = ? WHERE id = ?")
                                    ->execute([$email, $userStatus, $cur['user_id']]);
                            } else {
                                $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$userStatus, $cur['user_id']]);
                            }
                        } else {
                            $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$userStatus, $cur['user_id']]);
                        }
                    }

                    $pdo->commit();
                    setFlash('success', "Student record for '{$firstName} {$lastName}' updated successfully.");
                    redirect(BASE_URL . 'admin/students.php');
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    setFlash('danger', 'Update error: ' . $e->getMessage());
                }
            }
        }
    }

    // 3. DELETE STUDENT (Transaction-safe)
    if ($subAction === 'delete') {
        $studentId = (int)($_POST['student_id'] ?? 0);
        if ($studentId > 0) {
            try {
                $pdo->beginTransaction();
                $uStmt = $pdo->prepare("SELECT user_id, first_name, last_name, photo FROM students WHERE id = ?");
                $uStmt->execute([$studentId]);
                $stRow = $uStmt->fetch();

                if (!$stRow) {
                    throw new Exception("Student record does not exist.");
                }

                // Safely delete dependent records or cascade cleanly
                if (!empty($stRow['user_id'])) {
                    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$stRow['user_id']]);
                } else {
                    $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$studentId]);
                }

                // Remove custom uploaded photo if any
                if (!empty($stRow['photo']) && $stRow['photo'] !== 'default_avatar.png') {
                    $photoFile = __DIR__ . '/../uploads/photos/' . basename($stRow['photo']);
                    if (is_file($photoFile)) {
                        @unlink($photoFile);
                    }
                }

                $pdo->commit();
                setFlash('success', "Student '{$stRow['first_name']} {$stRow['last_name']}' and associated academic records deleted successfully.");
                redirect(BASE_URL . 'admin/students.php');
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                setFlash('danger', 'Could not delete student: ' . $e->getMessage());
            }
        }
    }
}

// =================== SEARCH & FILTER QUERY ===================
$searchKeyword = trim($_GET['search'] ?? '');
$filterClass   = (int)($_GET['class_id'] ?? 0);
$filterSection = (int)($_GET['section_id'] ?? 0);
$filterStatus  = trim($_GET['status'] ?? '');

$whereClauses = ["1=1"];
$queryParams = [];

if (!empty($searchKeyword)) {
    $whereClauses[] = "(s.first_name LIKE ? OR s.last_name LIKE ? OR CONCAT(s.first_name, ' ', s.last_name) LIKE ? OR s.admission_no LIKE ? OR s.roll_no LIKE ? OR s.father_name LIKE ?)";
    $term = "%{$searchKeyword}%";
    $queryParams = array_merge($queryParams, [$term, $term, $term, $term, $term, $term]);
}
if ($filterClass > 0) {
    $whereClauses[] = "s.class_id = ?";
    $queryParams[] = $filterClass;
}
if ($filterSection > 0) {
    $whereClauses[] = "s.section_id = ?";
    $queryParams[] = $filterSection;
}
if (!empty($filterStatus)) {
    $whereClauses[] = "s.status = ?";
    $queryParams[] = $filterStatus;
}

$whereSql = implode(' AND ', $whereClauses);

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM students s WHERE {$whereSql}");
$countStmt->execute($queryParams);
$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRecords / $limit));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limit;
}

$query = "
    SELECT s.*, c.class_name, sec.section_name, p.father_name as linked_father_name, p.phone as parent_phone
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    LEFT JOIN sections sec ON s.section_id = sec.id
    LEFT JOIN parents p ON s.parent_id = p.id
    WHERE {$whereSql}
    ORDER BY c.numeric_level ASC, sec.section_name ASC, s.id ASC
    LIMIT {$limit} OFFSET {$offset}
";
$studentsStmt = $pdo->prepare($query);
$studentsStmt->execute($queryParams);
$studentsList = $studentsStmt->fetchAll();

// If editing via direct URL (?action=edit&id=X)
$editStudent = null;
if ($action === 'edit' && $editId > 0) {
    $editStmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
    $editStmt->execute([$editId]);
    $editStudent = $editStmt->fetch();
}
?>

<!-- Header & Add Button -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h3 class="page-title mb-0">Student Management</h3>
        <p class="page-subtitle">Manage admissions, student directories, class/section assignments, and guardian info.</p>
    </div>
    <button class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addStudentModal">
        <i class="bi bi-person-plus-fill me-1"></i> Register New Student
    </button>
</div>

<!-- Search & Filtering Bar -->
<div class="card border-0 shadow-sm p-3 mb-4">
    <form method="GET" action="" class="row g-2 align-items-center">
        <!-- Search -->
        <div class="col-12 col-lg-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search name, father name, roll #, or Adm #..." value="<?php echo htmlspecialchars($searchKeyword); ?>">
            </div>
        </div>

        <!-- Filter Class -->
        <div class="col-6 col-md-3 col-lg-2">
            <select name="class_id" class="form-select form-select-sm" id="filterClassSelect">
                <option value="">All Classes</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?php echo $c['id']; ?>" <?php echo ($filterClass == $c['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($c['class_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Filter Section -->
        <div class="col-6 col-md-3 col-lg-2">
            <select name="section_id" class="form-select form-select-sm" id="filterSectionSelect">
                <option value="">All Sections</option>
                <?php foreach ($allSections as $sec): ?>
                    <?php if ($filterClass === 0 || (int)$sec['class_id'] === $filterClass): ?>
                        <option value="<?php echo $sec['id']; ?>" <?php echo ($filterSection == $sec['id']) ? 'selected' : ''; ?>>
                            <?php echo ($filterClass > 0) ? 'Section ' . htmlspecialchars($sec['section_name']) : htmlspecialchars($sec['class_name'] . ' - Sec ' . $sec['section_name']); ?>
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Filter Status -->
        <div class="col-6 col-md-3 col-lg-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                <option value="active" <?php echo ($filterStatus === 'active') ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo ($filterStatus === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                <option value="graduated" <?php echo ($filterStatus === 'graduated') ? 'selected' : ''; ?>>Graduated</option>
            </select>
        </div>

        <!-- Submit & Reset -->
        <div class="col-6 col-md-3 col-lg-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-fill">Filter</button>
            <?php if (!empty($searchKeyword) || $filterClass > 0 || $filterSection > 0 || !empty($filterStatus)): ?>
                <a href="<?php echo BASE_URL; ?>admin/students.php" class="btn btn-outline-secondary btn-sm" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Student Directory Table Card -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark">
            <i class="bi bi-people-fill text-primary me-2"></i>Students Directory
        </span>
        <span class="badge bg-secondary-subtle"><?php echo number_format($totalRecords); ?> Students</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Student Info</th>
                    <th>Adm. No</th>
                    <th>Class / Sec</th>
                    <th>Roll No</th>
                    <th>Father / Guardian</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($studentsList)): ?>
                    <?php foreach ($studentsList as $st):
                        $displayFather = $st['father_name'] ?: ($st['linked_father_name'] ?: 'N/A');
                        $displayGPhone = $st['guardian_phone'] ?: ($st['parent_phone'] ?: ($st['phone'] ?: ''));
                    ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="user-avatar" style="width: 34px; height: 34px; font-size: 0.8rem;">
                                        <?php echo strtoupper(substr($st['first_name'], 0, 1) . substr($st['last_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark lh-sm"><?php echo htmlspecialchars($st['first_name'] . ' ' . $st['last_name']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($st['gender']); ?> &bull; <?php echo formatDate($st['dob']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($st['admission_no']); ?></span></td>
                            <td>
                                <span class="fw-medium text-dark"><?php echo htmlspecialchars($st['class_name'] ?? 'N/A'); ?></span>
                                <span class="badge bg-secondary-subtle ms-1">Sec <?php echo htmlspecialchars($st['section_name'] ?? '-'); ?></span>
                            </td>
                            <td><strong><?php echo htmlspecialchars($st['roll_no']); ?></strong></td>
                            <td>
                                <div class="lh-sm fw-medium text-dark"><?php echo htmlspecialchars($displayFather); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($displayGPhone); ?></small>
                            </td>
                            <td>
                                <?php if ($st['status'] === 'active'): ?>
                                    <span class="badge bg-success-subtle text-success">Active</span>
                                <?php elseif ($st['status'] === 'graduated'): ?>
                                    <span class="badge bg-primary-subtle text-primary">Graduated</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?php echo BASE_URL; ?>admin/student_view.php?id=<?php echo $st['id']; ?>" class="btn btn-outline-secondary" title="View Student Profile">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>admin/users.php?role=student&q=<?php echo urlencode($st['admission_no']); ?>" class="btn btn-outline-secondary" title="Manage Login Credentials">
                                        <i class="bi bi-key"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-primary edit-student-btn"
                                            data-id="<?php echo $st['id']; ?>"
                                            data-adm="<?php echo htmlspecialchars($st['admission_no']); ?>"
                                            data-first="<?php echo htmlspecialchars($st['first_name']); ?>"
                                            data-last="<?php echo htmlspecialchars($st['last_name']); ?>"
                                            data-father="<?php echo htmlspecialchars($displayFather === 'N/A' ? '' : $displayFather); ?>"
                                            data-gender="<?php echo htmlspecialchars($st['gender']); ?>"
                                            data-dob="<?php echo htmlspecialchars($st['dob']); ?>"
                                            data-admdate="<?php echo htmlspecialchars($st['admission_date']); ?>"
                                            data-roll="<?php echo htmlspecialchars($st['roll_no']); ?>"
                                            data-class="<?php echo $st['class_id']; ?>"
                                            data-section="<?php echo $st['section_id']; ?>"
                                            data-parent="<?php echo $st['parent_id'] ?? ''; ?>"
                                            data-phone="<?php echo htmlspecialchars($st['phone'] ?? ''); ?>"
                                            data-gphone="<?php echo htmlspecialchars($displayGPhone); ?>"
                                            data-email="<?php echo htmlspecialchars($st['email'] ?? ''); ?>"
                                            data-address="<?php echo htmlspecialchars($st['address'] ?? ''); ?>"
                                            data-prevschool="<?php echo htmlspecialchars($st['previous_school'] ?? ''); ?>"
                                            data-status="<?php echo htmlspecialchars($st['status']); ?>"
                                            title="Edit Student">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger delete-student-btn"
                                            data-id="<?php echo $st['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($st['first_name'] . ' ' . $st['last_name'] . ' (' . $st['admission_no'] . ')'); ?>"
                                            title="Delete Student">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-people fs-1 opacity-50 mb-2 d-block"></i>
                            <p class="mb-0">No student records matching your search or filter criteria.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Compact Responsive Pagination Controls -->
    <?php if ($totalPages > 1):
        $qs = '&search=' . urlencode($searchKeyword) . '&class_id=' . $filterClass . '&section_id=' . $filterSection . '&status=' . urlencode($filterStatus);
        $startPage = max(1, $page - 2);
        $endPage = min($totalPages, $page + 2);
    ?>
        <div class="card-footer d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
            <small class="text-muted">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $totalRecords); ?> of <?php echo $totalRecords; ?> students</small>
            <nav aria-label="Student pagination">
                <ul class="pagination pagination-sm mb-0 flex-wrap">
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page - 1 . $qs; ?>">Prev</a>
                    </li>
                    <?php if ($startPage > 1): ?>
                        <li class="page-item"><a class="page-link" href="?page=1<?php echo $qs; ?>">1</a></li>
                        <?php if ($startPage > 2): ?><li class="page-item disabled"><span class="page-link">&hellip;</span></li><?php endif; ?>
                    <?php endif; ?>
                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                        <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i . $qs; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <?php if ($endPage < $totalPages): ?>
                        <?php if ($endPage < $totalPages - 1): ?><li class="page-item disabled"><span class="page-link">&hellip;</span></li><?php endif; ?>
                        <li class="page-item"><a class="page-link" href="?page=<?php echo $totalPages . $qs; ?>"><?php echo $totalPages; ?></a></li>
                    <?php endif; ?>
                    <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1 . $qs; ?>">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<!-- ================= ADD STUDENT MODAL ================= -->
<div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="addStudentModalLabel"><i class="bi bi-person-plus-fill me-2"></i>Register New Student</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="sub_action" value="add">

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12"><h6 class="fw-bold text-primary border-bottom pb-1 mb-1">1. Personal &amp; Guardian Details</h6></div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" class="form-control form-control-sm" required placeholder="e.g. Muhammad">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Last Name <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" class="form-control form-control-sm" required placeholder="e.g. Ahmed">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Father / Guardian Name <span class="text-danger">*</span></label>
                            <input type="text" name="father_name" class="form-control form-control-sm" required placeholder="e.g. Tariq Mahmood">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Gender <span class="text-danger">*</span></label>
                            <select name="gender" class="form-select form-select-sm" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                            <input type="date" name="dob" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Student Contact Phone</label>
                            <input type="text" name="phone" class="form-control form-control-sm" placeholder="0300-1234567">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Guardian Contact Phone</label>
                            <input type="text" name="guardian_phone" class="form-control form-control-sm" placeholder="0321-7654321">
                        </div>
                        <div class="col-12 col-sm-8">
                            <label class="form-label">Complete Address</label>
                            <input type="text" name="address" class="form-control form-control-sm" placeholder="House No, Street, Sector/Town, City">
                        </div>

                        <div class="col-12 mt-3"><h6 class="fw-bold text-primary border-bottom pb-1 mb-1">2. Academic Assignment</h6></div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Admission No (Optional)</label>
                            <input type="text" name="admission_no" class="form-control form-control-sm" placeholder="Auto-generated if blank">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Class <span class="text-danger">*</span></label>
                            <select name="class_id" class="form-select form-select-sm" id="modalClassSelect" required>
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Section <span class="text-danger">*</span></label>
                            <select name="section_id" class="form-select form-select-sm" id="modalSectionSelect" required>
                                <option value="">Select Class First</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Roll No <span class="text-danger">*</span></label>
                            <input type="text" name="roll_no" class="form-control form-control-sm" required placeholder="e.g. A-11">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Admission Date</label>
                            <input type="date" name="admission_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Previous School</label>
                            <input type="text" name="previous_school" class="form-control form-control-sm" placeholder="If transferred">
                        </div>

                        <div class="col-12 mt-3"><h6 class="fw-bold text-primary border-bottom pb-1 mb-1">3. Portal Login &amp; Guardian Account</h6></div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Link Existing Parent Account</label>
                            <select name="parent_id" class="form-select form-select-sm">
                                <option value="">-- No Linked Parent Account --</option>
                                <?php foreach ($parents as $p): ?>
                                    <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['father_name']); ?> (<?php echo htmlspecialchars($p['phone']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Student Email (Optional)</label>
                            <input type="email" name="email" class="form-control form-control-sm" placeholder="student@roots.edu.pk">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Default Password</label>
                            <input type="text" name="password" class="form-control form-control-sm" value="student123">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Photograph</label>
                            <input type="file" name="photo" class="form-control form-control-sm" accept="image/*">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-save me-1"></i>Save Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= EDIT STUDENT MODAL ================= -->
<div class="modal fade" id="editStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Student Information</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="sub_action" value="edit">
                <input type="hidden" name="student_id" id="editStudentId">

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Admission No <span class="text-danger">*</span></label>
                            <input type="text" name="admission_no" id="editAdmissionNo" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" id="editFirstName" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Last Name <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" id="editLastName" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Father / Guardian Name <span class="text-danger">*</span></label>
                            <input type="text" name="father_name" id="editFatherName" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Gender <span class="text-danger">*</span></label>
                            <select name="gender" id="editGender" class="form-select form-select-sm" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                            <input type="date" name="dob" id="editDob" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Class <span class="text-danger">*</span></label>
                            <select name="class_id" id="editClassId" class="form-select form-select-sm" required>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Section <span class="text-danger">*</span></label>
                            <select name="section_id" id="editSectionId" class="form-select form-select-sm" required>
                                <?php foreach ($allSections as $s): ?>
                                    <option value="<?php echo $s['id']; ?>" data-class="<?php echo $s['class_id']; ?>">
                                        Section <?php echo htmlspecialchars($s['section_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Roll Number <span class="text-danger">*</span></label>
                            <input type="text" name="roll_no" id="editRollNo" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Student Phone</label>
                            <input type="text" name="phone" id="editPhone" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Guardian Phone</label>
                            <input type="text" name="guardian_phone" id="editGuardianPhone" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Status</label>
                            <select name="status" id="editStatus" class="form-select form-select-sm">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="graduated">Graduated</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Email (Optional)</label>
                            <input type="email" name="email" id="editEmail" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Admission Date</label>
                            <input type="date" name="admission_date" id="editAdmissionDate" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Link Parent Account</label>
                            <select name="parent_id" id="editParentId" class="form-select form-select-sm">
                                <option value="">-- None --</option>
                                <?php foreach ($parents as $p): ?>
                                    <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['father_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Previous School</label>
                            <input type="text" name="previous_school" id="editPrevSchool" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Update Photo (Optional)</label>
                            <input type="file" name="photo" class="form-control form-control-sm" accept="image/*">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">Complete Address</label>
                            <input type="text" name="address" id="editAddress" class="form-control form-control-sm">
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
<div class="modal fade" id="deleteStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-body text-center p-4">
                <i class="bi bi-exclamation-triangle-fill text-danger fs-1 mb-2 d-block"></i>
                <h5 class="fw-bold">Confirm Deletion</h5>
                <p class="text-muted small">Are you sure you want to delete student <strong id="deleteStudentName"></strong>? This will permanently remove their attendance, marks, and fee vouchers.</p>
                <form method="POST" action="">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="sub_action" value="delete">
                    <input type="hidden" name="student_id" id="deleteStudentId">
                    <div class="d-flex justify-content-center gap-2 mt-3">
                        <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger btn-sm px-3">Delete Student</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Section Data & Administrator Scripts -->
<script>
const allSectionsData = <?php echo json_encode($allSections); ?>;
const autoOpenStudentAction = <?php echo json_encode($action === 'new' ? 'new' : ($editStudent ? (int)$editStudent['id'] : '')); ?>;
</script>
<script src="<?php echo BASE_URL; ?>assets/js/admin.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
