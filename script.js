// Global site JS: header dropdown accessibility and common behaviors
document.addEventListener('DOMContentLoaded', function() {
  // Header user dropdown accessible behavior
  const dropdownBtn = document.getElementById('userDropdownBtn');
  const dropdown = document.getElementById('userDropdown');
  if (!dropdownBtn || !dropdown) return;

  // Ensure the dropdown has proper attributes
  dropdownBtn.setAttribute('aria-haspopup', 'true');
  dropdownBtn.setAttribute('aria-expanded', 'false');
  dropdown.setAttribute('role', 'menu');
  dropdown.querySelectorAll('a').forEach(a => a.setAttribute('role', 'menuitem'));

  function openDropdown() {
    dropdown.style.display = 'block';
    dropdownBtn.setAttribute('aria-expanded', 'true');
    // focus first item
    const first = dropdown.querySelector('[role="menuitem"]');
    if (first) first.focus();
  }
  function closeDropdown() {
    dropdown.style.display = 'none';
    dropdownBtn.setAttribute('aria-expanded', 'false');
    dropdownBtn.focus();
  }

  dropdownBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    if (dropdown.style.display === 'block') closeDropdown(); else openDropdown();
  });

  // Keyboard support on the toggle button
  dropdownBtn.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      if (dropdown.style.display === 'block') closeDropdown(); else openDropdown();
    } else if (e.key === 'ArrowDown') {
      e.preventDefault();
      if (dropdown.style.display !== 'block') openDropdown();
      const first = dropdown.querySelector('[role="menuitem"]');
      if (first) first.focus();
    }
  });

  // Close on ESC and click outside
  window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      if (dropdown.style.display === 'block') closeDropdown();
    }
  });
  window.addEventListener('click', (e) => {
    if (!dropdown.contains(e.target) && !dropdownBtn.contains(e.target)) closeDropdown();
  });

  // Menu item keyboard navigation
  const items = Array.from(dropdown.querySelectorAll('[role="menuitem"]'));
  items.forEach((item, idx) => {
    item.setAttribute('tabindex', '-1');
    item.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        const next = items[(idx + 1) % items.length];
        next.focus();
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        const prev = items[(idx - 1 + items.length) % items.length];
        prev.focus();
      } else if (e.key === 'Enter' || e.key === ' ') {
        // activate link
        item.click();
      }
    });

    // Ensure clicks close the dropdown and process mapping for placeholders (#)
    item.addEventListener('click', (ev) => {
      // Allow default navigation for real hrefs not '#'
      const href = item.getAttribute('href') || '';
      if (href === '#' || href.trim() === '') {
        ev.preventDefault();
        const text = (item.textContent || '').toLowerCase();
        if (text.includes('profile')) {
          window.location.href = '/profile.php';
        } else if (text.includes('repositories')) {
          // switch to repositories tab
          document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
          const tab = document.querySelector('.tab[data-tab="repositories"]');
          if (tab) tab.classList.add('active');
          document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
          const content = document.getElementById('repositories-tab');
          if (content) { content.classList.add('active'); content.scrollIntoView({behavior:'smooth'}); }
        } else if (text.includes('star')) {
          document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
          const tab = document.querySelector('.tab[data-tab="starred"]');
          if (tab) tab.classList.add('active');
          document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
          const content = document.getElementById('starred-tab');
          if (content) { content.classList.add('active'); content.scrollIntoView({behavior:'smooth'}); }
        }
      }
      // close after action
      closeDropdown();
    });
  });

  // expose helpers
  window.__codemist_closeDropdown = closeDropdown;
});
