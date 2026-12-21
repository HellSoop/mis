const byId = id => document.getElementById(id);
const demo = JSON.parse(byId('demo').textContent);
const dialog = byId('panel-dialog');
const content = byId('body');
let unread = demo.messages.length;

function openPanel(title, lines, action, callback) {
  byId('title').textContent = title;
  content.replaceChildren();
  for (const line of lines) {
    const row = document.createElement('p');
    row.textContent = line;
    content.append(row);
  }
  if (action) {
    const button = document.createElement('button');
    button.className = 'primary';
    button.textContent = action;
    button.onclick = callback;
    content.append(button);
  }
  dialog.showModal();
}

const panels = {
  stats() {
    openPanel('Последние донации', demo.history.map(date => date + ' · Цельная кровь · ' + demo.center));
  },
  notifications() {
    openPanel('Уведомления', demo.messages, unread ? 'Отметить все прочитанными' : '', () => {
      unread = 0;
      byId('count').textContent = '';
      dialog.close();
    });
  }
};

for (const button of document.querySelectorAll('[data-panel]')) {
  button.onclick = panels[button.dataset.panel];
}
byId('close').onclick = () => dialog.close();

const menuToggle = byId('account-menu-toggle');
const menuItems = byId('account-menu-items');
const accountMenu = menuToggle.closest('.account-menu');

function setAccountMenu(open) {
  menuToggle.setAttribute('aria-expanded', String(open));
  menuItems.inert = !open;
}

menuToggle.addEventListener('click', () => setAccountMenu(menuItems.inert));
accountMenu.addEventListener('focusout', event => {
  if (event.relatedTarget && !accountMenu.contains(event.relatedTarget)) {
    setAccountMenu(false);
  }
});
document.addEventListener('click', event => {
  if (!accountMenu.contains(event.target)) setAccountMenu(false);
});
accountMenu.addEventListener('keydown', event => {
  if (event.key === 'Escape' && !menuItems.inert) {
    event.preventDefault();
    menuToggle.focus();
    setAccountMenu(false);
  }
});

const accountDialog = byId('account-dialog');
const accountDialogTitle = byId('account-dialog-title');
const accountDialogText = byId('account-dialog-text');
const cancelAccountAction = byId('account-cancel');
const confirmAccountAction = byId('account-confirm');
let accountDialogTrigger = null;

const accountActions = {
  email: ['Сменить email?', 'Новый адрес будет использоваться для входа в аккаунт.', 'Сменить email'],
  password: ['Сменить пароль?', 'После смены пароля для входа понадобится новый пароль.', 'Сменить пароль'],
  logout: ['Выйти из аккаунта?', 'Чтобы вернуться в личный кабинет, потребуется снова войти.', 'Выйти'],
  delete: ['Удалить аккаунт?', 'Это действие нельзя отменить.', 'Удалить аккаунт']
};

for (const button of document.querySelectorAll('[data-account-action]')) {
  button.addEventListener('click', () => {
    accountDialogTrigger = accountMenu.contains(button) ? menuToggle : button;
    const [title, description, confirmLabel] = accountActions[button.dataset.accountAction];
    accountDialogTitle.textContent = title;
    accountDialogText.textContent = description;
    cancelAccountAction.hidden = false;
    confirmAccountAction.textContent = confirmLabel;
    confirmAccountAction.value = 'confirm';
    accountDialog.showModal();
    setAccountMenu(false);
    cancelAccountAction.focus();
  });
}

accountDialog.querySelector('form').addEventListener('submit', event => {
  if (event.submitter?.value !== 'confirm') return;

  // TODO: вызывать обработчик подтверждённого действия после подключения аккаунтов.
  event.preventDefault();
  accountDialogTitle.textContent = 'Демонстрационный режим';
  accountDialogText.textContent = 'Действие будет доступно после подключения аккаунтов.';
  confirmAccountAction.textContent = 'Понятно';
  confirmAccountAction.value = 'close';
  confirmAccountAction.focus();
  cancelAccountAction.hidden = true;
});

accountDialog.addEventListener('close', () => accountDialogTrigger?.focus());

// TODO: сохранять настройки через профиль текущего донора.
function bindDemoPreference(input, name, onChange = () => {}) {
  const key = 'demo.' + name;

  function restorePreference() {
    try {
      const saved = localStorage.getItem(key);
      input.checked = saved === null ? input.defaultChecked : saved === 'true';
    } catch {
      // Если браузер ограничивает хранилище, настройка действует до ухода со страницы.
    }
    onChange();
  }

  restorePreference();
  input.addEventListener('change', () => {
    try {
      localStorage.setItem(key, String(input.checked));
    } catch {
      // Изменение остаётся доступным в текущем документе.
    }
    onChange();
  });
  window.addEventListener('pageshow', event => {
    if (event.persisted) restorePreference();
  });
  window.addEventListener('storage', event => {
    if (event.key === key || event.key === null) restorePreference();
  });
}
