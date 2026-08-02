// Confirm before any destructive action (delete product / delete user / etc.)
document.addEventListener('submit', function (e) {
  const form = e.target;
  if (form.matches('[data-confirm]')) {
    const msg = form.getAttribute('data-confirm') || 'Are you sure?';
    if (!window.confirm(msg)) {
      e.preventDefault();
    }
  }
});

// Auto-dismiss flash messages after a few seconds
document.addEventListener('DOMContentLoaded', function () {
  const flash = document.querySelector('.flash');
  if (flash) {
    setTimeout(function () {
      flash.style.transition = 'opacity .4s ease';
      flash.style.opacity = '0';
      setTimeout(function () { flash.remove(); }, 400);
    }, 3500);
  }
});
