<?php
require 'connection.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect user if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role_user_role_id'] == 2) {
        header("Location: dashboard.php");
    } else {
        header("Location: my-bookings.php");
    }
    exit;
}

// Handle POST registration submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $role_id = filter_var($_POST['user_role_user_role_id'] ?? '', FILTER_VALIDATE_INT);

    $errors = [];

    // Validation checks
    if (empty($first_name)) {
        $errors['first_name'] = 'First name is required.';
    }
    if (empty($last_name)) {
        $errors['last_name'] = 'Last name is required.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'A valid email is required.';
    }
    $phone_clean = preg_replace('/[^0-9+]/', '', $phone);
    if (empty($phone_clean)) {
        $errors['phone'] = 'Phone number is required.';
    } elseif (!preg_match('/^(?:\+94|0)?[1-9][0-9]{8}$/', $phone_clean)) {
        $errors['phone'] = 'Enter a valid Sri Lankan phone number (e.g. 0771234567).';
    }
    if (empty($password) || strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }
    if ($role_id !== 1 && $role_id !== 2) {
        $errors['role'] = 'Invalid user role selected.';
    }

    if (!empty($errors)) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Please correct the highlighted errors.',
            'errors' => $errors
        ]);
        exit;
    }

    try {
        $email_esc = mysqli_real_escape_string($con, $email);
        // Check email already exists
        $checkRes = mysqli_query($con, "SELECT COUNT(*) FROM users WHERE email = '" . $email_esc . "'");
        $checkRow = $checkRes ? mysqli_fetch_row($checkRes) : null;
        $emailCount = $checkRow ? $checkRow[0] : 0;
        if ($emailCount > 0) {
            echo json_encode([
                'status' => 'error',
                'message' => 'This email address is already registered.',
                'errors' => ['email' => 'Email is already in use.']
            ]);
            exit;
        }

        // Combine names
        $full_name = $first_name . ' ' . $last_name;
        $full_name_esc = mysqli_real_escape_string($con, $full_name);
        $phone_esc = mysqli_real_escape_string($con, $phone);

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $hashed_password_esc = mysqli_real_escape_string($con, $hashed_password);

        // Insert user record
        mysqli_query($con, "INSERT INTO users (full_name, email, phone, password, created_at, user_role_user_role_id) VALUES ('" . $full_name_esc . "', '" . $email_esc . "', '" . $phone_esc . "', '" . $hashed_password_esc . "', NOW(), '" . mysqli_real_escape_string($con, $role_id) . "')");

        echo json_encode([
            'status' => 'success',
            'message' => 'Account created successfully! Redirecting to sign in...'
        ]);
        exit;

    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Database error occurred: ' . $e->getMessage()
        ]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Create account — VimanaGo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/styles.css" />
</head>
<body>
  
<header class="nav">
  <div class="nav-inner">
    <a href="index.php" class="brand"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 1 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1L15 22v-1.5L13 19v-5.5l8 2.5z"/></svg></span>VimanaGo</a>
    <div class="nav-cta"><span style="font-size:.9rem;color:var(--muted);">Already a member?</span><a href="login.php" class="btn btn-outline">Sign in</a></div>
  </div>
</header>

<div class="auth-wrap">
  <div class="auth-art">
    <div class="brand"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 1 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1L15 22v-1.5L13 19v-5.5l8 2.5z"/></svg></span>VimanaGo</div>
    <div>
      <h2>Join VimanaGo today.</h2>
      <p>Get fare alerts, save passenger details, and book in seconds — every time.</p>
    </div>
    <small style="opacity:.6;">© 2026 VimanaGo</small>
  </div>

  <div class="auth-form-wrap">
    <h1>Create your account</h1>
    <p class="sub">Takes less than a minute.</p>

    <div class="role-toggle">
      <button class="active" type="button">Traveler</button>
      <button type="button">Agent / Airline</button>
    </div>

    <form id="registerForm">
      <div class="form-grid">
        <div class="field"><label>First name</label><input type="text" name="first_name" required /></div>
        <div class="field"><label>Last name</label><input type="text" name="last_name" required /></div>
      </div>
      <div class="field"><label>Email</label><input type="email" name="email" placeholder="you@example.com" required /></div>
      <div class="field"><label>Phone</label><input type="tel" name="phone" placeholder="+94 77 123 4567" required /></div>
      <div class="field"><label>Password</label><input type="password" name="password" placeholder="At least 8 characters" required /></div>

      <button class="btn btn-primary btn-block btn-lg" type="submit">Create account</button>
    </form>

    <div class="divider">or</div>

    <p style="text-align:center;color:var(--muted);font-size:.92rem;">Already have an account? <a href="login.php" style="color:var(--teal-700);font-weight:600;">Sign in</a></p>
  </div>
</div>

<script src="js/script.js"></script>
</body>
</html>
