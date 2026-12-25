async function updateBell() {
  try {
    const response = await fetch('/notifications/count');
    if (!response.ok) return;
    const count = await response.json();
    byId('count').textContent = count || '';
    document.querySelector('.bell').setAttribute('aria-label', 'Уведомления. Непрочитанных: ' + count);
  } catch {
    // Повторим при следующем открытии страницы.
  }
}

window.addEventListener('pageshow', updateBell);
document.addEventListener('visibilitychange', () => { if (!document.hidden) updateBell(); });
setInterval(() => { if (!document.hidden) updateBell(); }, 60000);
