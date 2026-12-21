const profileForm = byId('profile-form');
const profileFields = byId('profile-fields');
const editProfile = byId('profile-edit');
const editFooter = byId('profile-edit-footer');
const profileStatus = byId('profile-status');

function setProfileEditing(editing) {
  profileForm.toggleAttribute('data-editing', editing);
  editProfile.setAttribute('aria-pressed', String(editing));
  profileFields.disabled = !editing;
  editFooter.inert = !editing;
}

function closeProfileEditor() {
  profileForm.reset();
  setProfileEditing(false);
  editProfile.focus();
}

editProfile.addEventListener('click', () => {
  profileStatus.textContent = '';
  if (profileForm.hasAttribute('data-editing')) {
    closeProfileEditor();
    return;
  }
  setProfileEditing(true);
  profileForm.elements.namedItem('last_name').focus();
});

byId('profile-cancel').addEventListener('click', closeProfileEditor);
profileForm.addEventListener('submit', event => {
  event.preventDefault();
  // TODO: передавать проверенные значения серверу после подключения профиля.
  closeProfileEditor();
  profileStatus.textContent = 'Сохранение личных данных будет доступно после подключения аккаунтов.';
});

for (const input of document.querySelectorAll('[data-demo-preference]')) {
  bindDemoPreference(input, input.dataset.demoPreference);
}
