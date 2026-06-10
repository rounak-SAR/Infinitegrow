<?php
/* Shared JS block injected at the bottom of every user page */
?>
<script>
// ── Sidebar ──────────────────────────────
function openSidebar() {
  document.getElementById('sidebar').classList.add('open');
  document.getElementById('sidebarOverlay').classList.add('active');
  document.body.style.overflow = 'hidden';
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sidebarOverlay').classList.remove('active');
  document.body.style.overflow = '';
}
// Legacy alias
function toggleSidebar() {
  const open = document.getElementById('sidebar').classList.contains('open');
  open ? closeSidebar() : openSidebar();
}

// ── Theme Toggle ─────────────────────────
const html       = document.documentElement;
const toggleBtn  = document.getElementById('themeToggle');
const themeLabel = document.getElementById('themeLabel');

function applyTheme(theme) {
  html.setAttribute('data-theme', theme);
  localStorage.setItem('ig_theme', theme);
  if (toggleBtn) {
    if (theme === 'light') {
      toggleBtn.classList.add('light-mode');
      if (themeLabel) themeLabel.textContent = '☀️ Light Mode';
    } else {
      toggleBtn.classList.remove('light-mode');
      if (themeLabel) themeLabel.textContent = '🌙 Dark Mode';
    }
  }
}
function toggleTheme() {
  applyTheme(html.getAttribute('data-theme') === 'light' ? 'dark' : 'light');
}
// Auto-apply on load
(function() { applyTheme(localStorage.getItem('ig_theme') || 'dark'); })();
</script>

