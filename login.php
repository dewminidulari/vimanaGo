<?php
require_once 'connection.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
    $parts = explode(':', $_COOKIE['remember_me'], 2);
    if (count($parts) === 2) {
        $cookie_user_id = $parts[0];
        $cookie_token = $parts[1];
        try {
            $result = mysqli_query($con, "SELECT * FROM users WHERE user_id = '" . mysqli_real_escape_string($con, $cookie_user_id) . "'");
            if ($result && $user = mysqli_fetch_assoc($result)) {
                if ($user['remember_token'] !== null && hash_equals($user['remember_token'], hash('sha256', $cookie_token))) {
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['user_role_user_role_id'] = $user['user_role_user_role_id'];
                }
            }
        } catch (Exception $e) {
           
        }
    }
}


if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role_user_role_id'] == 2) {
        header("Location: dashboard.php");
    } else {
        header("Location: my-bookings.php");
    }
    exit;
}

// Handle POST login submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role_id = filter_var($_POST['user_role_user_role_id'] ?? '', FILTER_VALIDATE_INT);
    $remember_me = isset($_POST['remember_me']);

    $errors = [];

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'A valid email is required.';
    }
    if (empty($password)) {
        $errors['password'] = 'Password is required.';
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
        // Retrieve user by email and role ID
        $result = mysqli_query($con, "SELECT * FROM users WHERE email = '" . mysqli_real_escape_string($con, $email) . "' AND user_role_user_role_id = '" . mysqli_real_escape_string($con, $role_id) . "'");
        $user = $result ? mysqli_fetch_assoc($result) : null;

        if ($user && password_verify($password, $user['password'])) {
            // Credentials are valid, start session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_role_user_role_id'] = $user['user_role_user_role_id'];

            // Handle Remember Me cookie logic
            if ($remember_me) {
                $raw_token = bin2hex(random_bytes(32));
                $hashed_token = hash('sha256', $raw_token);

                // Update remember_token in DB
                mysqli_query($con, "UPDATE users SET remember_token = '" . mysqli_real_escape_string($con, $hashed_token) . "' WHERE user_id = '" . mysqli_real_escape_string($con, $user['user_id']) . "'");

                // Set secure httponly cookie for 30 days
                setcookie('remember_me', $user['user_id'] . ':' . $raw_token, time() + 86400 * 30, "/", "", false, true);
            }

            // Redirect URL based on role
            $redirect_url = $role_id === 2 ? 'dashboard.php' : 'my-bookings.php';

            echo json_encode([
                'status' => 'success',
                'redirect' => $redirect_url
            ]);
            exit;
        } else {
            // General login failure
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid email, password, or role choice.'
            ]);
            exit;
        }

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
<title>Sign in — VimanaGo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/styles.css" />
</head>
<body>

<header class="nav">
  <div class="nav-inner">
    <a href="index.php" class="brand"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 1 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1L15 22v-1.5L13 19v-5.5l8 2.5z"/></svg></span>VimanaGo</a>
    <div class="nav-cta"><span style="font-size:.9rem;color:var(--muted);">New here?</span><a href="register.php" class="btn btn-outline">Create account</a></div>
  </div>
</header>

<div class="auth-wrap">
  <div class="auth-art">
    <div class="brand"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 1 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1L15 22v-1.5L13 19v-5.5l8 2.5z"/></svg></span>VimanaGo</div>
    <div>
      <h2>Your sky, one tap away.</h2>
      <p>Sign in to manage bookings, track your trips, and pick up where you left off.</p>
    </div>
    <small style="opacity:.6;">© 2026 VimanaGo</small>
  </div>

  <div class="auth-form-wrap">
    <h1>Welcome back</h1>
    <p class="sub">Sign in to your VimanaGo account.</p>

    <div class="role-toggle">
      <button class="active" type="button">Traveler</button>
      <button type="button">Agent / Airline</button>
    </div>

    <form id="loginForm">
      <div class="field">
        <label>Email</label>
        <input type="email" name="email" placeholder="you@example.com" required />
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••" required />
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;font-size:.88rem;">
        <label class="check"><input type="checkbox" name="remember_me" /> Remember me</label>
        
      </div>
      <button class="btn btn-primary btn-block btn-lg" type="submit">Sign in</button>
    </form>

    <div class="divider">or</div>

    <p style="text-align:center;color:var(--muted);font-size:.92rem;">Don't have an account? <a href="register.php" style="color:var(--teal-700);font-weight:600;">Create one</a></p>
  </div>
</div>

<script src="js/script.js"></script>
</body>
</html>
