import { PollDomUtils } from './PollDomUtils.js';
import { PollActionHandler } from './PollActionHandler.js';

export class PollModal {
  static init() {
    const modal = document.querySelector('[data-poll-modal]');
    if (!modal || modal.dataset.pollBound === '1') return;
    modal.dataset.pollBound = '1';

    let lastFocusedElement = null;
    let initialFormState = '';

    const form = modal.querySelector('[data-poll-manage-form]');
    const idInput = modal.querySelector('[data-poll-modal-id]');
    const qInput = modal.querySelector('[data-poll-modal-question]');
    const optionsContainer = modal.querySelector('[data-poll-modal-options-list]');
    const multiToggle = modal.querySelector('[data-poll-modal-multi-toggle]');
    const maxChoicesWrap = modal.querySelector('[data-poll-modal-max-choices-wrap]');
    const maxChoicesInput = modal.querySelector('[data-poll-modal-max-choices]');
    const anonCheck = modal.querySelector('[data-poll-modal-anon]');
    const revoteCheck = modal.querySelector('[data-poll-modal-revote]');
    const visSelect = modal.querySelector('[data-poll-modal-visibility]');
    const expiresInput = modal.querySelector('[data-poll-modal-expires]');

    if (optionsContainer) {
      const firstInput = optionsContainer.querySelector('input');
      const placeholderTpl = firstInput ? firstInput.getAttribute('placeholder') : '';
      PollDomUtils.initDynamicOptionRows(optionsContainer, 'options[]', placeholderTpl);
    }

    if (multiToggle && maxChoicesWrap) {
      multiToggle.addEventListener('change', () => {
        if (multiToggle.checked) {
          maxChoicesWrap.classList.remove('hidden');
        } else {
          maxChoicesWrap.classList.add('hidden');
        }
      });
    }

    const captureState = () => {
      if (!form) return '';
      const data = new FormData(form);
      const entries = [];
      data.forEach((v, k) => { entries.push(`${k}=${v}`); });
      return entries.join('&');
    };

    const isDirty = () => captureState() !== initialFormState;

    const openModal = (mode, pollData) => {
      lastFocusedElement = document.activeElement;
      modal.classList.remove('hidden');

      if (form) form.reset();
      if (idInput) idInput.value = '';

      if (mode === 'edit' && pollData) {
        if (idInput) idInput.value = pollData.id || '';
        if (qInput) qInput.value = pollData.question || '';
        if (multiToggle) multiToggle.checked = Boolean(pollData.is_multiple_choice);
        if (maxChoicesInput) maxChoicesInput.value = pollData.max_choices || 1;
        if (maxChoicesWrap) {
          if (pollData.is_multiple_choice) maxChoicesWrap.classList.remove('hidden');
          else maxChoicesWrap.classList.add('hidden');
        }
        if (anonCheck) anonCheck.checked = Boolean(pollData.is_anonymous);
        if (revoteCheck) revoteCheck.checked = Boolean(pollData.allow_revote);
        if (visSelect) visSelect.value = pollData.results_visibility || 'always';
        if (expiresInput && pollData.expires_at) {
          expiresInput.value = pollData.expires_at.replace(' ', 'T').substring(0, 16);
        }

        if (optionsContainer && Array.isArray(pollData.options)) {
          optionsContainer.innerHTML = '';
          const placeholderTpl = ':number';
          pollData.options.forEach((opt) => {
            const safeOpt = String(opt.option_text || '')
              .replace(/&/g, '&amp;')
              .replace(/</g, '&lt;')
              .replace(/>/g, '&gt;')
              .replace(/"/g, '&quot;')
              .replace(/'/g, '&#39;');
            const row = document.createElement('div');
            row.className = 'poll-option-row flex items-center gap-2';
            row.setAttribute('data-option-row', '');
            row.innerHTML = `
              <span class='poll-option-handle text-muted cursor-grab text-xs' aria-hidden='true'><i class='fa-solid fa-grip-vertical'></i></span>
              <input type='text' name='options[]' required maxlength='120' value='${safeOpt}' class='form-input flex-1 text-sm' data-poll-modal-option-input />
              <div class='flex items-center gap-1'>
                <button type='button' class='btn btn--ghost btn--xs p-1 text-muted hover:text-main' data-action='move-up'><i class='fa-solid fa-chevron-up text-xs'></i></button>
                <button type='button' class='btn btn--ghost btn--xs p-1 text-muted hover:text-main' data-action='move-down'><i class='fa-solid fa-chevron-down text-xs'></i></button>
                <button type='button' class='btn btn--ghost btn--xs p-1 text-rose-400 hover:text-rose-500' data-action='remove'><i class='fa-solid fa-xmark text-xs'></i></button>
              </div>`;
            optionsContainer.appendChild(row);
          });
          PollDomUtils.initDynamicOptionRows(optionsContainer, 'options[]', placeholderTpl);
        }
      }

      initialFormState = captureState();
      if (qInput) {
        setTimeout(() => { qInput.focus(); }, 50);
      }
    };

    const closeModal = async () => {
      if (isDirty()) {
        const title = modal.getAttribute('data-discard-title') || '';
        const text = modal.getAttribute('data-discard-text') || '';
        const res = await PollDomUtils.showAlert({
          title: title,
          text: text,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#e11d48',
          confirmButtonText: modal.getAttribute('data-discard-confirm') || '',
          cancelButtonText: modal.getAttribute('data-discard-cancel') || '',
        });
        if (!res.isConfirmed) return;
      }

      modal.classList.add('hidden');
      if (lastFocusedElement) {
        lastFocusedElement.focus();
      }
    };

    modal.querySelectorAll('[data-action="close-modal"]').forEach((btn) => {
      btn.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
        closeModal();
      }
      if (e.key === 'Tab' && !modal.classList.contains('hidden')) {
        const focusables = modal.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
        if (!focusables.length) return;
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    });

    document.querySelectorAll('[data-poll-trigger]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const trigger = btn.getAttribute('data-poll-trigger');
        const threadId = btn.getAttribute('data-thread-id') || modal.getAttribute('data-thread-id');

        if (trigger === 'create') {
          openModal('create', null);
        } else if (trigger === 'edit') {
          try {
            const pollTpl = modal?.getAttribute('data-poll-fetch-template') || window.__appConfig?.api?.threadPollTemplate || '';
            const fetchUrl = pollTpl ? pollTpl.replace(':id', String(threadId)) : '';
            if (!fetchUrl) return;
            const res = await fetch(fetchUrl, {
              headers: { 'Accept': 'application/json' },
            });
            if (res.ok) {
              const data = await res.json();
              const p = data.data ? data.data.poll : data.poll;
              const opts = data.data ? data.data.options : data.options;
              openModal('edit', {
                id: p.id,
                question: p.question,
                is_multiple_choice: p.is_multiple_choice,
                max_choices: p.max_choices,
                is_anonymous: p.is_anonymous,
                allow_revote: p.allow_revote,
                results_visibility: p.results_visibility,
                expires_at: p.expires_at,
                options: opts,
              });
            } else {
              PollDomUtils.showAlert({ icon: 'error', text: modal.getAttribute('data-i18n-load-failed') || '' });
            }
          } catch (err) {
            PollDomUtils.showAlert({ icon: 'error', text: modal.getAttribute('data-i18n-network-error') || '' });
          }
        } else if (trigger === 'close') {
          await PollActionHandler.handleClose(threadId, btn);
        } else if (trigger === 'reopen') {
          await PollActionHandler.handleReopen(threadId, btn);
        } else if (trigger === 'delete') {
          await PollActionHandler.handleDelete(threadId, btn);
        }
      });
    });

    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const threadId = modal.getAttribute('data-thread-id');
        const pollId = idInput ? idInput.value : '';
        const isEdit = Boolean(pollId);

        const question = qInput ? qInput.value.trim() : '';
        const optInputs = modal.querySelectorAll('[data-poll-modal-option-input]');
        const options = [];
        const seen = new Set();
        let hasDuplicate = false;

        optInputs.forEach((inp) => {
          const val = inp.value.trim();
          if (val) {
            const lower = val.toLowerCase();
            if (seen.has(lower)) hasDuplicate = true;
            seen.add(lower);
            options.push(val);
          }
        });

        if (question.length < 3 || question.length > 255) {
          if (qInput) qInput.focus();
          PollDomUtils.showAlert({ icon: 'warning', text: modal.getAttribute('data-i18n-invalid-question') || '' });
          return;
        }

        if (options.length < 2 || options.length > 10) {
          PollDomUtils.showAlert({ icon: 'warning', text: modal.getAttribute('data-i18n-options-count') || '' });
          return;
        }

        if (hasDuplicate) {
          PollDomUtils.showAlert({ icon: 'warning', text: modal.getAttribute('data-i18n-duplicate-options') || '' });
          return;
        }

        const multi = multiToggle ? multiToggle.checked : false;
        const maxVal = multi && maxChoicesInput ? parseInt(maxChoicesInput.value, 10) || 1 : 1;

        const payload = {
          question: question,
          options: options,
          is_multiple_choice: multi,
          max_choices: maxVal,
          is_anonymous: anonCheck ? anonCheck.checked : false,
          allow_revote: revoteCheck ? revoteCheck.checked : false,
          results_visibility: visSelect ? visSelect.value : 'always',
          expires_at: expiresInput && expiresInput.value ? expiresInput.value : null,
        };

        const token = PollDomUtils.getCsrfToken();
        const pollSaveTpl = modal?.getAttribute('data-poll-save-template') || window.__appConfig?.api?.threadPollTemplate || '';
        const url = pollSaveTpl ? pollSaveTpl.replace(':id', String(threadId)) : '';
        if (!url) return;
        const method = isEdit ? 'PATCH' : 'POST';

        try {
          const res = await fetch(url, {
            method: method,
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': token,
              'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
          });

          if (res.ok) {
            initialFormState = captureState();
            sessionStorage.removeItem(`poll_draft_${threadId}`);
            window.location.reload();
          } else {
            const err = await res.json().catch(() => ({}));
            PollDomUtils.showAlert({ icon: 'error', text: err.error || '' });
          }
        } catch (netErr) {
          PollDomUtils.showAlert({ icon: 'error', text: modal.getAttribute('data-i18n-network-error') || '' });
        }
      });
    }

    const currentThreadId = modal.getAttribute('data-thread-id');
    if (currentThreadId) {
      const draftKey = `poll_draft_${currentThreadId}`;
      const rawDraft = sessionStorage.getItem(draftKey);
      if (rawDraft) {
        try {
          const draftData = JSON.parse(rawDraft);
          openModal('create', draftData);
          PollDomUtils.showToast('Draft recovered', 'info');
        } catch (e) {
          sessionStorage.removeItem(draftKey);
        }
      }
    }
  }
}
