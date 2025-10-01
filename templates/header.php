<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CodeNest</title>
  <link rel="stylesheet" href="/styles.css">
  <script src="/script.js" defer></script>
</head>
<body>
  <?php
    // Allow pages to set $header_variant = 'white' before including this template
    $header_classes = 'header sticky-header';
    if (!empty($header_variant) && $header_variant === 'white') {
      $header_classes .= ' header--white';
    }
  ?>
  <header class="<?php echo $header_classes; ?>" role="banner">
    <div class="container header-container">
      <div style="display:flex;align-items:center;gap:16px;">
        <a id="logoToggle" href="/index.php" class="logo" title="CodeNest">
          <img class="site-logo" src="/assets/logo.svg" alt="CodeNest" width="40" height="40">
          <span>CodeNest</span>
        </a>
        <form class="search-box" role="search" action="/explore.php" method="get">
          <label for="site-search" class="sr-only">Search CodeNest</label>
          <input id="site-search" name="q" type="search" placeholder="Search CodeNest" aria-label="Search" class="search-input">
        </form>
      </div>

      <nav class="nav-links" role="navigation" aria-label="Main navigation">
        <a href="/dashboard.php">Dashboard</a>
        <a href="/explore.php">Explore</a>
        <a href="/marketplace.php">Marketplace</a>
        <a href="/issues.php">Issues</a>
        <a href="/repo.php">Repository</a>
      </nav>

      <div class="auth-buttons">
        <?php if (!empty($_SESSION['user_id'])): ?>
          <a href="/profile.php" class="btn btn-outline" style="display:flex;align-items:center;gap:8px;">
            <img src="<?php echo (!empty($_SESSION['avatar']) && file_exists($_SESSION['avatar'])) ? htmlspecialchars($_SESSION['avatar']) : '/assets/user_icon.svg'; ?>" alt="Profile" width="28" height="28" style="border-radius:50%;object-fit:cover;border:1px solid var(--border-light);background:var(--gray-light);">
            <span>Profile</span>
          </a>
          <a href="/logout.php" class="btn btn-outline" style="border-color:transparent;color:var(--text-primary);">Logout</a>
        <?php else: ?>
          <a href="/auth.php" class="btn btn-primary">Sign In</a>
        <?php endif; ?>
      </div>
    </div>
  </header>
  <script>
    // Logo toggle behaviour: open profile sidebar on profile page, otherwise act as link
    document.addEventListener('DOMContentLoaded', function() {
      const logoToggle = document.getElementById('logoToggle');
      const sidebar = document.getElementById('sidebar');
      const sidebarOverlay = document.getElementById('sidebarOverlay');
      if (!logoToggle) return;

      logoToggle.addEventListener('click', function(e) {
        const path = window.location.pathname;
        const isProfilePage = path === '/profile.php';
        if (isProfilePage && sidebar && sidebarOverlay) {
          e.preventDefault();
          const open = sidebar.style.display === 'block';
          if (open) {
            sidebar.style.display = 'none';
            sidebarOverlay.style.display = 'none';
          } else {
            sidebar.style.display = 'block';
            sidebarOverlay.style.display = 'block';
          }
        }
      });
    });
  </script>
</body>
</html>