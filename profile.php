<?php
require 'config.php';

// Get user id from session (only allow editing own profile)
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
  header('Location: /auth.php');
  exit;
}

// Fetch user info early so it's available for both display and form processing
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user) {
  die('User not found.');
}

$msg = '';
// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['profile_update'])) {
  $username = trim($_POST['username'] ?? '');
  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $bio = trim($_POST['bio'] ?? '');
  $location = trim($_POST['location'] ?? '');
  $website = trim($_POST['website'] ?? '');
  $twitter = trim($_POST['twitter'] ?? '');
  
  // Normalize and basic validation
  $username = strtolower($username);
  // Replace invalid characters with dash
  $username = preg_replace('/[^a-z0-9_\-]/', '-', $username);
  if ($username === '' || $email === '') {
    $msg = '<span style="color:#d73a49;">Username and email are required.</span>';
  } else if (strlen($username) < 2 || strlen($username) > 30) {
    $msg = '<span style="color:#d73a49;">Username must be 2-30 characters and may contain letters, numbers, dashes, and underscores.</span>';
  } else {
    $avatar_path = null;
    $remove_avatar = isset($_POST['remove_avatar']) && $_POST['remove_avatar'] == '1';
    
    // Handle avatar removal
    if ($remove_avatar) {
      // Remove avatar file if it exists
      if (!empty($user['avatar']) && file_exists($user['avatar'])) {
        unlink($user['avatar']);
      }
      $avatar_path = ''; // Set to empty string to clear avatar in database
    } 
    // Handle new avatar upload
    else if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
      $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
      if (in_array($ext, ['jpg','jpeg','png','gif'])) {
        // Check file size (max 2MB)
        if ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
          $msg = '<span style="color:#d73a49;">Avatar file size must be less than 2MB.</span>';
        } else {
          $dir = __DIR__ . '/uploads/avatars';
          if (!is_dir($dir)) { mkdir($dir, 0777, true); }
          
          // Remove old avatar if exists
          $old_avatar = $user['avatar'];
          if (!empty($old_avatar) && file_exists($old_avatar)) {
            unlink($old_avatar);
          }
          
          $avatar_path = 'uploads/avatars/user_' . $user_id . '.' . $ext;
          if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $avatar_path)) {
            $msg = '<span style="color:#d73a49;">Failed to upload avatar.</span>';
          }
        }
      } else {
        $msg = '<span style="color:#d73a49;">Only JPG, JPEG, PNG, and GIF files are allowed for avatar.</span>';
      }
    }
    
    if (!$msg) { // Only proceed if no avatar error
      // Ensure username/email are unique (exclude current user)
      $dupStmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ? LIMIT 1");
      $dupStmt->execute([$username, $email, $user_id]);
      if ($dupStmt->fetch()) {
        $msg = '<span style="color:#d73a49;">Username or email already in use by another account.</span>';
      } else {
        $sql = "UPDATE users SET username=?, name=?, email=?, bio=?, location=?, website=?, twitter=?";
        $params = [$username, $name, $email, $bio, $location, $website, $twitter];
      
      // Handle avatar update in database
      if (isset($avatar_path)) {
        $sql .= ", avatar=?";
        $params[] = $avatar_path;
      }
      
      $sql .= " WHERE id=?";
      $params[] = $user_id;
      
        $stmt = $pdo->prepare($sql);
        $ok = $stmt->execute($params);
        if ($ok) {
          $msg = '<span style="color:#2ea44f;">Profile updated successfully.</span>';
          $_SESSION['username'] = $username;
          $_SESSION['email'] = $email;

          // Refresh user data after update
          $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
          $stmt->execute([$user_id]);
          $user = $stmt->fetch();
        } else {
          $msg = '<span style="color:#d73a49;">Failed to update profile.</span>';
        }
      }
    }
  }
}
// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password_change'])) {
  $current = $_POST['current_password'] ?? '';
  $new = $_POST['new_password'] ?? '';
  $confirm = $_POST['confirm_password'] ?? '';
  if ($new === '' || $new !== $confirm) {
    $msg = '<span style="color:#d73a49;">Passwords do not match or are empty.</span>';
  } else {
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id=?");
    $stmt->execute([$user_id]);
    $row = $stmt->fetch();
    if ($row && password_verify($current, $row['password'])) {
      $stmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
      $ok = $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $user_id]);
      $msg = $ok ? '<span style="color:#2ea44f;">Password changed successfully.</span>' : '<span style="color:#d73a49;">Failed to change password.</span>';
    } else {
      $msg = '<span style="color:#d73a49;">Current password is incorrect.</span>';
    }
  }
}

// Fetch user's repositories
$stmt = $pdo->prepare("SELECT * FROM repositories WHERE owner_id = ? ORDER BY updated_at DESC");
$stmt->execute([$user_id]);
$repositories = $stmt->fetchAll();

// Use white header variant for profile page for a more professional, light header
$header_variant = 'white';
include 'templates/header.php';
?>
<main class="profile-container" style="max-width:900px;margin:40px auto 0;padding:0 16px;">
  <section class="profile-header" style="display:flex;gap:40px;margin-bottom:40px;flex-wrap:wrap;align-items:flex-start;">
    <div style="flex:2;min-width:320px;max-width:520px;">
      <div style="display:flex;align-items:center;gap:20px;margin-bottom:32px;">
        <div class="profile-avatar" style="width:96px;height:96px;border-radius:50%;background:#ccc;overflow:hidden;box-shadow:0 2px 8px rgba(9,105,218,0.08);border:2px solid #0969da;min-width:96px;display:flex;align-items:center;justify-content:center;">
          <img id="avatar-preview" src="<?php echo (!empty($user['avatar']) && file_exists($user['avatar'])) ? htmlspecialchars($user['avatar']) : ''; ?>" alt="Avatar" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:<?php echo (!empty($user['avatar']) && file_exists($user['avatar'])) ? 'block' : 'none'; ?>;">
          <?php if (empty($user['avatar']) || !file_exists($user['avatar'])): ?>
            <img id="avatar-placeholder" src="assets/user_icon.svg" alt="Default User Icon" style="width:60%;height:60%;object-fit:contain;opacity:0.7;display:block;">
          <?php endif; ?>
        </div>
        <div style="flex:1;">
          <a href="/dashboard.php" class="btn btn-outline" style="float:right;margin-left:8px;padding:6px 12px;border-radius:6px;background:transparent;border:1px solid #d0d7de;color:#24292f;font-weight:600;text-decoration:none;">Back to dashboard</a>
          <button id="copy-profile-link" type="button" style="background:#eaeef2;color:#0969da;border:none;padding:6px 14px;border-radius:5px;cursor:pointer;font-size:0.95rem;transition:background 0.15s;float:right;">Copy profile link</button>
          <div style="font-size:1.5rem;font-weight:700;">@<?php echo htmlspecialchars($user['username']); ?></div>
          <div style="color:#57606a;font-size:1.05rem;margin-top:2px;"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></div>
        </div>
      </div>
      <?php if ($msg) echo '<div role="alert" style="margin-bottom:18px;padding:10px 16px;border-radius:6px;background:#f6ffed;color:#2ea44f;font-weight:500;border:1px solid #b7eb8f;">'.$msg.'</div>'; ?>
      <form id="profile-edit-form" method="post" enctype="multipart/form-data" style="background:#f6f8fa;padding:24px 24px 16px 24px;border-radius:10px;box-shadow:0 1px 4px rgba(0,0,0,0.04);margin-bottom:32px;">
        <fieldset style="border:none;padding:0;margin:0;">
        <legend style="font-size:1.1rem;font-weight:600;margin-bottom:16px;">Edit Profile</legend>
        <div style="margin-bottom:16px;">
          <label for="edit-avatar" style="font-weight:500;display:block;margin-bottom:4px;">Avatar</label>
          <div style="display:flex;align-items:center;gap:16px;margin-bottom:8px;">
            <div class="avatar-preview-container" style="width:64px;height:64px;border-radius:50%;background:#ccc;overflow:hidden;display:flex;align-items:center;justify-content:center;border:2px solid #0969da;">
              <img id="avatar-preview" src="<?php echo (!empty($user['avatar']) && file_exists($user['avatar'])) ? htmlspecialchars($user['avatar']) : ''; ?>" alt="Avatar" style="width:100%;height:100%;object-fit:cover;display:<?php echo (!empty($user['avatar']) && file_exists($user['avatar'])) ? 'block' : 'none'; ?>;">
              <?php if (empty($user['avatar']) || !file_exists($user['avatar'])): ?>
                <img id="avatar-placeholder" src="assets/user_icon.svg" alt="Default User Icon" style="width:60%;height:60%;object-fit:contain;opacity:0.7;display:block;">
              <?php endif; ?>
            </div>
            <div>
              <input type="file" id="edit-avatar" name="avatar" accept="image/*" style="margin-bottom:6px;">
              <div style="font-size:12px;color:#57606a;">JPG, PNG, GIF. Max 2MB.</div>
              <?php if (!empty($user['avatar']) && file_exists($user['avatar'])): ?>
                <button type="button" id="remove-avatar" style="background:#fff0f0;color:#d73a49;padding:4px 8px;border:1px solid #d73a49;border-radius:4px;font-size:12px;cursor:pointer;margin-top:4px;">Remove Avatar</button>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div style="margin-bottom:16px;">
          <label for="edit-username" style="font-weight:500;display:block;margin-bottom:4px;">Username</label>
          <input type="text" id="edit-username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" style="width:100%;padding:8px;border:1px solid #d0d7de;border-radius:4px;transition:border 0.2s;" required>
        </div>
        <div style="margin-bottom:16px;">
          <label for="edit-name" style="font-weight:500;display:block;margin-bottom:4px;">Full Name</label>
          <input type="text" id="edit-name" name="name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" style="width:100%;padding:8px;border:1px solid #d0d7de;border-radius:4px;transition:border 0.2s;">
        </div>
        <div style="margin-bottom:16px;">
          <label for="edit-email" style="font-weight:500;display:block;margin-bottom:4px;">Email</label>
          <input type="email" id="edit-email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" style="width:100%;padding:8px;border:1px solid #d0d7de;border-radius:4px;transition:border 0.2s;" required>
        </div>
        <div style="margin-bottom:16px;">
          <label for="edit-bio" style="font-weight:500;display:block;margin-bottom:4px;">Bio</label>
          <textarea id="edit-bio" name="bio" style="width:100%;padding:8px;border:1px solid #d0d7de;border-radius:4px;resize:vertical;transition:border 0.2s;" rows="2"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
        </div>
        <div style="margin-bottom:16px;">
          <label for="edit-location" style="font-weight:500;display:block;margin-bottom:4px;">Location</label>
          <input type="text" id="edit-location" name="location" value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>" style="width:100%;padding:8px;border:1px solid #d0d7de;border-radius:4px;transition:border 0.2s;">
        </div>
        <div style="margin-bottom:16px;">
          <label for="edit-website" style="font-weight:500;display:block;margin-bottom:4px;">Website <span title="Your personal or project website" style="cursor:help;color:#8250df;">&#9432;</span></label>
          <input type="url" id="edit-website" name="website" value="<?php echo htmlspecialchars($user['website'] ?? ''); ?>" style="width:100%;padding:8px;border:1px solid #d0d7de;border-radius:4px;transition:border 0.2s;">
        </div>
        <div style="margin-bottom:16px;">
          <label for="edit-twitter" style="font-weight:500;display:block;margin-bottom:4px;">Twitter <span title="Your Twitter handle, e.g. @username" style="cursor:help;color:#8250df;">&#9432;</span></label>
          <input type="text" id="edit-twitter" name="twitter" value="<?php echo htmlspecialchars($user['twitter'] ?? ''); ?>" style="width:100%;padding:8px;border:1px solid #d0d7de;border-radius:4px;transition:border 0.2s;">
        </div>
        <input type="hidden" name="profile_update" value="1">
        <button type="submit" style="background:#0969da;color:#fff;padding:10px 28px;border:none;border-radius:5px;font-size:1rem;cursor:pointer;font-weight:600;transition:background 0.2s;">Save Changes</button>
        <button type="button" id="delete-account-btn" style="background:#fff0f0;color:#d73a49;padding:10px 18px;border:1px solid #d73a49;border-radius:5px;font-size:1rem;cursor:pointer;font-weight:600;margin-left:12px;transition:background 0.2s;">Delete Account</button>
        </fieldset>
      </form>
      <form id="password-change-form" method="post" style="background:#f6f8fa;padding:24px 24px 16px 24px;border-radius:10px;box-shadow:0 1px 4px rgba(0,0,0,0.04);margin-bottom:32px;">
        <fieldset style="border:none;padding:0;margin:0;">
        <legend style="font-size:1.1rem;font-weight:600;margin-bottom:16px;">Change Password</legend>
        <div style="margin-bottom:16px;">
          <label for="current-password" style="font-weight:500;display:block;margin-bottom:4px;">Current Password</label>
          <input type="password" id="current-password" name="current_password" style="width:100%;padding:8px;border:1px solid #d0d7de;border-radius:4px;transition:border 0.2s;">
        </div>
        <div style="margin-bottom:16px;">
          <label for="new-password" style="font-weight:500;display:block;margin-bottom:4px;">New Password</label>
          <input type="password" id="new-password" name="new_password" style="width:100%;padding:8px;border:1px solid #d0d7de;border-radius:4px;transition:border 0.2s;">
        </div>
        <div style="margin-bottom:16px;">
          <label for="confirm-password" style="font-weight:500;display:block;margin-bottom:4px;">Confirm New Password</label>
          <input type="password" id="confirm-password" name="confirm_password" style="width:100%;padding:8px;border:1px solid #d0d7de;border-radius:4px;transition:border 0.2s;">
        </div>
        <button type="submit" style="background:#2ea44f;color:#fff;padding:10px 28px;border:none;border-radius:5px;font-size:1rem;cursor:pointer;font-weight:600;transition:background 0.2s;">Change Password</button>
        </fieldset>
      </form>
      <div style="color:#57606A;font-size:0.95rem;margin-top:10px;">Joined <?php echo date('F Y', strtotime($user['created_at'])); ?></div>
    </div>
    <div style="flex:1;min-width:260px;max-width:340px;">
      <!-- Public profile preview card -->
      <div style="background:#fff;border:1px solid #d0d7de;border-radius:10px;box-shadow:0 1px 4px rgba(0,0,0,0.04);padding:20px 24px;margin-bottom:32px;">
        <div style="display:flex;align-items:center;gap:16px;">
          <div style="width:56px;height:56px;border-radius:50%;background:#ccc;overflow:hidden;display:flex;align-items:center;justify-content:center;">
            <?php if (!empty($user['avatar']) && file_exists($user['avatar'])): ?>
              <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">
            <?php else: ?>
              <img src="assets/user_icon.svg" alt="Default User Icon" style="width:70%;height:70%;object-fit:contain;opacity:0.7;display:block;">
            <?php endif; ?>
          </div>
          <div>
            <div style="font-weight:600;font-size:1.1rem;">@<?php echo htmlspecialchars($user['username']); ?></div>
            <?php if (!empty($user['bio'])): ?>
              <div style="color:#57606a;font-size:0.97rem;margin-top:2px;"><?php echo htmlspecialchars($user['bio']); ?></div>
            <?php endif; ?>
            <?php if (!empty($user['location'])): ?>
              <div style="color:#8250df;font-size:0.95rem;margin-top:2px;">📍 <?php echo htmlspecialchars($user['location']); ?></div>
            <?php endif; ?>
            <div style="margin-top:4px;">
              <?php if (!empty($user['website'])): ?>
                <a href="<?php echo htmlspecialchars($user['website']); ?>" target="_blank" style="color:#0969da;text-decoration:none;font-size:1.1rem;margin-right:8px;" title="Website">🌐</a>
              <?php endif; ?>
              <?php if (!empty($user['twitter'])): ?>
                <a href="https://twitter.com/<?php echo ltrim(htmlspecialchars($user['twitter']), '@'); ?>" target="_blank" style="color:#1da1f2;text-decoration:none;font-size:1.1rem;" title="Twitter">🐦</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!-- Delete account modal (UI only) -->
  <div id="delete-modal" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.18);z-index:9999;align-items:center;justify-content:center;">
    <div style="background:#fff;padding:32px 24px;border-radius:10px;min-width:320px;max-width:90vw;box-shadow:0 2px 16px rgba(0,0,0,0.15);text-align:center;">
      <h2 style="margin-bottom:16px;color:#d73a49;">Delete Account</h2>
      <p style="color:#57606a;margin-bottom:24px;">Are you sure you want to delete your account? This action cannot be undone.</p>
      <button id="confirm-delete-btn" style="background:#d73a49;color:#fff;padding:8px 24px;border:none;border-radius:5px;font-weight:600;">Yes, Delete</button>
      <button id="cancel-delete-btn" style="background:#eaeef2;color:#24292f;padding:8px 24px;border:none;border-radius:5px;font-weight:600;margin-left:12px;">Cancel</button>
    </div>
  </div>
<script>
// Avatar live preview
const avatarInput = document.getElementById('edit-avatar');
const avatarPreview = document.getElementById('avatar-preview');
const avatarPlaceholder = document.getElementById('avatar-placeholder');
const removeAvatarBtn = document.getElementById('remove-avatar');

if (avatarInput) {
  avatarInput.addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
      const file = this.files[0];
      // Check file size (max 2MB)
      if (file.size > 2 * 1024 * 1024) {
        alert('File size must be less than 2MB');
        this.value = '';
        return;
      }
      
      const reader = new FileReader();
      reader.onload = function(ev) {
        avatarPreview.src = ev.target.result;
        avatarPreview.style.display = 'block';
        if (avatarPlaceholder) avatarPlaceholder.style.display = 'none';
        if (removeAvatarBtn) removeAvatarBtn.style.display = 'inline-block';
      };
      reader.readAsDataURL(file);
    }
  });
}

// Remove avatar functionality
if (removeAvatarBtn) {
  removeAvatarBtn.addEventListener('click', function() {
    if (confirm('Are you sure you want to remove your avatar?')) {
      // Create a hidden input to indicate avatar removal
      const removeAvatarInput = document.createElement('input');
      removeAvatarInput.type = 'hidden';
      removeAvatarInput.name = 'remove_avatar';
      removeAvatarInput.value = '1';
      document.getElementById('profile-edit-form').appendChild(removeAvatarInput);
      
      // Reset avatar preview
      avatarPreview.style.display = 'none';
      if (avatarPlaceholder) avatarPlaceholder.style.display = 'block';
      avatarInput.value = '';
      this.style.display = 'none';
    }
  });
}

// Copy profile link
const copyBtn = document.getElementById('copy-profile-link');
if (copyBtn) {
  copyBtn.onclick = function() {
    const url = window.location.origin + '/profile.php?id=<?php echo $user_id; ?>';
    navigator.clipboard.writeText(url).then(() => {
      copyBtn.textContent = 'Copied!';
      setTimeout(() => { copyBtn.textContent = 'Copy profile link'; }, 1500);
    });
  };
}

// Delete account modal (UI only)
const deleteBtn = document.getElementById('delete-account-btn');
const deleteModal = document.getElementById('delete-modal');
const cancelDeleteBtn = document.getElementById('cancel-delete-btn');
if (deleteBtn && deleteModal) {
  deleteBtn.onclick = function() { deleteModal.style.display = 'flex'; };
}
if (cancelDeleteBtn && deleteModal) {
  cancelDeleteBtn.onclick = function() { deleteModal.style.display = 'none'; };
}

// Form validation
const profileForm = document.getElementById('profile-edit-form');
if (profileForm) {
  profileForm.addEventListener('submit', function(e) {
    const username = document.getElementById('edit-username').value;
    const email = document.getElementById('edit-email').value;
    
    if (!username.trim() || !email.trim()) {
      e.preventDefault();
      alert('Username and email are required.');
      return false;
    }
    
    // If avatar is selected, check file type
    if (avatarInput && avatarInput.files.length > 0) {
      const file = avatarInput.files[0];
      const ext = file.name.split('.').pop().toLowerCase();
      if (!['jpg', 'jpeg', 'png', 'gif'].includes(ext)) {
        e.preventDefault();
        alert('Only JPG, JPEG, PNG, and GIF files are allowed for avatar.');
        return false;
      }
    }
  });
}
</script>

  <section class="profile-repos">
    <h2 style="font-size:1.3rem;font-weight:600;margin-bottom:16px;">Repositories</h2>
    <?php if (count($repositories) > 0): ?>
      <div class="repo-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;">
        <?php foreach ($repositories as $repo): ?>
          <div class="repo-card" style="background:#fff;border:1px solid #d0d7de;border-radius:6px;padding:16px;">
            <div class="repo-header" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
              <a href="repo.php?id=<?php echo $repo['id']; ?>" class="repo-name" style="font-size:1.1rem;font-weight:600;color:#0969DA;">
                <?php echo htmlspecialchars($repo['name']); ?>
              </a>
              <span class="repo-visibility" style="font-size:12px;color:#57606A;border:1px solid #d0d7de;border-radius:12px;padding:2px 8px;">
                <?php echo $repo['visibility'] ?? 'public'; ?>
              </span>
            </div>
            <?php if (!empty($repo['description'])): ?>
              <div class="repo-description" style="color:#57606A;font-size:14px;margin-bottom:8px;">
                <?php echo htmlspecialchars($repo['description']); ?>
              </div>
            <?php endif; ?>
            <div class="repo-meta" style="display:flex;gap:16px;font-size:12px;color:#57606A;">
              <span>★ <?php echo $repo['stars_count']; ?> stars</span>
              <span>⑂ <?php echo $repo['forks_count']; ?> forks</span>
              <span>● <?php echo $repo['issues_count']; ?> issues</span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div style="color:#57606A;">No repositories yet.</div>
    <?php endif; ?>
  </section>
</main>
<?php include 'templates/footer.php'; ?>
<!-- Sidebar and overlay for profile page (toggled by logo click) -->
<div id="sidebarOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.28);z-index:9998;transition:opacity 0.18s;opacity:0;"></div>
<aside id="sidebar" style="display:none;position:fixed;right:0;top:0;height:100vh;width:320px;max-width:85vw;background:#fff;border-left:1px solid #e6edf3;box-shadow:-8px 0 24px rgba(9,105,218,0.06);z-index:9999;padding:20px;overflow:auto;transition:transform 0.22s ease,opacity 0.18s;transform:translateX(12px);opacity:0;">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
    <div style="display:flex;align-items:center;gap:8px;">
      <img class="site-logo" src="/assets/logo.svg" alt="CodeNest" width="36" height="36" style="margin-right:6px;">
      <div style="font-weight:700;font-size:1.05rem;">Profile Menu</div>
    </div>
    <button id="sidebarClose" aria-label="Close" style="background:transparent;border:none;font-size:1.15rem;cursor:pointer;color:#57606a;padding:6px 8px;">✕</button>
  </div>
  <nav style="display:flex;flex-direction:column;gap:8px;font-size:0.98rem;color:#24292f;">
    <a href="/profile.php" style="padding:8px 10px;border-radius:6px;text-decoration:none;color:inherit;background:transparent;">Edit Profile</a>
    <a href="/settings.php" style="padding:8px 10px;border-radius:6px;text-decoration:none;color:inherit;background:transparent;">Settings</a>
    <a href="/dashboard.php" style="padding:8px 10px;border-radius:6px;text-decoration:none;color:inherit;background:transparent;">Dashboard</a>
    <a href="/repo.php" style="padding:8px 10px;border-radius:6px;text-decoration:none;color:inherit;background:transparent;">Create Repository</a>
    <a href="/logout.php" style="padding:8px 10px;border-radius:6px;text-decoration:none;color:#d73a49;">Sign out</a>
  </nav>
</aside>

<script>
// Sidebar toggle handlers specific to profile page
document.addEventListener('DOMContentLoaded', function() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  const closeBtn = document.getElementById('sidebarClose');

  function openSidebar() {
    if (!sidebar || !overlay) return;
    sidebar.style.display = 'block';
    overlay.style.display = 'block';
    // allow CSS transition
    requestAnimationFrame(() => {
      sidebar.style.transform = 'translateX(0)';
      sidebar.style.opacity = '1';
      overlay.style.opacity = '1';
    });
  }

  function closeSidebar() {
    if (!sidebar || !overlay) return;
    sidebar.style.transform = 'translateX(12px)';
    sidebar.style.opacity = '0';
    overlay.style.opacity = '0';
    // hide after transition
    setTimeout(() => {
      sidebar.style.display = 'none';
      overlay.style.display = 'none';
    }, 220);
  }

  // Close button
  if (closeBtn) closeBtn.addEventListener('click', closeSidebar);

  // Overlay click closes
  if (overlay) overlay.addEventListener('click', closeSidebar);

  // Logo toggle: clicking the #logoToggle in header opens/closes sidebar
  const logoToggle = document.getElementById('logoToggle');
  if (logoToggle) {
    logoToggle.addEventListener('click', function(e) {
      // Only toggle on profile page
      const path = window.location.pathname;
      const isProfile = path === '/profile.php';
      if (!isProfile) return; // don't interfere elsewhere
      e.preventDefault();
      if (sidebar && sidebar.style.display === 'block') {
        closeSidebar();
      } else {
        openSidebar();
      }
    });
  }
});
</script>
