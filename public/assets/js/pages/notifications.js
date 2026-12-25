const list = byId('messages');
const prefs = byId('preferences');
const readAll = byId('read-all');
const messages = demo.messages;
const cards = new Map();

function updateReadState(message) {
  const {card, meta} = cards.get(message.id);
  card.dataset.read = String(message.seen);
  meta.textContent = message.date + (message.seen ? ' · Прочитано' : ' · Новое');
}

function updateReadAll() {
  readAll.disabled = !messages.some(message => !message.seen);
}

async function markRead(id) {
  if (id === 'all') readAll.disabled = true;
  try {
    if (!await postForm('/notifications/read', new URLSearchParams({csrf: document.body.dataset.csrf, id}))) return;
    for (const message of messages) {
      if (id === 'all' || id === message.id) {
        message.seen = true;
        updateReadState(message);
      }
    }
    updateBell();
  } catch (error) {
    if (dialog.open) dialog.close();
    openPanel('Не удалось отметить уведомление', [error.message]);
  } finally {
    updateReadAll();
  }
}

for (const message of messages) {
  const {id, date, title, body} = message;
  const card = document.createElement('button');
  card.className = 'message';
  card.type = 'button';
  const meta = document.createElement('small');
  const heading = document.createElement('b');
  heading.textContent = title;
  const excerpt = document.createElement('span');
  excerpt.textContent = body.length > 120 ? body.slice(0, 120) + '…' : body;
  card.append(meta, heading, excerpt);
  card.onclick = () => {
    openPanel(title, [date, body]);
    if (!message.seen) markRead(id);
  };
  cards.set(id, {card, meta});
  updateReadState(message);
  list.append(card);
}
updateReadAll();
readAll.onclick = () => markRead('all');

const prefForm = byId('notification-preferences');
const intervalSwitch = byId('notify-interval-end');
const savePreferences = byId('prefs-done');
const cancelPreferences = byId('prefs-cancel');
const prefsError = byId('prefs-error');

byId('settings').onclick = () => {
  prefForm.reset();
  prefsError.textContent = '';
  prefs.showModal();
};
cancelPreferences.onclick = () => prefs.close();
prefs.oncancel = event => {
  if (savePreferences.disabled) event.preventDefault();
};
prefForm.onsubmit = async event => {
  event.preventDefault();
  if (savePreferences.disabled) return;
  if (intervalSwitch.checked === intervalSwitch.defaultChecked) {
    prefs.close();
    return;
  }
  prefsError.textContent = '';
  const body = new URLSearchParams({
    csrf: document.body.dataset.csrf,
    notify_interval_end: intervalSwitch.checked ? '1' : '0'
  });
  for (const input of prefForm.elements) input.disabled = true;
  try {
    if (await postForm('/notifications/preferences', body)) {
      location.reload();
      return;
    }
  } catch (error) {
    prefsError.textContent = error.message;
  } finally {
    for (const input of prefForm.elements) input.disabled = false;
  }
};

window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
bindBackToTop(document.querySelector('.inbox-tools'), byId('settings'));
