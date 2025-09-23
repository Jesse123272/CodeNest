<footer class="footer-section" role="contentinfo">
  <div class="container footer-container">
    <div>
      <div class="footer-logo">
        <img src="/assets/logo.svg" alt="CodeNest" width="36" height="36">
        <span>CodeNest</span>
      </div>
      <div style="color:var(--text-secondary);max-width:360px;">A small educational project demonstrating repository and profile features. For learning purposes only.</div>
      
    </div>

    <div class="footer-links">
      <a href="#">Terms</a>
      <a href="#">Privacy</a>
      <a href="#">Security</a>
      <a href="#">Support</a>
    </div>
  </div>

  <div style="border-top:1px solid var(--border-light);padding:18px 0;margin-top:18px;">
    <div class="container" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
      <small style="color:var(--text-muted);">&copy; <?php echo date('Y'); ?> CodeNest. For educational use only.</small>
      <div style="color:var(--text-muted);font-size:0.95rem;">Built with care · Not for production use</div>
    </div>
  </div>
</footer>

<!-- Toast container for non-blocking messages -->
<div id="toast" aria-live="polite" aria-atomic="true" class="toast" style="display:none;min-width:220px;padding:12px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.12);"></div>
<!-- ARIA live region for screen reader announcements (hidden visually) -->
<div id="aria-live" aria-live="polite" aria-atomic="true" class="sr-only"></div>
<!-- aria-live and toast retained for generic messages -->

<script>
// showToast: non-blocking toast with close button
function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function showToast(message, duration = 4000) {
  const t = document.getElementById('toast');
  if (!t) return alert(message);
  // build content
  t.innerHTML = '<span class="toast-msg">' + escapeHtml(message) + '</span>' +
    ' <button class="toast-close" aria-label="Close">\u00d7</button>';
  t.style.display = 'block';
  t.style.opacity = '1';

  const closeBtn = t.querySelector('.toast-close');
  if (closeBtn) {
    closeBtn.onclick = () => {
      t.style.opacity = '0';
      setTimeout(() => t.style.display = 'none', 220);
    };
  }

  if (duration > 0) {
    clearTimeout(t._toastTimer);
    t._toastTimer = setTimeout(() => {
      t.style.opacity = '0';
      setTimeout(() => t.style.display = 'none', 220);
    }, duration);
  }
  // Also show debug banner for errors (non-empty messages)
  try {
    const dbg = document.getElementById('star-debug');
    if (dbg) {
      dbg.textContent = message;
      dbg.style.display = 'block';
      clearTimeout(dbg._hideTimer);
      dbg._hideTimer = setTimeout(() => dbg.style.display = 'none', Math.max(duration, 3000));
    }
  } catch (err) {
    // ignore
  }
}

// Shared star handler with debounce and loading state
// Star feature has been removed; no delegated star handler remains.

// Keyboard accessibility: toggle on Enter/Space when focused on a star button
// No keyboard handlers for stars remain.
</script>

<style>
/* Accessible focus styles for star buttons */
/* Accessible focus styles kept for generic buttons */
.btn:focus {
  outline: 3px solid #ffd54d;
  outline-offset: 3px;
}
#toast {
  transition: opacity 200ms ease-in-out;
}
#aria-live { position:absolute; left:-9999px; width:1px; height:1px; overflow:hidden; }
</style>

</body>
</html>
