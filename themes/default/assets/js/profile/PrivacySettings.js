export class PrivacySettings {
  constructor(showToast) {
    this.showToast = showToast;
  }

  setup(root) {
    const privacyForm = root.querySelector ? root.querySelector('#profile-privacy-form') : document.getElementById('profile-privacy-form');
    if (privacyForm && privacyForm.dataset.bound !== '1') {
      privacyForm.dataset.bound = '1';
      privacyForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(privacyForm);
        const payload = {
          dm_privacy: formData.get('dm_privacy'),
          birthday_visibility: formData.get('birthday_visibility'),
          friends_visibility: formData.get('friends_visibility'),
          show_profile_visitors: formData.get('show_profile_visitors') ? 1 : 0,
        };

        const birthdayVal = formData.get('birthday');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        try {
          const submitBtn = privacyForm.querySelector('button[type="submit"]');
          if (submitBtn) submitBtn.disabled = true;

          const privacyEndpoint = privacyForm.getAttribute('action') || window.__appConfig?.api?.socialPrivacy || '';
          if (!privacyEndpoint) return;
          const res = await fetch(privacyEndpoint, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-Token': csrfToken,
            },
            body: JSON.stringify(payload),
          });

          if (birthdayVal !== null) {
            const birthdayEndpoint = privacyForm.dataset.birthdayEndpoint || window.__appConfig?.api?.socialBirthday || '';
            if (birthdayEndpoint) {
              await fetch(birthdayEndpoint, {
                method: 'POST',
                headers: {
                  'Content-Type': 'application/json',
                  'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({ birthday: birthdayVal }),
              }).catch(() => {});
            }
          }

          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) {
            this.showToast(data.message || '', 'success');
          } else {
            this.showToast(data.error || data.message || '', 'error');
          }
          if (submitBtn) submitBtn.disabled = false;
        } catch (err) {
          this.showToast(privacyForm.dataset.errorText || '', 'error');
          const submitBtn = privacyForm.querySelector('button[type="submit"]');
          if (submitBtn) submitBtn.disabled = false;
        }
      });
    }
  }
}
