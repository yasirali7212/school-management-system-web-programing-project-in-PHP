<?php
/**
 * Login Page
 * Roots School System
 * Clean, beginner-friendly PHP and HTML
 */

// Step 1: Load Configuration and Authentication Functions
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

// Step 2: If user is already logged in, redirect them directly to their portal dashboard
if (isLoggedIn()) {
    $role = $_SESSION['user_role'] ?? 'student';
    redirect(BASE_URL . $role . '/index.php');
}

$errorMessage = '';
$selectedRole = 'admin';

// Step 3: Handle Login Form Submission (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity     = trim($_POST['identity'] ?? '');
    $password     = trim($_POST['password'] ?? '');
    $selectedRole = trim($_POST['role'] ?? 'admin');

    // Validation: Check if fields are empty
    if (empty($identity) || empty($password)) {
        $errorMessage = "Please enter both username/email and password.";
    } else {
        $pdo = getDB();
        if (!$pdo) {
            $errorMessage = "Database connection offline. Ensure MySQL is running in XAMPP.";
        } else {
            try {
                // Find user by username OR email matching the selected role
                $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND role = ? LIMIT 1");
                $stmt->execute([$identity, $identity, $selectedRole]);
                $user = $stmt->fetch();

                // Verify password hash
                if ($user && password_verify($password, $user['password'])) {
                    // Check if account is active
                    if ($user['status'] !== 'active') {
                        $errorMessage = "Your account is deactivated. Please contact school administration.";
                    } else {
                        // Set session data
                        $_SESSION['user_id']   = $user['id'];
                        $_SESSION['username']  = $user['username'];
                        $_SESSION['email']     = $user['email'];
                        $_SESSION['user_role'] = $user['role'];

                        // Retrieve student/teacher/parent full name
                        $fullName = $user['username'];
                        if ($user['role'] === 'student') {
                            $st = $pdo->prepare("SELECT CONCAT(first_name, ' ', last_name) AS name FROM students WHERE user_id = ?");
                            $st->execute([$user['id']]);
                            $row = $st->fetch();
                            if ($row && !empty($row['name'])) $fullName = $row['name'];
                        } elseif ($user['role'] === 'teacher') {
                            $st = $pdo->prepare("SELECT CONCAT(first_name, ' ', last_name) AS name FROM teachers WHERE user_id = ?");
                            $st->execute([$user['id']]);
                            $row = $st->fetch();
                            if ($row && !empty($row['name'])) $fullName = $row['name'];
                        } elseif ($user['role'] === 'parent') {
                            $st = $pdo->prepare("SELECT father_name AS name FROM parents WHERE user_id = ?");
                            $st->execute([$user['id']]);
                            $row = $st->fetch();
                            if ($row && !empty($row['name'])) $fullName = $row['name'];
                        }
                        $_SESSION['full_name'] = $fullName;

                        setFlash('success', "Welcome back, {$fullName}!");
                        redirect(BASE_URL . $user['role'] . '/index.php');
                    }
                } else {
                    $errorMessage = "Invalid credentials for the " . ucfirst($selectedRole) . " portal.";
                }
            } catch (PDOException $e) {
                $errorMessage = "Authentication error: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In &bull; <?php echo APP_NAME; ?></title>

    <!-- Google Fonts & Bootstrap Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- External Authentication CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/auth.css">
</head>
<body class="auth-body">

    <!-- Top Navigation Bar -->
    <header class="py-3 px-4 border-bottom border-light border-opacity-10 d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2 text-white">
            <img src="<?php echo BASE_URL; ?>assets/images/logo.svg" alt="Roots Crest" width="28" height="28" style="border-radius: 50%;">
            <span class="fw-semibold small tracking-wide"><?php echo APP_NAME; ?></span>
        </div>
        <div class="text-white text-opacity-75 small">
            Session <?php echo APP_YEAR; ?>
        </div>
    </header>

    <!-- Main Login Card Container -->
    <main class="container my-auto py-4">
        <div class="auth-card">

            <!-- School Crest and Title -->
            <div class="text-center mb-4">
                <img src="<?php echo BASE_URL; ?>assets/images/logo.svg" alt="Roots Crest" width="56" height="56" class="mb-2" style="border-radius: 50%;">
                <h4 class="fw-bold mb-1" style="color: #0f172a;"><?php echo APP_NAME; ?></h4>
                <p class="text-muted small mb-0">Sign in to access your portal account</p>
            </div>

            <!-- Error Alert -->
            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-danger py-2 px-3 small border-0 mb-3" role="alert">
                    <i class="bi bi-exclamation-circle me-1.5"></i> <?php echo htmlspecialchars($errorMessage); ?>
                </div>
            <?php endif; ?>

            <?php echo displayFlash(); ?>

            <!-- Role Selector Buttons -->
            <div class="mb-3">
                <div class="role-segmented" id="roleSelectorGroup">
                    <button type="button" class="role-btn <?php echo ($selectedRole === 'admin') ? 'active' : ''; ?>" data-role="admin">Admin</button>
                    <button type="button" class="role-btn <?php echo ($selectedRole === 'teacher') ? 'active' : ''; ?>" data-role="teacher">Teacher</button>
                    <button type="button" class="role-btn <?php echo ($selectedRole === 'student') ? 'active' : ''; ?>" data-role="student">Student</button>
                    <button type="button" class="role-btn <?php echo ($selectedRole === 'parent') ? 'active' : ''; ?>" data-role="parent">Parent</button>
                </div>
            </div>

            <!-- Login Form -->
            <form method="POST" action="">
                <input type="hidden" name="role" id="roleInput" value="<?php echo htmlspecialchars($selectedRole); ?>">

                <!-- Username or Email Field -->
                <div class="mb-3">
                    <label class="form-label small fw-medium" for="identity">Username or Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="identity" name="identity" placeholder="admin or admin@roots.edu" required autofocus value="<?php echo htmlspecialchars($_POST['identity'] ?? ''); ?>">
                    </div>
                </div>

                <!-- Password Field with Show/Hide Toggle -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-medium mb-0" for="password">Password</label>
                        <a href="#" class="small text-decoration-none text-muted" onclick="alert('Please contact your school administrator to reset your password.'); return false;">Forgot?</a>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                            <i class="bi bi-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn btn-submit mt-2">Sign in</button>
            </form>

            <!-- Demo Credentials Helper Section -->
            <div class="mt-4 pt-3 border-top">
                <div class="small text-muted mb-2 fw-medium" style="font-size: 0.75rem;">Portal Quick-Sign-In (Seeded Accounts):</div>
                <div class="row g-2">
                    <div class="col-3">
                        <button type="button" class="demo-keycap w-100 demo-cred-btn" data-role="admin" data-user="admin" data-pass="admin123">Admin</button>
                    </div>
                    <div class="col-3">
                        <button type="button" class="demo-keycap w-100 demo-cred-btn" data-role="teacher" data-user="EMP-2026-001" data-pass="teacher123">Teacher</button>
                    </div>
                    <div class="col-3">
                        <button type="button" class="demo-keycap w-100 demo-cred-btn" data-role="student" data-user="ADM-2026-001" data-pass="student123">Student</button>
                    </div>
                    <div class="col-3">
                        <button type="button" class="demo-keycap w-100 demo-cred-btn" data-role="parent" data-user="PAR-2026-001" data-pass="parent123">Parent</button>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- Footer -->
    <footer class="py-3 text-center text-white text-opacity-50 small">
        &copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?> &bull; Institutional Academic Portal
    </footer>

    <!-- Bootstrap 5.3 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- External Login Interactions JavaScript -->
    <script src="<?php echo BASE_URL; ?>assets/js/login.js"></script>
</body>
</html>
