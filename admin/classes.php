<?php
/**
 * Class & Section Management Module
 * Roots School System
 */

$pageTitle = "Classes & Sections";
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$pdo = getDB();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $subAction = $_POST['sub_action'] ?? '';

    // 1. ADD CLASS
    if ($subAction === 'add_class') {
        $className = trim($_POST['class_name'] ?? '');
        $level     = (int)($_POST['numeric_level'] ?? 1);

        if (empty($className)) {
            setFlash('danger', 'Class name is required.');
        } else {
            try {
                $dup = $pdo->prepare("SELECT id FROM classes WHERE LOWER(class_name) = LOWER(?) LIMIT 1");
                $dup->execute([$className]);
                if ($dup->fetch()) {
                    setFlash('danger', "Class '{$className}' already exists.");
                } else {
                    $stmt = $pdo->prepare("INSERT INTO classes (class_name, numeric_level) VALUES (?, ?)");
                    $stmt->execute([$className, $level]);
                    setFlash('success', "Class '{$className}' created successfully.");
                    redirect(BASE_URL . 'admin/classes.php');
                }
            } catch (Exception $e) {
                setFlash('danger', "Error creating class: " . $e->getMessage());
            }
        }
    }

    // 2. EDIT CLASS
    if ($subAction === 'edit_class') {
        $classId   = (int)($_POST['class_id'] ?? 0);
        $className = trim($_POST['class_name'] ?? '');
        $level     = (int)($_POST['numeric_level'] ?? 1);

        if ($classId > 0 && !empty($className)) {
            try {
                $dup = $pdo->prepare("SELECT id FROM classes WHERE LOWER(class_name) = LOWER(?) AND id != ? LIMIT 1");
                $dup->execute([$className, $classId]);
                if ($dup->fetch()) {
                    setFlash('danger', "Another class named '{$className}' already exists.");
                } else {
                    $stmt = $pdo->prepare("UPDATE classes SET class_name = ?, numeric_level = ? WHERE id = ?");
                    $stmt->execute([$className, $level, $classId]);
                    setFlash('success', "Class '{$className}' updated successfully.");
                }
            } catch (Exception $e) {
                setFlash('danger', "Error updating class: " . $e->getMessage());
            }
        } else {
            setFlash('danger', 'Invalid class data.');
        }
        redirect(BASE_URL . 'admin/classes.php');
    }

    // 3. DELETE CLASS
    if ($subAction === 'delete_class') {
        $classId = (int)($_POST['class_id'] ?? 0);
        if ($classId > 0) {
            try {
                $pdo->beginTransaction();
                $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE class_id = ?");
                $cntStmt->execute([$classId]);
                $cnt = (int)$cntStmt->fetchColumn();

                if ($cnt > 0) {
                    $pdo->rollBack();
                    setFlash('danger', "Cannot delete class: {$cnt} student(s) are currently enrolled in this class. Please reassign or remove students first.");
                } else {
                    $pdo->prepare("DELETE FROM classes WHERE id = ?")->execute([$classId]);
                    $pdo->commit();
                    setFlash('success', "Class removed successfully.");
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                setFlash('danger', "Delete error: " . $e->getMessage());
            }
        }
        redirect(BASE_URL . 'admin/classes.php');
    }

    // 4. ADD SECTION
    if ($subAction === 'add_section') {
        $classId        = (int)($_POST['class_id'] ?? 0);
        $sectionName    = strtoupper(trim($_POST['section_name'] ?? ''));
        $roomNo         = trim($_POST['room_no'] ?? '');
        $capacity       = max(1, (int)($_POST['capacity'] ?? 35));
        $classTeacherId = !empty($_POST['class_teacher_id']) ? (int)$_POST['class_teacher_id'] : null;

        if ($classId > 0 && !empty($sectionName)) {
            try {
                $dup = $pdo->prepare("SELECT id FROM sections WHERE class_id = ? AND UPPER(section_name) = UPPER(?) LIMIT 1");
                $dup->execute([$classId, $sectionName]);
                if ($dup->fetch()) {
                    setFlash('danger', "Section '{$sectionName}' already exists in this class.");
                } else {
                    $stmt = $pdo->prepare("INSERT INTO sections (class_id, section_name, room_no, capacity, class_teacher_id) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$classId, $sectionName, $roomNo, $capacity, $classTeacherId]);
                    setFlash('success', "Section '{$sectionName}' added successfully.");
                    redirect(BASE_URL . 'admin/classes.php');
                }
            } catch (Exception $e) {
                setFlash('danger', "Section could not be created: " . $e->getMessage());
            }
        } else {
            setFlash('danger', 'Please select a class and enter a section name.');
        }
    }

    // 5. EDIT SECTION
    if ($subAction === 'edit_section') {
        $sectionId      = (int)($_POST['section_id'] ?? 0);
        $classId        = (int)($_POST['class_id'] ?? 0);
        $sectionName    = strtoupper(trim($_POST['section_name'] ?? ''));
        $roomNo         = trim($_POST['room_no'] ?? '');
        $capacity       = max(1, (int)($_POST['capacity'] ?? 35));
        $classTeacherId = !empty($_POST['class_teacher_id']) ? (int)$_POST['class_teacher_id'] : null;

        if ($sectionId > 0 && $classId > 0 && !empty($sectionName)) {
            try {
                $dup = $pdo->prepare("SELECT id FROM sections WHERE class_id = ? AND UPPER(section_name) = UPPER(?) AND id != ? LIMIT 1");
                $dup->execute([$classId, $sectionName, $sectionId]);
                if ($dup->fetch()) {
                    setFlash('danger', "Section '{$sectionName}' already exists in the target class.");
                } else {
                    $stmt = $pdo->prepare("UPDATE sections SET class_id = ?, section_name = ?, room_no = ?, capacity = ?, class_teacher_id = ? WHERE id = ?");
                    $stmt->execute([$classId, $sectionName, $roomNo, $capacity, $classTeacherId, $sectionId]);
                    setFlash('success', "Section '{$sectionName}' updated successfully.");
                }
            } catch (Exception $e) {
                setFlash('danger', "Error updating section: " . $e->getMessage());
            }
        } else {
            setFlash('danger', 'Please complete all required section fields.');
        }
        redirect(BASE_URL . 'admin/classes.php');
    }

    // 6. DELETE SECTION
    if ($subAction === 'delete_section') {
        $sectionId = (int)($_POST['section_id'] ?? 0);
        if ($sectionId > 0) {
            try {
                $pdo->beginTransaction();
                $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE section_id = ?");
                $cntStmt->execute([$sectionId]);
                $cnt = (int)$cntStmt->fetchColumn();

                if ($cnt > 0) {
                    $pdo->rollBack();
                    setFlash('danger', "Cannot delete section: {$cnt} student(s) are assigned to this section.");
                } else {
                    $pdo->prepare("DELETE FROM sections WHERE id = ?")->execute([$sectionId]);
                    $pdo->commit();
                    setFlash('success', "Section removed successfully.");
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                setFlash('danger', "Delete error: " . $e->getMessage());
            }
        }
        redirect(BASE_URL . 'admin/classes.php');
    }
}

// Fetch classes with section and student counts
$classes = $pdo->query("
    SELECT c.*,
           COUNT(DISTINCT s.id) AS student_count,
           COUNT(DISTINCT sec.id) AS section_count
    FROM classes c
    LEFT JOIN students s ON c.id = s.class_id AND s.status = 'active'
    LEFT JOIN sections sec ON c.id = sec.class_id
    GROUP BY c.id
    ORDER BY c.numeric_level ASC
")->fetchAll();

// Filter sections by class if selected
$filterClassId = (int)($_GET['class_id'] ?? 0);
$secSql = "
    SELECT sec.*, c.class_name,
           t.first_name as ct_first, t.last_name as ct_last,
           COUNT(s.id) AS enrolled_students
    FROM sections sec
    JOIN classes c ON sec.class_id = c.id
    LEFT JOIN teachers t ON sec.class_teacher_id = t.id
    LEFT JOIN students s ON sec.id = s.section_id AND s.status = 'active'
";
$secParams = [];
if ($filterClassId > 0) {
    $secSql .= " WHERE sec.class_id = ? ";
    $secParams[] = $filterClassId;
}
$secSql .= " GROUP BY sec.id ORDER BY c.numeric_level ASC, sec.section_name ASC ";
$secStmt = $pdo->prepare($secSql);
$secStmt->execute($secParams);
$sections = $secStmt->fetchAll();

// Fetch active teachers for Class Teacher dropdown
$teachersList = $pdo->query("SELECT id, employee_id, first_name, last_name FROM teachers WHERE status = 'active' ORDER BY first_name ASC")->fetchAll();
?>

<!-- Header -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h3 class="page-title mb-0">Classes &amp; Sections</h3>
        <p class="page-subtitle">Manage classes (Playgroup to Class 10), Section A &amp; B, classroom allocation, and class teachers.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addClassModal">
            <i class="bi bi-plus-circle me-1"></i> Add New Class
        </button>
        <button class="btn btn-outline-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addSectionModal">
            <i class="bi bi-grid-3x3-gap me-1"></i> Add Section
        </button>
    </div>
</div>

<div class="row g-4">
    <!-- Classes Overview Column -->
    <div class="col-12 col-xl-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-building text-primary me-2"></i>School Classes</span>
                <span class="badge bg-secondary-subtle"><?php echo count($classes); ?> Classes</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Class Name</th>
                            <th>Level</th>
                            <th>Sections</th>
                            <th>Enrolled</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($classes)): ?>
                            <?php foreach ($classes as $c): ?>
                                <tr>
                                    <td>
                                        <a href="?class_id=<?php echo $c['id']; ?>" class="fw-bold text-dark text-decoration-none">
                                            <?php echo htmlspecialchars($c['class_name']); ?>
                                        </a>
                                    </td>
                                    <td><span class="badge bg-light text-secondary border">#<?php echo $c['numeric_level']; ?></span></td>
                                    <td><span class="badge bg-primary-subtle text-primary"><?php echo $c['section_count']; ?> Sec</span></td>
                                    <td><span class="badge bg-success-subtle text-success"><?php echo $c['student_count']; ?> Students</span></td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary edit-class-btn"
                                                data-id="<?php echo $c['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($c['class_name']); ?>"
                                                data-level="<?php echo $c['numeric_level']; ?>"
                                                title="Edit Class">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form method="POST" action="" class="d-inline" onsubmit="return confirm('Delete class <?php echo htmlspecialchars(addslashes($c['class_name'])); ?>?');">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="sub_action" value="delete_class">
                                                <input type="hidden" name="class_id" value="<?php echo $c['id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger" title="<?php echo ($c['student_count'] > 0) ? 'Cannot delete while students are enrolled' : 'Delete Class'; ?>" <?php echo ($c['student_count'] > 0) ? 'disabled' : ''; ?>>
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">No classes configured yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Sections Detail Column -->
    <div class="col-12 col-xl-7">
        <div class="card h-100">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-door-open-fill text-primary me-2"></i>Sections, Rooms &amp; Class Teachers</span>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($filterClassId > 0): ?>
                        <a href="<?php echo BASE_URL; ?>admin/classes.php" class="btn btn-outline-secondary btn-sm py-0.5 px-2">Show All</a>
                    <?php endif; ?>
                    <span class="badge bg-secondary-subtle"><?php echo count($sections); ?> Sections</span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Class &amp; Section</th>
                            <th>Class Teacher</th>
                            <th>Room No</th>
                            <th>Enrolled / Cap</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($sections)): ?>
                            <?php foreach ($sections as $sec):
                                $occupancyPct = ($sec['capacity'] > 0) ? round(($sec['enrolled_students'] / $sec['capacity']) * 100) : 0;
                            ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($sec['class_name']); ?></div>
                                        <span class="badge bg-primary-subtle text-primary">Section <?php echo htmlspecialchars($sec['section_name']); ?></span>
                                    </td>
                                    <td>
                                        <?php if (!empty($sec['ct_first'])): ?>
                                            <span class="small fw-medium text-dark"><?php echo htmlspecialchars($sec['ct_first'] . ' ' . $sec['ct_last']); ?></span>
                                        <?php else: ?>
                                            <span class="small text-muted">Not Assigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="text-muted small"><i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($sec['room_no'] ?: 'N/A'); ?></span></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="small fw-semibold"><?php echo $sec['enrolled_students']; ?> / <?php echo $sec['capacity']; ?></span>
                                            <div class="progress flex-fill" style="height: 6px; min-width: 50px; max-width: 70px;">
                                                <div class="progress-bar <?php echo ($occupancyPct >= 90) ? 'bg-danger' : 'bg-primary'; ?>" style="width: <?php echo min(100, $occupancyPct); ?>%;"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary edit-section-btn"
                                                data-id="<?php echo $sec['id']; ?>"
                                                data-class="<?php echo $sec['class_id']; ?>"
                                                data-name="<?php echo htmlspecialchars($sec['section_name']); ?>"
                                                data-room="<?php echo htmlspecialchars($sec['room_no'] ?? ''); ?>"
                                                data-capacity="<?php echo $sec['capacity']; ?>"
                                                data-teacher="<?php echo $sec['class_teacher_id'] ?? ''; ?>"
                                                title="Edit Section">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form method="POST" action="" class="d-inline" onsubmit="return confirm('Delete Section <?php echo htmlspecialchars(addslashes($sec['section_name'])); ?>?');">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="sub_action" value="delete_section">
                                                <input type="hidden" name="section_id" value="<?php echo $sec['id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger" title="<?php echo ($sec['enrolled_students'] > 0) ? 'Cannot delete while students are assigned' : 'Delete Section'; ?>" <?php echo ($sec['enrolled_students'] > 0) ? 'disabled' : ''; ?>>
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">No sections configured yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ================= ADD CLASS MODAL ================= -->
<div class="modal fade" id="addClassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2"></i>Add Class</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="sub_action" value="add_class">
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label">Class Name <span class="text-danger">*</span></label>
                        <input type="text" name="class_name" class="form-control form-control-sm" required placeholder="e.g. Playgroup, Class 1">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Numeric Level <span class="text-danger">*</span></label>
                        <input type="number" name="numeric_level" class="form-control form-control-sm" required min="0" max="20" value="<?php echo count($classes) + 1; ?>">
                        <small class="text-muted" style="font-size: 0.72rem;">Order sequence (e.g. 1 for Playgroup)</small>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Create Class</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= ADD SECTION MODAL ================= -->
<div class="modal fade" id="addSectionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-grid-3x3-gap me-2"></i>Add Section to Class</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="sub_action" value="add_section">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Target Class <span class="text-danger">*</span></label>
                            <select name="class_id" class="form-select form-select-sm" required>
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Section Name <span class="text-danger">*</span></label>
                            <input type="text" name="section_name" class="form-control form-control-sm" required placeholder="e.g. A, B, C">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Room Number</label>
                            <input type="text" name="room_no" class="form-control form-control-sm" placeholder="e.g. Room 204">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Seating Capacity</label>
                            <input type="number" name="capacity" class="form-control form-control-sm" value="35" min="10" max="60">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Class Teacher</label>
                            <select name="class_teacher_id" class="form-select form-select-sm">
                                <option value="">-- Select Class Teacher (Optional) --</option>
                                <?php foreach ($teachersList as $tl): ?>
                                    <option value="<?php echo $tl['id']; ?>"><?php echo htmlspecialchars($tl['first_name'] . ' ' . $tl['last_name'] . ' (' . $tl['employee_id'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Add Section</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= EDIT CLASS MODAL ================= -->
<div class="modal fade" id="editClassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil me-2"></i>Edit Class</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="sub_action" value="edit_class">
                <input type="hidden" name="class_id" id="editClassId">
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label">Class Name <span class="text-danger">*</span></label>
                        <input type="text" name="class_name" id="editClassName" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Numeric Level <span class="text-danger">*</span></label>
                        <input type="number" name="numeric_level" id="editClassLevel" class="form-control form-control-sm" required min="0" max="20">
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Update Class</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= EDIT SECTION MODAL ================= -->
<div class="modal fade" id="editSectionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil me-2"></i>Edit Section</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="sub_action" value="edit_section">
                <input type="hidden" name="section_id" id="editSectionId">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Target Class <span class="text-danger">*</span></label>
                            <select name="class_id" id="editSectionClass" class="form-select form-select-sm" required>
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Section Name <span class="text-danger">*</span></label>
                            <input type="text" name="section_name" id="editSectionName" class="form-control form-control-sm" required placeholder="e.g. A, B, C">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Room Number</label>
                            <input type="text" name="room_no" id="editSectionRoom" class="form-control form-control-sm" placeholder="e.g. Room 204">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Seating Capacity</label>
                            <input type="number" name="capacity" id="editSectionCapacity" class="form-control form-control-sm" value="35" min="10" max="60">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Class Teacher</label>
                            <select name="class_teacher_id" id="editSectionTeacher" class="form-select form-select-sm">
                                <option value="">-- Select Class Teacher (Optional) --</option>
                                <?php foreach ($teachersList as $tl): ?>
                                    <option value="<?php echo $tl['id']; ?>"><?php echo htmlspecialchars($tl['first_name'] . ' ' . $tl['last_name'] . ' (' . $tl['employee_id'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Update Section</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Administrator Management Scripts -->
<script src="<?php echo BASE_URL; ?>assets/js/admin.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
