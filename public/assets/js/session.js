const sessionPage = document.body.dataset;
let expiryTimer;
let lastRequest = Date.now();
let pending = false;
function scheduleExpiry(seconds) {
  clearTimeout(expiryTimer);
  expiryTimer = setTimeout(() => location.replace('/login?expired=1'), seconds * 1000);
}
async function reportActivity() {
  if (pending || Date.now() - lastRequest < Math.min(30000, Number(sessionPage.remaining) * 250)) return;
  pending = true;
  try {
    const response = await fetch('/activity', {method:'POST', body:new URLSearchParams({csrf:sessionPage.csrf})});
    if (response.status === 401) return location.replace('/login?expired=1');
    if (!response.ok) return;
    const state = await response.json();
    if (state.donor !== sessionPage.donor) return location.reload();
    lastRequest = Date.now();
    scheduleExpiry(state.remaining);
  } finally { pending = false; }
}
scheduleExpiry(Number(sessionPage.remaining));
for (const event of ['pointerdown','keydown','scroll']) {
  document.addEventListener(event, reportActivity, {capture:true, passive:true});
}
window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
