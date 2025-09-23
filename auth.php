<?php
// Google OAuth credentials (keep client secret server-side only)
define('GOOGLE_CLIENT_ID', '245535987076-9f718ojel6895fekuc8v2k8o70r7r3q7.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', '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');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// auth.php
require 'config.php';

// Handle Google OAuth callback
if (isset($_GET['code']) && !empty($_GET['code'])) {
    $code = $_GET['code'];
    $redirect_uri = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'];
    $token_url = 'https://oauth2.googleapis.com/token';
    $post_fields = [
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => $redirect_uri,
        'grant_type' => 'authorization_code',
    ];
    $ch = curl_init($token_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_fields));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    $token_data = json_decode($response, true);
    if (isset($token_data['id_token'])) {
        // Decode the ID token to get user info
        $id_token = $token_data['id_token'];
        $jwt_parts = explode('.', $id_token);
        $payload = json_decode(base64_decode(strtr($jwt_parts[1], '-_', '+/')), true);
        $google_email = $payload['email'] ?? '';
        $google_name = $payload['name'] ?? '';
        $google_sub = $payload['sub'] ?? '';
    // Check if user exists
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$google_email]);
    $user = $stmt->fetch();
        if ($user) {
            // Log in existing user
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
        } else {
            // Register new user (username from email prefix) - normalize and validate
            $username = explode('@', $google_email)[0];
            $username = strtolower(trim($username));
            // Replace invalid characters with dash
            $username = preg_replace('/[^a-z0-9_\-]/', '-', $username);
            // Enforce length limits
            if (strlen($username) < 2) { $username .= 'user'; }
            if (strlen($username) > 30) { $username = substr($username, 0, 30); }

            // Ensure username doesn't collide; append a number suffix if necessary
            $base = $username;
            $i = 1;
            $dupStmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            while (true) {
                $dupStmt->execute([$username]);
                if ($dupStmt->fetch()) {
                    $username = $base . $i;
                    $i++;
                    if ($i > 50) break; // safety
                } else {
                    break;
                }
            }

            $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash, name) VALUES (?, ?, ?, ?)');
            $stmt->execute([$username, $google_email, '', $google_name]);
            $user_id = $pdo->lastInsertId();
            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $username;
            $_SESSION['email'] = $google_email;
        }
        header('Location: dashboard.php');
        exit;
    } else {
        $errors[] = 'Google authentication failed.';
    }
}

$errors = [];
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verify_csrf_token($csrf_token)) {
        $errors[] = "Invalid CSRF token";
    } else if (isset($_POST['signin'])) {
        // Sign in logic
        $email = sanitize_input($_POST['email']);
        $password = $_POST['password'];
        $remember_me = isset($_POST['remember_me']);
        
        if (empty($email) || empty($password)) {
            $errors[] = "Please fill in all fields";
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                
                if ($remember_me) {
                    // Set a long-lasting cookie (30 days)
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), "/");
                    
                    // Store token in database (you'd need to add a remember_token field to users table)
                }
                
                redirect('dashboard.php');
            } else {
                $errors[] = "Invalid email or password";
            }
        }
    } else if (isset($_POST['signup'])) {
        // Sign up logic
        $raw_username = $_POST['username'] ?? '';
        $email = sanitize_input($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Normalize username: trim, lowercase, and replace invalid chars
        $username = strtolower(trim($raw_username));
        $username = preg_replace('/[^a-z0-9_\-]/', '-', $username);
        if (strlen($username) < 2 || strlen($username) > 30) {
            $errors[] = "Username must be between 2 and 30 characters and may contain letters, numbers, dashes and underscores.";
        }

        if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
            $errors[] = "Please fill in all fields";
        } else if ($password !== $confirm_password) {
            $errors[] = "Passwords do not match";
        } else if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long";
        }

        if (empty($errors)) {
            // Check if username or email already exists (use normalized username)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);

            if ($stmt->rowCount() > 0) {
                $errors[] = "Username or email already exists";
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
                if ($stmt->execute([$username, $email, $password_hash])) {
                    $success = "Account created successfully! You can now sign in.";
                } else {
                    $errors[] = "Error creating account. Please try again.";
                }
            }
        }
    } else if (isset($_POST['forgot_password'])) {
        // Forgot password logic
        $email = sanitize_input($_POST['email']);
        
        if (empty($email)) {
            $errors[] = "Please enter your email address";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour expiration
                
                // Store token in database
                $stmt = $pdo->prepare("INSERT INTO password_reset_tokens (email, token, expires_at) VALUES (?, ?, ?)");
                $stmt->execute([$email, $token, $expires]);
                
                // In a real application, you would send an email here
                $success = "Password reset instructions have been sent to your email.";
            } else {
                $errors[] = "No account found with that email address";
            }
        }
    }
}

// Handle password reset
if (isset($_GET['token'])) {
    $token = sanitize_input($_GET['token']);
    
    $stmt = $pdo->prepare("SELECT * FROM password_reset_tokens WHERE token = ? AND expires_at > NOW()");
    $stmt->execute([$token]);
    $reset_token = $stmt->fetch();
    
    if (!$reset_token) {
        $errors[] = "Invalid or expired reset token";
    } else if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($password) || empty($confirm_password)) {
            $errors[] = "Please fill in all fields";
        } else if ($password !== $confirm_password) {
            $errors[] = "Passwords do not match";
        } else if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Update user password
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
            $stmt->execute([$password_hash, $reset_token['email']]);
            
            // Delete used token
            $stmt = $pdo->prepare("DELETE FROM password_reset_tokens WHERE token = ?");
            $stmt->execute([$token]);
            
            $success = "Password reset successfully! You can now sign in.";
        }
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in to CodeNest</title>
    <!-- Octicons removed, using custom logo -->
    <style>
        /* Reuse the styles from index.php */
        :root {
            --bg-color: #F6F8FA;
            --primary-blue: #0969DA;
            --success-green: #2EA44F;
            --highlight-purple: #8250DF;
            --text-primary: #24292F;
            --text-secondary: #57606A;
            --border-color: #D0D7DE;
            --header-bg: #24292f;
            --white: #ffffff;
            --black: #1F2328;
            --gray-light: #f6f8fa;
            --gray: #d0d7de;
            --box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12), 0 1px 2px rgba(0, 0, 0, 0.24);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-primary);
            line-height: 1.5;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .header {
            background-color: var(--header-bg);
            padding: 16px 0;
            color: white;
        }

        .header-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 16px;
        }

        .logo {
            display: flex;
            align-items: center;
            font-size: 24px;
            font-weight: 600;
            color: white;
        }

        .logo svg {
            margin-right: 8px;
        }

        .auth-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 16px;
        }

        .auth-form {
            background: white;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            padding: 24px;
            width: 340px;
            box-shadow: var(--box-shadow);
        }

        .auth-header {
            text-align: center;
            margin-bottom: 24px;
        }

        .auth-title {
            font-size: 24px;
            font-weight: 300;
            margin-bottom: 8px;
            color: var(--black);
        }

        .auth-subtitle {
            font-size: 14px;
            color: var(--text-secondary);
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 400;
            margin-bottom: 8px;
            color: var(--text-primary);
        }

        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 16px;
            line-height: 20px;
            color: var(--text-primary);
            background-color: var(--white);
        }

        .form-control:focus {
            border-color: var(--primary-blue);
            outline: none;
            box-shadow: 0 0 0 3px rgba(9, 105, 218, 0.3);
        }

        .password-toggle {
            position: relative;
        }

        .password-toggle input {
            padding-right: 50px;
        }

        .toggle-btn {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-secondary);
            font-size: 12px;
            font-weight: 500;
        }

        .form-check {
            display: flex;
            align-items: center;
            margin-bottom: 16px;
        }

        .form-check input {
            margin-right: 8px;
        }

        .form-check label {
            font-size: 14px;
            color: var(--text-secondary);
        }

        .btn {
            padding: 10px 16px;
            border-radius: 6px;
            font-weight: 500;
            font-size: 16px;
            border: 1px solid transparent;
            transition: all 0.2s;
            cursor: pointer;
            display: block;
            width: 100%;
        }

        .btn-primary {
            background-color: var(--success-green);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
        }

        .btn-primary:hover {
            background-color: #2c974b;
        }

        .google-btn {
            background: white;
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 16px;
        }

        .google-btn:hover {
            background-color: #f6f8fa;
        }

        .auth-footer {
            margin-top: 16px;
            padding: 16px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            text-align: center;
            font-size: 14px;
            background-color: var(--white);
        }

        .auth-switch {
            text-align: center;
            margin-top: 16px;
            font-size: 14px;
        }

        .error-alert {
            background-color: #ffebe9;
            border: 1px solid #ffcecb;
            border-radius: 6px;
            padding: 12px;
            margin-bottom: 16px;
            color: #cf222e;
            font-size: 14px;
        }

        .success-alert {
            background-color: #dafbe1;
            border: 1px solid #ace1ba;
            border-radius: 6px;
            padding: 12px;
            margin-bottom: 16px;
            color: #1a7f37;
            font-size: 14px;
        }

        .forgot-password {
            font-size: 12px;
            text-align: right;
            margin-top: -8px;
            margin-bottom: 16px;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-container">
            <a href="/index.php" class="logo" title="CodeNest">
                <img class="site-logo" src="/assets/logo.svg" alt="CodeNest" width="40" height="40" style="margin-right:8px;vertical-align:middle;">
                <span>CodeNest</span>
            </a>
        </div>
    </header>

    <main class="auth-container">
        <?php if (isset($_GET['token'])): ?>
            <!-- Password reset form -->
            <div class="auth-form">
                <div class="auth-header">
                    <h1 class="auth-title">Reset your password</h1>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="error-alert">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="success-alert">
                        <p><?php echo $success; ?></p>
                    </div>
                <?php endif; ?>

                <?php if (empty($success) && empty($errors)): ?>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div class="form-group">
                            <label for="password">New password</label>
                            <div class="password-toggle">
                                <input type="password" class="form-control" id="password" name="password" required>
                                <button type="button" class="toggle-btn">Show</button>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm new password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <button type="submit" name="reset_password" class="btn btn-primary">Reset password</button>
                    </form>
                <?php endif; ?>
                
                <div class="auth-switch">
                    <a href="auth.php">Sign in</a>
                </div>
            </div>
        <?php else: ?>
            <!-- Sign in / Sign up form -->
            <div class="auth-form" id="signin-form" style="<?php echo (isset($_GET['action']) && $_GET['action'] === 'signup') ? 'display: none;' : ''; ?>">
                <div class="auth-header">
                    <h1 class="auth-title">Sign in to CodeNest</h1>
                    <p class="auth-subtitle">Use your CodeNest account</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="error-alert">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="success-alert">
                        <p><?php echo $success; ?></p>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-group">
                        <label for="email">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-toggle">
                            <input type="password" class="form-control" id="password" name="password" required>
                            <button type="button" class="toggle-btn">Show</button>
                        </div>
                    </div>
                    
                    <div class="forgot-password">
                        <a href="#" id="forgot-password-link">Forgot password?</a>
                    </div>
                    
                    <div class="form-check">
                        <input type="checkbox" id="remember_me" name="remember_me">
                        <label for="remember_me">Remember me</label>
                    </div>
                    
                    <button type="submit" name="signin" class="btn btn-primary">Sign in</button>
                    
                    <button type="button" class="btn google-btn">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M15.68 8.18182C15.68 7.61455 15.6291 7.06909 15.5345 6.54545H8V9.64364H12.3055C12.1164 10.64 11.5491 11.4545 10.6982 12.0236V14.0236H13.2945C14.8073 12.6664 15.68 10.6182 15.68 8.18182Z" fill="#4285F4"/>
                            <path d="M8 16C10.16 16 11.9709 15.2836 13.2945 14.0236L10.6982 12.0236C9.99273 12.5382 9.07636 12.8345 8 12.8345C5.91636 12.8345 4.15273 11.4264 3.52364 9.53H0.850909V11.5927C2.16727 14.2073 4.87273 16 8 16Z" fill="#34A853"/>
                            <path d="M3.52364 9.53C3.36364 9.07 3.27273 8.57636 3.27273 8.06818C3.27273 7.56 3.36364 7.06636 3.52364 6.60636V4.54364H0.850909C0.309091 5.63455 0 6.88182 0 8.06818C0 9.25455 0.309091 10.5018 0.850909 11.5927L3.52364 9.53Z" fill="#FBBC05"/>
                            <path d="M8 3.18545C9.17818 3.18545 10.2255 3.59273 11.0618 4.37818L13.3527 2.08727C11.9636 0.792727 10.16 0 8 0C4.87273 0 2.16727 1.79273 0.850909 4.40727L3.52364 6.47C4.15273 4.57364 5.91636 3.18545 8 3.18545Z" fill="#EA4335"/>
                        </svg>
                        Sign in with Google
                    </button>
                </form>
                
                <div class="auth-footer">
                    New to CodeNest? <a href="#" id="signup-link">Create an account</a>.
                </div>
            </div>

            <div class="auth-form" id="signup-form" style="<?php echo (isset($_GET['action']) && $_GET['action'] === 'signup') ? '' : 'display: none;'; ?>">
                <div class="auth-header">
                    <h1 class="auth-title">Create your account</h1>
                    <p class="auth-subtitle">Join the CodeNest community</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="error-alert">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="success-alert">
                        <p><?php echo $success; ?></p>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-group">
                        <label for="signup-username">Username</label>
                        <input type="text" class="form-control" id="signup-username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="signup-email">Email address</label>
                        <input type="email" class="form-control" id="signup-email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="signup-password">Password</label>
                        <div class="password-toggle">
                            <input type="password" class="form-control" id="signup-password" name="password" required>
                            <button type="button" class="toggle-btn">Show</button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <button type="submit" name="signup" class="btn btn-primary">Create account</button>
                    
                    <button type="button" class="btn google-btn">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M15.68 8.18182C15.68 7.61455 15.6291 7.06909 15.5345 6.54545H8V9.64364H12.3055C12.1164 10.64 11.5491 11.4545 10.6982 12.0236V14.0236H13.2945C14.8073 12.6664 15.68 10.6182 15.68 8.18182Z" fill="#4285F4"/>
                            <path d="M8 16C10.16 16 11.9709 15.2836 13.2945 14.0236L10.6982 12.0236C9.99273 12.5382 9.07636 12.8345 8 12.8345C5.91636 12.8345 4.15273 11.4264 3.52364 9.53H0.850909V11.5927C2.16727 14.2073 4.87273 16 8 16Z" fill="#34A853"/>
                            <path d="M3.52364 9.53C3.36364 9.07 3.27273 8.57636 3.27273 8.06818C3.27273 7.56 3.36364 7.06636 3.52364 6.60636V4.54364H0.850909C0.309091 5.63455 0 6.88182 0 8.06818C0 9.25455 0.309091 10.5018 0.850909 11.5927L3.52364 9.53Z" fill="#FBBC05"/>
                            <path d="M8 3.18545C9.17818 3.18545 10.2255 3.59273 11.0618 4.37818L13.3527 2.08727C11.9636 0.792727 10.16 0 8 0C4.87273 0 2.16727 1.79273 0.850909 4.40727L3.52364 6.47C4.15273 4.57364 5.91636 3.18545 8 3.18545Z" fill="#EA4335"/>
                        </svg>
                        Sign up with Google
                    </button>
                </form>
                
                <div class="auth-footer">
                    By creating an account, you agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.
                </div>
                
                <div class="auth-switch">
                    Already have an account? <a href="#" id="signin-link">Sign in</a>.
                </div>
            </div>

            <div class="auth-form" id="forgot-password-form" style="display: none;">
                <div class="auth-header">
                    <h1 class="auth-title">Reset your password</h1>
                    <p class="auth-subtitle">Enter your email address and we'll send you a reset link</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="error-alert">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="success-alert">
                        <p><?php echo $success; ?></p>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-group">
                        <label for="forgot-email">Email address</label>
                        <input type="email" class="form-control" id="forgot-email" name="email" required>
                    </div>
                    
                    <button type="submit" name="forgot_password" class="btn btn-primary">Send reset instructions</button>
                </form>
                
                <div class="auth-switch">
                    <a href="#" id="back-to-signin">Back to sign in</a>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script>
        // Password toggle functionality
        document.querySelectorAll('.toggle-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const passwordInput = this.parentElement.querySelector('input');
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    this.textContent = 'Hide';
                } else {
                    passwordInput.type = 'password';
                    this.textContent = 'Show';
                }
            });
        });

        // Form switching
        document.getElementById('signup-link')?.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('signin-form').style.display = 'none';
            document.getElementById('signup-form').style.display = 'block';
            document.getElementById('forgot-password-form').style.display = 'none';
        });

        document.getElementById('signin-link')?.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('signin-form').style.display = 'block';
            document.getElementById('signup-form').style.display = 'none';
            document.getElementById('forgot-password-form').style.display = 'none';
        });

        document.getElementById('forgot-password-link')?.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('signin-form').style.display = 'none';
            document.getElementById('signup-form').style.display = 'none';
            document.getElementById('forgot-password-form').style.display = 'block';
        });

        document.getElementById('back-to-signin')?.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('signin-form').style.display = 'block';
            document.getElementById('signup-form').style.display = 'none';
            document.getElementById('forgot-password-form').style.display = 'none';
        });

        // Google Sign-In simulation
        document.querySelectorAll('.google-btn').forEach(btn => {
                        btn.addEventListener('click', function() {
                                // Redirect to Google OAuth 2.0 endpoint
                                const clientId = '245535987076-9f718ojel6895fekuc8v2k8o70r7r3q7.apps.googleusercontent.com';
                                const redirectUri = window.location.origin + '/auth.php'; // or your callback endpoint
                                const scope = 'openid email profile';
                                const state = Math.random().toString(36).substring(2);
                                const oauthUrl =
                                    'https://accounts.google.com/o/oauth2/v2/auth?response_type=code'
                                    + '&client_id=' + encodeURIComponent(clientId)
                                    + '&redirect_uri=' + encodeURIComponent(redirectUri)
                                    + '&scope=' + encodeURIComponent(scope)
                                    + '&state=' + encodeURIComponent(state);
                                window.location.href = oauthUrl;
                        });
        });
    </script>
</body>
</html>