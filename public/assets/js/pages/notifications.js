const list = byId('messages');
const prefs = byId('preferences');
const readAll = byId('read-all');

async function markRead(id) {
  try {
    if (!await postForm('/notifications/read', new URLSearchParams({csrf: document.body.dataset.csrf, id}))) return;
    for (const message of demo.messages) {
      if (id === 'all' || id === message.id) message.seen = true;
    }
    renderMessages();
    updateBell();
  } catch (error) {
    if (dialog.open) dialog.close();
    openPanel('Не удалось отметить уведомление', [error.message]);
  }
}

function renderMessages() {
  list.replaceChildren();
  for (const message of demo.messages) {
    const {id, date, title, body, seen} = message;
    const card = document.createElement('button');
    card.className = 'message';
    card.dataset.read = String(seen);
    const meta = document.createElement('small');
    meta.textContent = date + (seen ? ' · Прочитано' : ' · Новое');
    const heading = document.createElement('b');
    heading.textContent = title;
    const excerpt = document.createElement('span');
    excerpt.textContent = body.length > 120 ? body.slice(0, 120) + '…' : body;
    card.append(meta, heading, excerpt);
    card.onclick = () => {
      openPanel(title, [date, body]);
      if (!seen) markRead(id);
    };
    list.append(card);
  }
  readAll.disabled = !demo.messages.some(message => !message.seen);
}

readAll.onclick = () => markRead('all');
byId('settings').onclick = () => prefs.showModal();
byId('prefs-done').onclick = () => prefs.close();
function bindDemoPreference(input, name) {
  const key = `demo.${document.body.dataset.donor}.` + name;

  function restorePreference() {
    try {
      const saved = localStorage.getItem(key);
      input.checked = saved === null ? input.defaultChecked : saved === 'true';
    } catch {
      // Если браузер ограничивает хранилище, настройка действует до ухода со страницы.
    }
  }

  restorePreference();
  input.addEventListener('change', () => {
    try {
      localStorage.setItem(key, String(input.checked));
    } catch {
      // Изменение остаётся доступным в текущем документе.
    }
  });
  window.addEventListener('pageshow', event => {
    if (event.persisted) restorePreference();
  });
  window.addEventListener('storage', event => {
    if (event.key === key || event.key === null) restorePreference();
  });
}

const switches = prefs.querySelectorAll('[data-pref]');
for (const input of switches) bindDemoPreference(input, input.dataset.pref);
for (const button of prefs.querySelectorAll('[data-enable]')) {
  button.onclick = () => {
    for (const input of switches) {
      input.checked = button.dataset.enable === 'true';
      input.dispatchEvent(new Event('change'));
    }
  };
}
renderMessages();
window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
bindBackToTop(document.querySelector('.inbox-tools'), byId('settings'));
