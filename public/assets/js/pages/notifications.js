const list = byId('messages');
const prefs = byId('preferences');
const readAll = byId('read-all');

function renderMessages() {
  const read = new Set(readDemoList('readMessages'));
  list.replaceChildren();
  for (const [id, date, title, summary, full] of inboxMessages()) {
    const card = document.createElement('button');
    card.className = 'message';
    card.dataset.read = String(read.has(id));
    const meta = document.createElement('small');
    meta.textContent = date + (read.has(id) ? ' · Прочитано' : ' · Новое');
    const heading = document.createElement('b');
    heading.textContent = title;
    const excerpt = document.createElement('span');
    excerpt.textContent = summary;
    card.append(meta, heading, excerpt);
    card.onclick = () => {
      const current = new Set(readDemoList('readMessages'));
      current.add(id);
      localStorage.setItem(`demo.${document.body.dataset.donor}.readMessages`, JSON.stringify([...current]));
      card.dataset.read = 'true';
      meta.textContent = date + ' · Прочитано';
      updateBell();
      readAll.disabled = !byId('count').textContent;
      openPanel(title, [date, full]);
    };
    list.append(card);
  }
  updateBell();
  readAll.disabled = !byId('count').textContent;
}

readAll.onclick = () => {
  localStorage.setItem(`demo.${document.body.dataset.donor}.readMessages`, JSON.stringify(inboxMessages().map(([id]) => id)));
  renderMessages();
};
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
window.addEventListener('pageshow', renderMessages);
window.addEventListener('storage', renderMessages);
bindBackToTop(document.querySelector('.inbox-tools'), byId('settings'));
