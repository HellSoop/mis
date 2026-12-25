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

const cancelProfile = byId('profile-cancel');
const saveProfile = profileForm.querySelector('button[type="submit"]');
cancelProfile.addEventListener('click', () => {
  profileStatus.textContent = '';
  closeProfileEditor();
});
profileForm.addEventListener('submit', async event => {
  event.preventDefault();
  if (saveProfile.disabled) return;
  const body = new FormData(profileForm);
  profileStatus.textContent = '';
  profileFields.disabled = editProfile.disabled = saveProfile.disabled = cancelProfile.disabled = true;
  try {
    if (await postProfile(profileForm.action, body)) {
      location.assign('/profile?saved=details');
      return;
    }
  } catch (error) {
    profileStatus.textContent = error.message;
  }
  profileFields.disabled = editProfile.disabled = saveProfile.disabled = cancelProfile.disabled = false;
});

bindGuideMode(byId('profile-guide-mode'), byId('profile-guide-status'));
