const sessionPage = document.body.dataset;
let expiryTimer;
let lastActivity = Date.now();
let pending = false;
let activityQueued = false;
let activityInterval;

function scheduleExpiry(seconds) {
  clearTimeout(expiryTimer);
  activityInterval = Math.min(30000, seconds * 250);
  expiryTimer = setTimeout(() => checkSession(false), Math.min(seconds * 1000, 2147483647));
}

async function checkSession(active) {
  if (pending) {
    if (active) activityQueued = true;
    return;
  }
  pending = true;
  try {
    const response = active
      ? await fetch('/activity', {method: 'POST', body: new URLSearchParams({csrf: sessionPage.csrf})})
      : await fetch('/session', {cache: 'no-store'});

    if (response.status === 401) {
      location.replace('/login?expired=1');
      return;
    }
    if (response.status === 403) {
      location.reload();
      return;
    }
    if (!response.ok) throw new Error('Не удалось проверить сессию');
    const state = await response.json();
    if (state.donor !== sessionPage.donor) {
      location.reload();
      return;
    }
    if (active) lastActivity = Date.now();
    scheduleExpiry(state.remaining);
    if (!active && activityQueued) queueMicrotask(reportActivity);
  } catch {
    // При сбое сети повторная проверка не продлевает сессию.
    clearTimeout(expiryTimer);
    expiryTimer = setTimeout(() => checkSession(false), 5000);
  } finally {
    pending = false;
    activityQueued = false;
  }
}

function reportActivity() {
  if (Date.now() - lastActivity >= activityInterval) checkSession(true);
}

scheduleExpiry(Number(sessionPage.remaining));
for (const event of ['pointerdown', 'keydown', 'scroll']) {
  document.addEventListener(event, reportActivity, {capture: true, passive: true});
}
document.addEventListener('visibilitychange', () => {
  if (!document.hidden) checkSession(false);
});
window.addEventListener('pageshow', event => {
  if (event.persisted) location.reload();
});
