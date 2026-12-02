<?php
/**
 * Subject Management & Teacher Assignments
 * Roots School System
 */

$pageTitle = "Subjects & Assignments";
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$pdo = getDB();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $subAction = $_POST['sub_action'] ?? '';

    // 1. ADD SUBJECT
    if ($subAction === 'add_subject') {
        $subjectName = trim($_POST['subject_name'] ?? '');
        $subjectCode = strtoupper(trim($_POST['subject_code'] ?? ''));
        $classId     = (int)($_POST['class_id'] ?? 0);

        if (empty($subjectName) || empty($subjectCode) || $classId <= 0) {
            setFlash('danger', 'Please enter Subject Name, Subject Code, and select a Class.');
        } else {
            try {
                $dup = $pdo->prepare("SELECT id FROM subjects WHERE subject_code = ? LIMIT 1");
                $dup->execute([$subjectCode]);
                if ($dup->fetch()) {
                    setFlash('danger', "Subject Code '{$subjectCode}' already exists.");
                } else {
                    $stmt = $pdo->prepare("INSERT INTO subjects (subject_name, subject_code, class_id) VALUES (?, ?, ?)");
                    $stmt->execute([$subjectName, $subjectCode, $classId]);
                    setFlash('success', "Subject '{$subjectName}' added successfully.");
                    redirect(BASE_URL . 'admin/subjects.php?class_id=' . $classId);
                }
            } catch (Exception $e) {
                setFlash('danger', "Error adding subject: " . $e->getMessage());
            }
        }
    }

    // 2. EDIT SUBJECT
    if ($subAction === 'edit_subject') {
        $subjectId   = (int)($_POST['subject_id'] ?? 0);
        $subjectName = trim($_POST['subject_name'] ?? '');
        $subjectCode = strtoupper(trim($_POST['subject_code'] ?? ''));
        $classId     = (int)($_POST['class_id'] ?? 0);

        if ($subjectId <= 0 || empty($subjectName) || empty($subjectCode) || $classId <= 0) {
            setFlash('danger', 'Please complete all required subject fields.');
        } else {
            try {
                $dup = $pdo->prepare("SELECT id FROM subjects WHERE subject_code = ? AND id != ? LIMIT 1");
                $dup->execute([$subjectCode, $subjectId]);
                if ($dup->fetch()) {
                    setFlash('danger', "Subject Code '{$subjectCode}' is already used by another subject.");
                } else {
                    $stmt = $pdo->prepare("UPDATE subjects SET subject_name = ?, subject_code = ?, class_id = ? WHERE id = ?");
                    $stmt->execute([$subjectName, $subjectCode, $classId, $subjectId]);
                    setFlash('success', "Subject '{$subjectName}' updated successfully.");
                }
            } catch (Exception $e) {
                setFlash('danger', "Error updating subject: " . $e->getMessage());
            }
        }
        redirect(BASE_URL . 'admin/subjects.php?class_id=' . $classId);
    }

    // 3. ASSIGN TEACHER TO SUBJECT & SECTION
    if ($subAction === 'assign_teacher') {
        $teacherId = (int)($_POST['teacher_id'] ?? 0);
        $classId   = (int)($_POST['class_id'] ?? 0);
        $sectionId = (int)($_POST['section_id'] ?? 0);
        $subjectId = (int)($_POST['subject_id'] ?? 0);

        if ($teacherId > 0 && $classId > 0 && $sectionId > 0 && $subjectId > 0) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO teacher_assignments (teacher_id, class_id, section_id, subject_id)
                    VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE teacher_id = VALUES(teacher_id)
                ");
                $stmt->execute([$teacherId, $classId, $sectionId, $subjectId]);
                setFlash('success', "Teacher assigned to subject successfully.");
                redirect(BASE_URL . 'admin/subjects.php?class_id=' . $classId);
            } catch (Exception $e) {
                setFlash('danger', "Assignment error: " . $e->getMessage());
            }
        } else {
            setFlash('danger', 'Please select Teacher, Class, Section, and Subject.');
        }
    }

    // 4. DELETE SUBJECT
    if ($subAction === 'delete_subject') {
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        if ($subjectId > 0) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM subjects WHERE id = ?")->execute([$subjectId]);
                $pdo->commit();
                setFlash('success', "Subject deleted successfully.");
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                setFlash('danger', "Delete error: " . $e->getMessage());
            }
        }
        redirect(BASE_URL . 'admin/subjects.php');
    }

    // 5. REMOVE ASSIGNMENT
    if ($subAction === 'delete_assignment') {
        $assignmentId = (int)($_POST['assignment_id'] ?? 0);
        if ($assignmentId > 0) {
            try {
                $pdo->prepare("DELETE FROM teacher_assignments WHERE id = ?")->execute([$assignmentId]);
                setFlash('success', "Teacher assignment removed.");
            } catch (Exception $e) {
                setFlash('danger', "Error removing assignment: " . $e->getMessage());
            }
        }
        redirect(BASE_URL . 'admin/subjects.php');
    }
}

// Filters
$filterClassId = (int)($_GET['class_id'] ?? 0);

// Fetch Classes, Sections, Teachers
$classes     = $pdo->query("SELECT * FROM classes ORDER BY numeric_level ASC")->fetchAll();
$allSections = $pdo->query("SELECT * FROM sections ORDER BY class_id ASC, section_name ASC")->fetchAll();
$teachers    = $pdo->query("SELECT id, first_name, last_name, employee_id, specialization FROM teachers WHERE status = 'active' ORDER BY first_name ASC")->fetchAll();

// Fetch All Subjects (for JS modal cascading)
$allSubjects = $pdo->query("
    SELECT sub.*, c.class_name
    FROM subjects sub
    JOIN classes c ON sub.class_id = c.id
    ORDER BY c.numeric_level ASC, sub.subject_name ASC
")->fetchAll();

// Filtered Subjects
$subjects = $filterClassId > 0
    ? array_values(array_filter($allSubjects, fn($s) => (int)$s['class_id'] === $filterClassId))
    : $allSubjects;

// Fetch Current Assignments
$assignSql = "
    SELECT ta.id, t.first_name, t.last_name, t.employee_id,
           c.class_name, sec.section_name, sub.subject_name, sub.subject_code
    FROM teacher_assignments ta
    JOIN teachers t ON ta.teacher_id = t.id
    JOIN classes c ON ta.class_id = c.id
    JOIN sections sec ON ta.section_id = sec.id
    JOIN subjects sub ON ta.subject_id = sub.id
";
$assignParams = [];
if ($filterClassId > 0) {
    $assignSql .= " WHERE ta.class_id = ? ";
    $assignParams[] = $filterClassId;
}
$assignSql .= " ORDER BY c.numeric_level ASC, sec.section_name ASC, sub.subject_name ASC ";
$assignStmt = $pdo->prepare($assignSql);
$assignStmt->execute($assignParams);
$assignments = $assignStmt->fetchAll();
?>

<!-- Header -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h3 class="page-title mb-0">Subjects &amp; Faculty Assignments</h3>
        <p class="page-subtitle">Manage curriculum subjects for all 13 classes and assign subject teachers per section.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-outline-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
            <i class="bi bi-journal-plus me-1"></i> Add Subject
        </button>
        <button class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#assignTeacherModal">
            <i class="bi bi-person-check-fill me-1"></i> Assign Faculty
        </button>
    </div>
</div>

<!-- Class Filter Bar -->
<div class="card border-0 shadow-sm p-3 mb-4">
    <form method="GET" action="" class="row g-2 align-items-center">
        <div class="col-12 col-sm-6 col-md-4">
            <select name="class_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0">All Classes (Show Complete Curriculum)</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?php echo $c['id']; ?>" <?php echo ($filterClassId === (int)$c['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($c['class_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <?php if ($filterClassId > 0): ?>
                <a href="<?php echo BASE_URL; ?>admin/subjects.php" class="btn btn-outline-secondary btn-sm">Reset Filter</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="row g-4">
    <!-- Left Column: Subjects Directory -->
    <div class="col-12 col-xl-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-journal-bookmark-fill text-primary me-2"></i>Curriculum Subjects</span>
                <span class="badge bg-secondary-subtle"><?php echo count($subjects); ?> Subjects</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Code</th>
                            <th>Class</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($subjects)): ?>
                            <?php foreach ($subjects as $s): ?>
                                <tr>
                                    <td><strong class="text-dark"><?php echo htmlspecialchars($s['subject_name']); ?></strong></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($s['subject_code']); ?></span></td>
                                    <td><?php echo htmlspecialchars($s['class_name']); ?></td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary edit-subject-btn"
                                                data-id="<?php echo $s['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($s['subject_name']); ?>"
                                                data-code="<?php echo htmlspecialchars($s['subject_code']); ?>"
                                                data-class="<?php echo $s['class_id']; ?>"
                                                title="Edit Subject">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form method="POST" action="" class="d-inline" onsubmit="return confirm('Delete subject <?php echo htmlspecialchars(addslashes($s['subject_name'])); ?>?');">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="sub_action" value="delete_subject">
                                                <input type="hidden" name="subject_id" value="<?php echo $s['id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger" title="Delete Subject">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted">No subjects found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Teacher Assignments -->
    <div class="col-12 col-xl-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-diagram-3-fill text-success me-2"></i>Faculty Subject Assignments</span>
                <span class="badge bg-secondary-subtle"><?php echo count($assignments); ?> Assignments</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Teacher</th>
                            <th>Class &amp; Section</th>
                            <th>Subject</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($assignments)): ?>
                            <?php foreach ($assignments as $a): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark"><?php echo htmlspecialchars($a['first_name'] . ' ' . $a['last_name']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($a['employee_id']); ?></small>
                                    </td>
                                    <td>
                                        <span class="fw-medium"><?php echo htmlspecialchars($a['class_name']); ?></span>
                                        <span class="badge bg-secondary-subtle ms-1">Sec <?php echo htmlspecialchars($a['section_name']); ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary">
                                            <?php echo htmlspecialchars($a['subject_name']); ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <form method="POST" action="" class="d-inline" onsubmit="return confirm('Remove this faculty assignment?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="sub_action" value="delete_assignment">
                                            <input type="hidden" name="assignment_id" value="<?php echo $a['id']; ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Remove Assignment">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted">No faculty assignments allocated yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ================= ADD SUBJECT MODAL ================= -->
<div class="modal fade" id="addSubjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-journal-plus me-2"></i>Add Subject</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="sub_action" value="add_subject">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Subject Name <span class="text-danger">*</span></label>
                        <input type="text" name="subject_name" class="form-control form-control-sm" required placeholder="e.g. Mathematics, English, Physics">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject Code <span class="text-danger">*</span></label>
                        <input type="text" name="subject_code" class="form-control form-control-sm text-uppercase" required placeholder="e.g. MATH-C09">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Class Level <span class="text-danger">*</span></label>
                        <select name="class_id" class="form-select form-select-sm" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo ($filterClassId === (int)$c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Save Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= EDIT SUBJECT MODAL ================= -->
<div class="modal fade" id="editSubjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Subject</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="sub_action" value="edit_subject">
                <input type="hidden" name="subject_id" id="editSubjectId">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Subject Name <span class="text-danger">*</span></label>
                        <input type="text" name="subject_name" id="editSubjectName" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject Code <span class="text-danger">*</span></label>
                        <input type="text" name="subject_code" id="editSubjectCode" class="form-control form-control-sm text-uppercase" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Class Level <span class="text-danger">*</span></label>
                        <select name="class_id" id="editSubjectClass" class="form-select form-select-sm" required>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Update Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= ASSIGN TEACHER MODAL ================= -->
<div class="modal fade" id="assignTeacherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-check-fill me-2"></i>Assign Faculty Member</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="sub_action" value="assign_teacher">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Select Teacher <span class="text-danger">*</span></label>
                        <select name="teacher_id" class="form-select form-select-sm" required>
                            <option value="">Choose Teacher</option>
                            <?php foreach ($teachers as $t): ?>
                                <option value="<?php echo $t['id']; ?>">
                                    <?php echo htmlspecialchars($t['first_name'] . ' ' . $t['last_name'] . ' (' . ($t['specialization'] ?: $t['employee_id']) . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Class <span class="text-danger">*</span></label>
                            <select name="class_id" id="assignClassSelect" class="form-select form-select-sm" required>
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Section <span class="text-danger">*</span></label>
                            <select name="section_id" id="assignSectionSelect" class="form-select form-select-sm" required>
                                <option value="">Select Section</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Subject <span class="text-danger">*</span></label>
                        <select name="subject_id" id="assignSubjectSelect" class="form-select form-select-sm" required>
                            <option value="">Select Subject</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Assign Teacher</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Section & Subject Data & Administrator Scripts -->
<script>
const allSectionsData = <?php echo json_encode($allSections); ?>;
const allSubjectsData = <?php echo json_encode($allSubjects); ?>;
</script>
<script src="<?php echo BASE_URL; ?>assets/js/admin.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
