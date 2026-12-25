const byId = id => document.getElementById(id);
const demo = JSON.parse(byId('demo').textContent);
const dialog = byId('panel-dialog');
const content = byId('body');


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
const accountForm = byId('account-action-form');
const accountFields = byId('account-fields');
const accountError = byId('account-action-error');
let accountDialogTrigger = null;

const accountActions = {
  email: {
    title: 'Сменить email?',
    description: 'Новый адрес будет использоваться для входа в аккаунт.',
    confirm: 'Сменить email',
    next: '/profile?saved=email'
  },
  password: {
    title: 'Сменить пароль?',
    description: 'После смены пароля потребуется снова войти на всех устройствах.',
    confirm: 'Сменить пароль',
    next: '/login?account=password'
  },
  logout: {
    title: 'Выйти из аккаунта?',
    description: 'Чтобы вернуться в личный кабинет, потребуется снова войти.',
    confirm: 'Выйти'
  },
  delete: {
    title: 'Удалить аккаунт?',
    description: 'Доступ к кабинету и личные данные будут удалены. История фактических сдач сохранится без данных профиля.',
    confirm: 'Удалить аккаунт',
    next: '/login?account=deleted'
  }
};

for (const button of document.querySelectorAll('[data-account-action]')) {
  button.addEventListener('click', () => {
    const action = button.dataset.accountAction;
    accountDialog.dataset.action = action;
    accountDialogTrigger = accountMenu.contains(button) ? menuToggle : button;
    const {title, description, confirm} = accountActions[action];
    accountDialogTitle.textContent = title;
    accountDialogText.textContent = description;
    confirmAccountAction.textContent = confirm;
    if (accountFields) {
      accountForm.reset();
      accountError.textContent = '';
      accountFields.hidden = accountFields.disabled = action === 'logout';
      for (const field of accountFields.querySelectorAll('[data-account-field]')) {
        field.hidden = !['current_password', action].includes(field.dataset.accountField);
        field.querySelector('input').disabled = field.hidden;
      }
    }
    accountDialog.showModal();
    setAccountMenu(false);
    cancelAccountAction.focus();
  });
}

cancelAccountAction.addEventListener('click', () => accountDialog.close());
accountForm.addEventListener('submit', async event => {
  event.preventDefault();
  const action = accountDialog.dataset.action;
  if (action === 'logout') {
    byId('logout-form').requestSubmit();
    return;
  }
  if (confirmAccountAction.disabled) return;
  const body = new FormData(accountForm);
  accountError.textContent = '';
  accountFields.disabled = cancelAccountAction.disabled = confirmAccountAction.disabled = true;
  try {
    if (await postProfile('/profile/' + action, body)) {
      location.assign(accountActions[action].next);
      return;
    }
  } catch (error) {
    accountError.textContent = error.message;
  }
  accountFields.disabled = cancelAccountAction.disabled = confirmAccountAction.disabled = false;
});

accountDialog.addEventListener('cancel', event => {
  if (confirmAccountAction.disabled) event.preventDefault();
});
accountDialog.addEventListener('close', () => {
  accountForm.reset();
  accountDialogTrigger?.focus();
});

async function postProfile(path, body) {
  const response = await fetch(path, {method: 'POST', body}).catch(() => null);
  if (response?.status === 401) {
    location.replace('/login?expired=1');
    return false;
  }
  if (response?.status === 403) {
    throw new Error('Форма устарела. Обновите страницу.');
  }
  if (response?.status === 422) {
    const result = await response.json();
    throw new Error(result.errors.join('\n'));
  }
  if (!response?.ok) {
    throw new Error('Не удалось сохранить изменения. Повторите попытку.');
  }
  return true;
}

function bindGuideMode(input, status, onChange = () => {}) {
  let saved = input.checked;
  onChange();
  input.addEventListener('change', async () => {
    status.textContent = '';
    input.disabled = true;
    const adaptive = input.checked;
    onChange();
    const data = new URLSearchParams({
      csrf: document.body.dataset.csrf,
      guide_adaptive: adaptive ? '1' : '0'
    });
    try {
      if (await postProfile('/profile/guide', data)) saved = adaptive;
    } catch (error) {
      status.textContent = error.message;
    } finally {
      input.checked = saved;
      input.disabled = false;
      onChange();
    }
  });
}

function bindBackToTop(anchor, focusTarget) {
  const backTop = byId('back-top');
  function updateBackButton() {
    backTop.inert = anchor.getBoundingClientRect().bottom > 0;
  }

  window.addEventListener('scroll', updateBackButton, { passive: true });
  window.addEventListener('resize', updateBackButton);
  updateBackButton();

  backTop.addEventListener('click', () => {
    focusTarget.focus({ preventScroll: true });
    window.scrollTo(0, 0);
    updateBackButton();
  });
}
