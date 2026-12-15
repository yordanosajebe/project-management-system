<?php
session_start();
require_once __DIR__ . '/../config/base.php';
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE . '/pages/dashboard.php'); exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../controllers/activityController.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    verifyCSRFToken();
    
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email']     ?? '');
    $password  = trim($_POST['password']  ?? '');
    $confirm   = trim($_POST['confirm']   ?? '');
    $job_title = trim($_POST['job_title'] ?? '');

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $pdo  = getDB();
        $check = $pdo->prepare("SELECT employee_id FROM employee WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {
            $error = 'This email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare(
                "INSERT INTO employee (full_name, email, job_title, password, role)
                 VALUES (?, ?, ?, ?, 'employee')"
            );
            $stmt->execute([$full_name, $email, $job_title, $hash]);
            $newUserId = (int)$pdo->lastInsertId();
            
            // Log registration activity
            logActivity($newUserId, 'Registered new account', 'system', 0);
            
            $success = 'Account created! You can now login.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — ProManage</title>
    <link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- PUBLIC HEADER -->
<div id="pub-header"></div>

<div class="auth-wrapper">
    <div class="auth-card">

        <div class="auth-logo">
            <a href="/project-management-system/index.html" style="display:block; text-align:center; margin-bottom:4px;">
                <img src="/project-management-system/assets/images.jpg"
                     alt="Project Management Solutions Ltd."
                     style="height:52px; width:auto; display:inline-block;">
            </a>
        </div>

        <h2>Create Account</h2>
        <p class="subtitle">Register as an employee</p>

        <?php if ($error):   ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>

        <form method="POST">
            <?php csrfField(); ?>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" placeholder="Your full name"
                       value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="your@email.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Job Title</label>
                <input type="text" name="job_title" placeholder="e.g. Developer"
                       value="<?= htmlspecialchars($_POST['job_title'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Password</label>
                <div style="position:relative;">
                    <input type="password" name="password" id="pwd1" 
                           placeholder="Min 6 characters" required
                           style="padding-right:44px;">
                    <button type="button" id="eye1"
                            style="position:absolute; right:12px; top:50%; transform:translateY(-50%);
                                   background:none; border:none; cursor:pointer; color:#64748b;
                                   font-size:18px; padding:0; line-height:1;">
                        👁️
                    </button>
                </div>
                <div style="height:4px; border-radius:4px; background:#e2e8f0; margin-top:8px; overflow:hidden;">
                    <div id="bar" style="height:100%; width:0; border-radius:4px; transition:.3s;"></div>
                </div>
                <div id="txt" style="font-size:12px; color:#64748b; margin-top:4px;"></div>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <div style="position:relative;">
                    <input type="password" name="confirm" id="pwd2" 
                           placeholder="Repeat password" required
                           style="padding-right:44px;">
                    <button type="button" id="eye2"
                            style="position:absolute; right:12px; top:50%; transform:translateY(-50%);
                                   background:none; border:none; cursor:pointer; color:#64748b;
                                   font-size:18px; padding:0; line-height:1;">
                        👁️
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Create Account</button>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="<?= BASE ?>/auth/login.php">Login here</a>
        </div>
    </div>
</div>

<script>
    
const _base = '/project-management-system';

fetch(_base + '/components/header.html')
.then(r => r.text())
.then(h => document.getElementById('pub-header').innerHTML = h);

fetch(_base + '/components/footer.html')
.then(r => r.text())
.then(f => document.getElementById('pub-footer').innerHTML = f);


// Show/hide password 1
document.getElementById('eye1').onclick = function() {
    var p = document.getElementById('pwd1');
    if (p.type === 'password') {
        p.type = 'text';
        this.textContent = '🙈';
    } else {
        p.type = 'password';
        this.textContent = '👁️';
    }
};

// Show/hide password 2
document.getElementById('eye2').onclick = function() {
    var p = document.getElementById('pwd2');
    if (p.type === 'password') {
        p.type = 'text';
        this.textContent = '🙈';
    } else {
        p.type = 'password';
        this.textContent = '👁️';
    }
};

// Password strength
document.getElementById('pwd1').oninput = function() {
    var v = this.value;
    var s = 0;
    if (v.length >= 6) s++;
    if (v.length >= 10) s++;
    if (/[A-Z]/.test(v)) s++;
    if (/[0-9]/.test(v)) s++;
    if (/[^A-Za-z0-9]/.test(v)) s++;
    
    var levels = [
        {w:'0%', c:'#e2e8f0', t:''},
        {w:'25%', c:'#ef4444', t:'Weak'},
        {w:'50%', c:'#f59e0b', t:'Fair'},
        {w:'75%', c:'#3b82f6', t:'Good'},
        {w:'90%', c:'#10b981', t:'Strong'},
        {w:'100%', c:'#10b981', t:'Very Strong'}
    ];
    
    var l = levels[Math.min(s, 5)];
    document.getElementById('bar').style.width = l.w;
    document.getElementById('bar').style.background = l.c;
    document.getElementById('txt').textContent = l.t;
    document.getElementById('txt').style.color = l.c;
};
</script>
    <!-- PUBLIC FOOTER -->
<div id="pub-footer"></div>
</body>
</html>
