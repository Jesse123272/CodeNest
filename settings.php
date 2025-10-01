<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) { header('Location: /auth.php'); exit; }
// Request a white header variant for a clean, professional look on settings
$header_variant = 'white';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - CodeNest</title>
    <link rel="icon" href="/assets/logo.svg">
    <style>
        body { background: #f6f8fa; color: #24292f; font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif; }
        .container { max-width: 600px; margin: 60px auto; background: #fff; border-radius: 8px; box-shadow: 0 2px 16px rgba(0,0,0,0.07); padding: 40px 32px; }
        .logo { display: flex; align-items: center; font-size: 28px; font-weight: 700; color: #0969da; margin-bottom: 24px; }
        .logo img { margin-right: 10px; }
        h1 { font-size: 2rem; margin-bottom: 16px; }
        p { color: #57606a; }
    </style>
</head>
<body>
    <div class="container">
    <div class="logo"><img class="site-logo" src="/assets/logo.svg" alt="CodeNest logo" width="40" height="40" style="margin-right:8px;"><span>CodeNest</span></div>
        <h1>Settings</h1>
        <form style="margin-bottom:32px;">
            <h2 style="font-size:1.2rem;margin-bottom:12px;">Profile Information</h2>
            <div style="margin-bottom:12px;">
                <label for="username" style="display:block;font-weight:500;">Username</label>
                <input type="text" id="username" value="<?php echo htmlspecialchars($_SESSION['username'] ?? 'user'); ?>" style="width:100%;padding:8px;margin-top:4px;border:1px solid #d0d7de;border-radius:4px;">
            </div>
            <div style="margin-bottom:12px;">
                <label for="email" style="display:block;font-weight:500;">Email</label>
                <input type="email" id="email" value="<?php echo htmlspecialchars($_SESSION['email'] ?? 'user@example.com'); ?>" style="width:100%;padding:8px;margin-top:4px;border:1px solid #d0d7de;border-radius:4px;">
            </div>
            <button type="button" class="btn btn-primary" style="background:#0969da;color:#fff;padding:8px 20px;border:none;border-radius:4px;">Save Profile</button>
        </form>
        <form style="margin-bottom:32px;">
            <h2 style="font-size:1.2rem;margin-bottom:12px;">Change Password</h2>
            <div style="margin-bottom:12px;">
                <label for="current-password" style="display:block;font-weight:500;">Current Password</label>
                <input type="password" id="current-password" style="width:100%;padding:8px;margin-top:4px;border:1px solid #d0d7de;border-radius:4px;">
            </div>
            <div style="margin-bottom:12px;">
                <label for="new-password" style="display:block;font-weight:500;">New Password</label>
                <input type="password" id="new-password" style="width:100%;padding:8px;margin-top:4px;border:1px solid #d0d7de;border-radius:4px;">
            </div>
            <div style="margin-bottom:12px;">
                <label for="confirm-password" style="display:block;font-weight:500;">Confirm New Password</label>
                <input type="password" id="confirm-password" style="width:100%;padding:8px;margin-top:4px;border:1px solid #d0d7de;border-radius:4px;">
            </div>
            <button type="button" class="btn btn-primary" style="background:#2ea44f;color:#fff;padding:8px 20px;border:none;border-radius:4px;">Change Password</button>
        </form>
        <form>
            <h2 style="font-size:1.2rem;margin-bottom:12px;">Notification Preferences</h2>
            <div style="margin-bottom:12px;">
                <input type="checkbox" id="notif-email" checked>
                <label for="notif-email" style="margin-left:8px;">Email me about activity on my repositories</label>
            </div>
            <div style="margin-bottom:12px;">
                <input type="checkbox" id="notif-news">
                <label for="notif-news" style="margin-left:8px;">Send me product news and updates</label>
            </div>
            <button type="button" class="btn btn-primary" style="background:#8250df;color:#fff;padding:8px 20px;border:none;border-radius:4px;">Save Preferences</button>
        </form>
        <a href="dashboard.php" style="color:#0969da;text-decoration:underline;display:block;margin-top:32px;">&larr; Back to Dashboard</a>
    </div>
</body>
</html>