<?php
/**
 * Administrator Executive Overview
 * Roots School System
 * Unslop: Refined institutional craft, quiet chrome, deliberate typography & numbers
 */

$pageTitle = "Executive Overview";
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$pdo = getDB();
$school = getSchoolSettings();

// Fetch Core Counts and Operations
$totalStudents = 0;
$totalTeachers = 0;
$totalClasses = 0;
$totalSections = 0;
$totalFeeCollected = 0.00;
$totalFeePending = 0.00;
$todayAttendanceRate = 0;
$todayPresent = 0;
$todayTotal = 0;

$recentStudents = [];
$recentPayments = [];
$recentAnnouncements = [];
$feeChartLabels = [];
$feeChartData = [];
$attendanceChartData = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Leave' => 0];

if ($pdo) {
    // 1. Total Active Students
    $totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status = 'active'")->fetchColumn();

    // 2. Total Active Teachers
    $totalTeachers = (int)$pdo->query("SELECT COUNT(*) FROM teachers t JOIN users u ON t.user_id = u.id WHERE u.status = 'active'")->fetchColumn();

    // 3. Total Classes and Sections
    $totalClasses = (int)$pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn();
    $totalSections = (int)$pdo->query("SELECT COUNT(*) FROM sections")->fetchColumn();

    // 4. Financial Status (PKR)
    $feeSummary = $pdo->query("
        SELECT 
            COALESCE(SUM(paid_amount), 0) AS total_collected,
            COALESCE(SUM(GREATEST(0, amount + fine - discount - paid_amount)), 0) AS total_pending
        FROM fees
    ")->fetch();
    $totalFeeCollected = (float)($feeSummary['total_collected'] ?? 0);
    $totalFeePending   = max(0, (float)($feeSummary['total_pending'] ?? 0));

    // 5. Today's Attendance
    $todayDate = date('Y-m-d');
    $attStmt = $pdo->prepare("
        SELECT status, COUNT(*) as count 
        FROM attendance 
        WHERE attendance_date = ? 
        GROUP BY status
    ");
    $attStmt->execute([$todayDate]);
    while ($row = $attStmt->fetch()) {
        $st = $row['status'];
        if (isset($attendanceChartData[$st])) {
            $attendanceChartData[$st] = (int)$row['count'];
        }
        $todayTotal += (int)$row['count'];
        if ($st === 'Present') {
            $todayPresent = (int)$row['count'];
        }
    }
    if ($todayTotal > 0) {
        $todayAttendanceRate = round(($todayPresent / $todayTotal) * 100, 1);
    }

    // 6. Recent Student Admissions
    $recentStudents = $pdo->query("
        SELECT s.id, s.admission_no, s.first_name, s.last_name, s.admission_date, c.class_name, sec.section_name
        FROM students s
        JOIN classes c ON s.class_id = c.id
        JOIN sections sec ON s.section_id = sec.id
        WHERE s.status = 'active'
        ORDER BY s.id DESC 
        LIMIT 6
    ")->fetchAll();

    // 7. Recent Fee Payments
    $recentPayments = $pdo->query("
        SELECT p.id, p.payment_no, p.amount_paid, p.payment_date, p.payment_method,
               s.first_name, s.last_name, s.admission_no, c.class_name
        FROM payments p
        JOIN fees f ON p.fee_id = f.id
        JOIN students s ON f.student_id = s.id
        JOIN classes c ON s.class_id = c.id
        ORDER BY p.id DESC
        LIMIT 6
    ")->fetchAll();

    // 8. Recent Announcements
    $recentAnnouncements = $pdo->query("
        SELECT * FROM announcements 
        ORDER BY id DESC 
        LIMIT 4
    ")->fetchAll();

    // 9. Monthly Fee Collection Data (Actual DB records, ordered chronologically)
    $feeMonthlyStmt = $pdo->query("
        SELECT month, year, COALESCE(SUM(paid_amount), 0) as total
        FROM fees
        GROUP BY year, month
        ORDER BY year ASC, FIELD(month, 'January','February','March','April','May','June','July','August','September','October','November','December') ASC
        LIMIT 12
    ");
    while ($r = $feeMonthlyStmt->fetch()) {
        $feeChartLabels[] = substr($r['month'], 0, 3) . ' ' . $r['year'];
        $feeChartData[] = (float)$r['total'];
    }
}
?>

<!-- Section Header -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="page-title">Executive Overview</h2>
        <p class="page-subtitle">
            <?php echo htmlspecialchars($school['school_name']); ?> &bull; <?php echo htmlspecialchars($school['campus_name']); ?> &bull; Session <?php echo htmlspecialchars($school['session_year']); ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?php echo BASE_URL; ?>admin/attendance.php" class="btn btn-outline-secondary btn-sm px-3">
            <i class="bi bi-calendar-check me-1"></i> Mark attendance
        </a>
        <a href="<?php echo BASE_URL; ?>admin/students.php?action=new" class="btn btn-primary btn-sm px-3">
            <i class="bi bi-person-plus me-1"></i> Admit student
        </a>
    </div>
</div>

<!-- Primary Metric Grid -->
<div class="row g-3 mb-4">
    <!-- Total Students -->
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-label">Total Students</span>
            <div class="stat-value"><?php echo number_format($totalStudents); ?></div>
            <div class="stat-sub text-success">Active pupils across all grades</div>
        </div>
    </div>

    <!-- Faculty -->
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-label">Teaching Faculty</span>
            <div class="stat-value"><?php echo number_format($totalTeachers); ?></div>
            <div class="stat-sub text-muted">Active subject &amp; class teachers</div>
        </div>
    </div>

    <!-- Classes & Sections -->
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-label">Classes &amp; Sections</span>
            <div class="stat-value"><?php echo $totalClasses; ?> <span class="fs-6 fw-normal text-muted">classes</span></div>
            <div class="stat-sub text-muted"><?php echo $totalSections; ?> active sections (A &amp; B)</div>
        </div>
    </div>

    <!-- Attendance Today -->
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-label">Today's Attendance</span>
            <div class="stat-value"><?php echo ($todayTotal > 0) ? $todayAttendanceRate . '%' : '0%'; ?></div>
            <div class="stat-sub text-muted">
                <?php echo ($todayTotal > 0) ? "{$todayPresent} of {$todayTotal} marked present" : "No attendance marked today"; ?>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Metric Row: Financial Ledger (PKR) -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
        <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="stat-label">Total Fee Collection</span>
                    <div class="fs-4 fw-bold text-success mb-1"><?php echo formatCurrency($totalFeeCollected); ?></div>
                    <div class="stat-sub">Verified tuition deposits in PKR</div>
                </div>
                <div class="text-end">
                    <span class="badge bg-success-subtle text-success">Collected</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6">
        <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="stat-label">Pending Fees</span>
                    <div class="fs-4 fw-bold <?php echo ($totalFeePending > 0) ? 'text-danger' : 'text-success'; ?> mb-1">
                        <?php echo formatCurrency($totalFeePending); ?>
                    </div>
                    <div class="stat-sub">Outstanding unpaid &amp; partial vouchers</div>
                </div>
                <div class="text-end">
                    <span class="badge <?php echo ($totalFeePending > 0) ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success'; ?>">
                        <?php echo ($totalFeePending > 0) ? 'Receivable' : 'Cleared'; ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Visual Analytics -->
<div class="row g-3 mb-4">
    <!-- Monthly Fee Collections -->
    <div class="col-12 col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Monthly Fee Collection (PKR)</span>
                <span class="stat-sub">Session <?php echo htmlspecialchars($school['session_year']); ?></span>
            </div>
            <div class="card-body">
                <?php if (!empty($feeChartLabels)): ?>
                    <canvas id="feeCollectionChart" style="max-height: 260px;"
                        data-labels='<?php echo json_encode($feeChartLabels); ?>'
                        data-values='<?php echo json_encode($feeChartData); ?>'></canvas>
                <?php else: ?>
                    <div class="text-center py-5 text-muted small">
                        No monthly fee vouchers generated yet.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Attendance Breakdown -->
    <div class="col-12 col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Attendance Overview</span>
                <span class="stat-sub"><?php echo date('d M Y'); ?></span>
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
                <?php if ($todayTotal > 0): ?>
                    <div style="width: 210px; height: 210px;">
                        <canvas id="attendanceDoughnutChart"
                            data-present="<?php echo (int)$attendanceChartData['Present']; ?>"
                            data-absent="<?php echo (int)$attendanceChartData['Absent']; ?>"
                            data-late="<?php echo (int)$attendanceChartData['Late']; ?>"
                            data-leave="<?php echo (int)$attendanceChartData['Leave']; ?>"></canvas>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-calendar-x fs-2 opacity-50 mb-2 d-block"></i>
                        <p class="small mb-2">No attendance registered for today yet.</p>
                        <a href="<?php echo BASE_URL; ?>admin/attendance.php" class="btn btn-sm btn-outline-primary">Take attendance</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tables: Recent Admissions & Recent Fee Payments -->
<div class="row g-3 mb-4">
    <!-- Recent Student Admissions -->
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Admissions</span>
                <a href="<?php echo BASE_URL; ?>admin/students.php" class="small text-decoration-none text-muted">View all &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Adm #</th>
                            <th>Class / Sec</th>
                            <th>Date</th>
                            <th class="text-end">Profile</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentStudents)): ?>
                            <?php foreach ($recentStudents as $st): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="user-avatar" style="width: 28px; height: 28px; font-size: 0.75rem;">
                                                <?php echo strtoupper(substr($st['first_name'], 0, 1)); ?>
                                            </div>
                                            <span class="fw-medium text-dark"><?php echo htmlspecialchars($st['first_name'] . ' ' . $st['last_name']); ?></span>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-secondary-subtle"><?php echo htmlspecialchars($st['admission_no']); ?></span></td>
                                    <td><?php echo htmlspecialchars($st['class_name'] . ' - ' . $st['section_name']); ?></td>
                                    <td class="text-muted small"><?php echo formatDate($st['admission_date']); ?></td>
                                    <td class="text-end">
                                        <a href="<?php echo BASE_URL; ?>admin/student_view.php?id=<?php echo $st['id']; ?>" class="btn btn-sm btn-outline-secondary py-0.5 px-2">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">No student admissions recorded yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Fee Payments -->
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Fee Payments</span>
                <a href="<?php echo BASE_URL; ?>admin/fees.php" class="small text-decoration-none text-muted">Manage fees &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Receipt #</th>
                            <th>Student</th>
                            <th>Amount (PKR)</th>
                            <th>Date</th>
                            <th class="text-end">Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentPayments)): ?>
                            <?php foreach ($recentPayments as $rp): ?>
                                <tr>
                                    <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($rp['payment_no']); ?></span></td>
                                    <td>
                                        <div class="fw-medium text-dark"><?php echo htmlspecialchars($rp['first_name'] . ' ' . $rp['last_name']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($rp['class_name']); ?> &bull; <?php echo htmlspecialchars($rp['payment_method']); ?></small>
                                    </td>
                                    <td class="fw-bold text-success"><?php echo formatCurrency($rp['amount_paid']); ?></td>
                                    <td class="text-muted small"><?php echo formatDate($rp['payment_date']); ?></td>
                                    <td class="text-end">
                                        <a href="<?php echo BASE_URL; ?>admin/fee_receipt.php?payment_id=<?php echo $rp['id']; ?>" class="btn btn-sm btn-outline-secondary py-0.5 px-2">
                                            Slip
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">No fee payments recorded yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Active Circulars -->
<div class="row g-3">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Active School Circulars</span>
                <a href="<?php echo BASE_URL; ?>admin/announcements.php" class="small text-decoration-none text-muted">Manage &rarr;</a>
            </div>
            <div class="card-body p-3">
                <?php if (!empty($recentAnnouncements)): ?>
                    <div class="row g-3">
                        <?php foreach ($recentAnnouncements as $ann): ?>
                            <div class="col-12 col-md-6">
                                <div class="p-3 rounded border bg-light h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <span class="fw-semibold text-dark small"><?php echo htmlspecialchars($ann['title']); ?></span>
                                        <span class="badge bg-secondary-subtle text-uppercase" style="font-size: 0.65rem;"><?php echo htmlspecialchars($ann['target_role']); ?></span>
                                    </div>
                                    <p class="text-muted small mb-1" style="font-size: 0.8rem; line-height: 1.4;">
                                        <?php echo htmlspecialchars(substr($ann['content'], 0, 120)) . (strlen($ann['content']) > 120 ? '...' : ''); ?>
                                    </p>
                                    <span class="text-muted" style="font-size: 0.72rem;">
                                        Published: <?php echo formatDate($ann['start_date']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted small">
                        No active circulars at this moment.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js and Dashboard Helpers -->
<script src="<?php echo BASE_URL; ?>assets/js/admin.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
