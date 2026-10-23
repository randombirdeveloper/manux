export class AvatarPickerModal {
  constructor(showToast) {
    this.showToast = showToast;
  }

  setup(root) {
    const avatarModal = root.querySelector ? root.querySelector('#profile-avatar-picker-modal') : document.getElementById('profile-avatar-picker-modal');
    const btnToggleAvatarModal = root.querySelector ? root.querySelector('#btn-toggle-avatar-modal') : document.getElementById('btn-toggle-avatar-modal');
    if (!avatarModal) return;

    const openAvatarModal = () => {
      avatarModal.querySelectorAll('img[data-src]:not([src])').forEach((img) => {
        img.src = img.dataset.src;
      });
      avatarModal.removeAttribute('inert');
      avatarModal.classList.remove('hidden');
      avatarModal.removeAttribute('hidden');
      avatarModal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('overflow-hidden');
    };

    const closeAvatarModal = () => {
      if (typeof document !== 'undefined' && document.activeElement && avatarModal.contains(document.activeElement)) {
        document.activeElement.blur();
      }
      if (btnToggleAvatarModal && typeof btnToggleAvatarModal.focus === 'function') {
        btnToggleAvatarModal.focus();
      }
      avatarModal.setAttribute('inert', '');
      avatarModal.setAttribute('aria-hidden', 'true');
      avatarModal.setAttribute('hidden', '');
      avatarModal.classList.add('hidden');
      document.body.classList.remove('overflow-hidden');
    };

    if (btnToggleAvatarModal && btnToggleAvatarModal.dataset.bound !== '1') {
      btnToggleAvatarModal.dataset.bound = '1';
      btnToggleAvatarModal.addEventListener('click', (e) => {
        e.preventDefault();
        openAvatarModal();
      });
    }

    if (avatarModal.dataset.bound !== '1') {
      avatarModal.dataset.bound = '1';
      avatarModal.querySelectorAll('[data-action="close-avatar-modal"]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
          e.preventDefault();
          closeAvatarModal();
        });
      });

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !avatarModal.classList.contains('hidden')) {
          closeAvatarModal();
        }
      });
    }
  }
}
