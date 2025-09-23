<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) { header('Location: /auth.php'); exit; }
include 'templates/header.php';
?>
<main class="container" style="max-width:900px;margin:40px auto;padding:20px;">
    <div style="background:#fff;border-radius:8px;box-shadow:0 2px 16px rgba(0,0,0,0.07);padding:32px;">
        <h1 style="font-size:2rem;margin-bottom:16px;color:#24292f;">Settings</h1>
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
</main>
<?php include 'templates/footer.php'; ?>