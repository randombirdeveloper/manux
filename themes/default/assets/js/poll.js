(function () {
  'use strict';

  function showAlert(options) {
    if (window.Swal && typeof window.Swal.fire === 'function') {
      return window.Swal.fire(options);
    }
    return Promise.resolve({ isConfirmed: true });
  }

  function showToast(message, icon) {
    if (window.Swal && typeof window.Swal.fire === 'function') {
      return window.Swal.fire({
        toast: true,
        position: 'top-end',
        icon: icon || 'success',
        title: message,
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
      });
    }
  }

  function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) {
      return meta.getAttribute('content') || '';
    }
    const input = document.querySelector('input[name="_token"], input[name="csrf_token"]');
    return input ? input.value : '';
  }

  function initDynamicOptionRows(container, inputName, placeholderTemplate) {
    if (!container) return;

    function updateRowLimits() {
      const rows = container.querySelectorAll('[data-option-row]');
      const count = rows.length;
      const addBtn = container.parentElement ? container.parentElement.querySelector('[data-action="add-option"]') : null;

      if (addBtn) {
        if (count >= 10) {
          addBtn.classList.add('hidden');
        } else {
          addBtn.classList.remove('hidden');
        }
      }

      rows.forEach(function (row, idx) {
        const removeBtn = row.querySelector('[data-action="remove"]');
        const moveUpBtn = row.querySelector('[data-action="move-up"]');
        const moveDownBtn = row.querySelector('[data-action="move-down"]');

        if (removeBtn) {
          if (count <= 2) {
            removeBtn.setAttribute('disabled', 'disabled');
            removeBtn.classList.add('opacity-40', 'pointer-events-none');
          } else {
            removeBtn.removeAttribute('disabled');
            removeBtn.classList.remove('opacity-40', 'pointer-events-none');
          }
        }

        if (moveUpBtn) {
          if (idx === 0) {
            moveUpBtn.setAttribute('disabled', 'disabled');
            moveUpBtn.classList.add('opacity-40', 'pointer-events-none');
          } else {
            moveUpBtn.removeAttribute('disabled');
            moveUpBtn.classList.remove('opacity-40', 'pointer-events-none');
          }
        }

        if (moveDownBtn) {
          if (idx === count - 1) {
            moveDownBtn.setAttribute('disabled', 'disabled');
            moveDownBtn.classList.add('opacity-40', 'pointer-events-none');
          } else {
            moveDownBtn.removeAttribute('disabled');
            moveDownBtn.classList.remove('opacity-40', 'pointer-events-none');
          }
        }

        const indexBadge = row.querySelector('[data-poll-row-index]');
        if (indexBadge) {
          indexBadge.textContent = String(idx + 1);
        }

        const input = row.querySelector('input');
        if (input && placeholderTemplate) {
          input.placeholder = placeholderTemplate.replace(':number', String(idx + 1));
        }
      });

      const rootComponent = container.closest('[data-poll-composer], [data-poll-modal]');
      if (rootComponent) {
        const counter = rootComponent.querySelector('[data-poll-counter]');
        if (counter) {
          counter.textContent = count + ' / 10';
        }
      }
    }

    container.addEventListener('click', function (e) {
      const btn = e.target.closest('button[data-action]');
      if (!btn) return;
      const action = btn.getAttribute('data-action');
      const row = btn.closest('[data-option-row]');
      if (!row) return;

      if (action === 'remove') {
        const rows = container.querySelectorAll('[data-option-row]');
        if (rows.length > 2) {
          row.remove();
          updateRowLimits();
        }
      } else if (action === 'move-up') {
        const prev = row.previousElementSibling;
        if (prev && prev.hasAttribute('data-option-row')) {
          container.insertBefore(row, prev);
          updateRowLimits();
          btn.focus();
        }
      } else if (action === 'move-down') {
        const next = row.nextElementSibling;
        if (next && next.hasAttribute('data-option-row')) {
          container.insertBefore(next, row);
          updateRowLimits();
          btn.focus();
        }
      }
    });

    const parent = container.parentElement;
    if (parent) {
      const addBtn = parent.querySelector('[data-action="add-option"]');
      if (addBtn) {
        addBtn.addEventListener('click', function () {
          const rows = container.querySelectorAll('[data-option-row]');
          if (rows.length >= 10) return;

          const clone = rows[0].cloneNode(true);
          const input = clone.querySelector('input');
          if (input) {
            input.value = '';
            input.name = inputName;
          }
          container.appendChild(clone);
          updateRowLimits();
          if (input) {
            input.focus();
          }
        });
      }
    }

    updateRowLimits();
  }

  function initPollComposer() {
    const composer = document.querySelector('[data-poll-composer]');
    if (!composer) return;

    const toggle = composer.querySelector('[data-poll-composer-toggle]');
    const fields = composer.querySelector('[data-poll-composer-fields]');
    const multiToggle = composer.querySelector('[data-poll-multi-toggle]');
    const maxChoicesWrap = composer.querySelector('[data-poll-max-choices-wrap]');
    const optionsList = composer.querySelector('[data-poll-options-list]');

    if (toggle && fields) {
      function syncState() {
        if (toggle.checked) {
          fields.classList.remove('hidden');
          composer.classList.add('is-active');
          toggle.setAttribute('aria-expanded', 'true');
        } else {
          fields.classList.add('hidden');
          composer.classList.remove('is-active');
          toggle.setAttribute('aria-expanded', 'false');
        }
      }
      toggle.addEventListener('change', syncState);
      syncState();
    }

    if (multiToggle && maxChoicesWrap) {
      function syncMulti() {
        if (multiToggle.checked) {
          maxChoicesWrap.classList.remove('hidden');
        } else {
          maxChoicesWrap.classList.add('hidden');
        }
      }
      multiToggle.addEventListener('change', syncMulti);
      syncMulti();
    }

    if (optionsList) {
      const firstInput = optionsList.querySelector('input');
      const placeholderTpl = firstInput ? firstInput.getAttribute('placeholder') : '';
      initDynamicOptionRows(optionsList, 'poll_options[]', placeholderTpl);
    }

    const threadForm = composer.closest('form');
    if (threadForm) {
      threadForm.addEventListener('submit', async function (e) {
        if (!toggle || !toggle.checked) return;

        const qInput = composer.querySelector('[data-poll-question]');
        const question = qInput ? qInput.value.trim() : '';
        const optInputs = composer.querySelectorAll('[data-poll-option-input]');
        const options = [];
        const seen = new Set();
        let hasDuplicate = false;

        optInputs.forEach(function (inp) {
          const val = inp.value.trim();
          if (val) {
            const lower = val.toLowerCase();
            if (seen.has(lower)) {
              hasDuplicate = true;
            }
            seen.add(lower);
            options.push(val);
          }
        });

        if (question.length < 3 || question.length > 255) {
          e.preventDefault();
          if (qInput) qInput.focus();
          showAlert({ icon: 'warning', text: qInput.placeholder || composer.dataset.i18nQuestionRequired || '' });
          return;
        }

        if (options.length < 2 || options.length > 10) {
          e.preventDefault();
          showAlert({ icon: 'warning', text: composer.dataset.i18nOptionsCount || '' });
          return;
        }

        if (hasDuplicate) {
          e.preventDefault();
          showAlert({ icon: 'warning', text: composer.dataset.i18nDuplicateOptions || '' });
          return;
        }

        e.preventDefault();

        const multi = multiToggle ? multiToggle.checked : false;
        const maxC = composer.querySelector('[data-poll-max-choices]');
        const maxVal = multi && maxC ? parseInt(maxC.value, 10) || 1 : 1;
        const anon = composer.querySelector('[data-poll-anon]');
        const revote = composer.querySelector('[data-poll-revote]');
        const vis = composer.querySelector('[data-poll-visibility]');
        const expires = composer.querySelector('[data-poll-expires]');

        const pollPayload = {
          question: question,
          options: options,
          is_multiple_choice: multi,
          max_choices: maxVal,
          is_anonymous: anon ? anon.checked : false,
          allow_revote: revote ? revote.checked : false,
          results_visibility: vis ? vis.value : 'always',
          expires_at: expires && expires.value ? expires.value : null,
        };

        const formData = new FormData(threadForm);
        const headers = {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        };
        const token = getCsrfToken();
        if (token) headers['X-CSRF-TOKEN'] = token;

        try {
          const res = await fetch(threadForm.action, {
            method: 'POST',
            body: formData,
            headers: headers,
          });

          if (!res.ok) {
            const errData = await res.json().catch(function () { return {}; });
            showAlert({ icon: 'error', text: errData.error || '' });
            return;
          }

          const threadResult = await res.json();
          const threadId = threadResult.thread_id;
          const redirectUrl = threadResult.redirect_url || (threadResult.thread_url || '');

          try {
            const pollRes = await fetch('/api/v1/threads/' + threadId + '/poll', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
              },
              body: JSON.stringify(pollPayload),
            });

            if (pollRes.ok) {
              window.location.href = redirectUrl;
            } else {
              sessionStorage.setItem('poll_draft_' + threadId, JSON.stringify(pollPayload));
              const delim = redirectUrl.includes('?') ? '&' : '?';
              window.location.href = redirectUrl + delim + 'poll_retry=1';
            }
          } catch (pollErr) {
            sessionStorage.setItem('poll_draft_' + threadId, JSON.stringify(pollPayload));
            const delim = redirectUrl.includes('?') ? '&' : '?';
            window.location.href = redirectUrl + delim + 'poll_retry=1';
          }
        } catch (fetchErr) {
          showAlert({ icon: 'error', text: composer.dataset.i18nNetworkError || '' });
        }
      });
    }
  }

  function initPollModal() {
    const modal = document.querySelector('[data-poll-modal]');
    if (!modal) return;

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
      initDynamicOptionRows(optionsContainer, 'options[]', placeholderTpl);
    }

    if (multiToggle && maxChoicesWrap) {
      multiToggle.addEventListener('change', function () {
        if (multiToggle.checked) {
          maxChoicesWrap.classList.remove('hidden');
        } else {
          maxChoicesWrap.classList.add('hidden');
        }
      });
    }

    function captureState() {
      if (!form) return '';
      const data = new FormData(form);
      const entries = [];
      data.forEach(function (v, k) { entries.push(k + '=' + v); });
      return entries.join('&');
    }

    function isDirty() {
      return captureState() !== initialFormState;
    }

    function openModal(mode, pollData) {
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
          pollData.options.forEach(function (opt) {
            const row = document.createElement('div');
            row.className = 'poll-option-row flex items-center gap-2';
            row.setAttribute('data-option-row', '');
            row.innerHTML = `
              <span class='poll-option-handle text-muted cursor-grab text-xs' aria-hidden='true'><i class='fa-solid fa-grip-vertical'></i></span>
              <input type='text' name='options[]' required maxlength='120' value='${(opt.option_text || '').replace(/'/g, '&#39;')}' class='form-input flex-1 text-sm' data-poll-modal-option-input />
              <div class='flex items-center gap-1'>
                <button type='button' class='btn btn--ghost btn--xs p-1 text-muted hover:text-main' data-action='move-up'><i class='fa-solid fa-chevron-up text-xs'></i></button>
                <button type='button' class='btn btn--ghost btn--xs p-1 text-muted hover:text-main' data-action='move-down'><i class='fa-solid fa-chevron-down text-xs'></i></button>
                <button type='button' class='btn btn--ghost btn--xs p-1 text-rose-400 hover:text-rose-500' data-action='remove'><i class='fa-solid fa-xmark text-xs'></i></button>
              </div>`;
            optionsContainer.appendChild(row);
          });
          initDynamicOptionRows(optionsContainer, 'options[]', placeholderTpl);
        }
      }

      initialFormState = captureState();
      if (qInput) {
        setTimeout(function () { qInput.focus(); }, 50);
      }
    }

    async function closeModal() {
      if (isDirty()) {
        const title = modal.getAttribute('data-discard-title') || '';
        const text = modal.getAttribute('data-discard-text') || '';
        const res = await showAlert({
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
    }

    modal.querySelectorAll('[data-action="close-modal"]').forEach(function (btn) {
      btn.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', function (e) {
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

    document.querySelectorAll('[data-poll-trigger]').forEach(function (btn) {
      btn.addEventListener('click', async function () {
        const trigger = btn.getAttribute('data-poll-trigger');
        const threadId = btn.getAttribute('data-thread-id') || modal.getAttribute('data-thread-id');

        if (trigger === 'create') {
          openModal('create', null);
        } else if (trigger === 'edit') {
          try {
            const res = await fetch('/api/v1/threads/' + threadId + '/poll', {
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
              showAlert({ icon: 'error', text: modal.getAttribute('data-i18n-load-failed') || '' });
            }
          } catch (err) {
            showAlert({ icon: 'error', text: modal.getAttribute('data-i18n-network-error') || '' });
          }
        } else if (trigger === 'close') {
          const swalTitle = btn.getAttribute('data-swal-title') || '';
          const swalText = btn.getAttribute('data-swal-text') || '';
          const confirmBtn = btn.getAttribute('data-swal-confirm-btn') || '';
          const cancelBtn = btn.getAttribute('data-swal-cancel-btn') || '';

          const conf = await showAlert({
            title: swalTitle,
            text: swalText,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: confirmBtn,
            cancelButtonText: cancelBtn,
          });
          if (!conf.isConfirmed) return;

          const token = getCsrfToken();
          const res = await fetch('/api/v1/threads/' + threadId + '/poll/close', {
            method: 'POST',
            headers: {
              'Accept': 'application/json',
              'X-CSRF-TOKEN': token,
              'X-Requested-With': 'XMLHttpRequest',
            },
          });
          if (res.ok) {
            window.location.reload();
          } else {
            const err = await res.json().catch(function () { return {}; });
            showAlert({ icon: 'error', text: err.error || '' });
          }
        } else if (trigger === 'reopen') {
          let newExpires = null;
          const conf = await showAlert({
            title: btn.getAttribute('data-swal-title') || '',
            html: '<input type="datetime-local" id="swalReopenExpires" class="swal2-input">',
            showCancelButton: true,
            confirmButtonText: btn.getAttribute('data-swal-confirm-btn') || '',
            preConfirm: function () {
              const el = document.getElementById('swalReopenExpires');
              return el ? el.value : null;
            },
          });
          if (!conf.isConfirmed) return;
          newExpires = conf.value;

          const token = getCsrfToken();
          const res = await fetch('/api/v1/threads/' + threadId + '/poll/reopen', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': token,
              'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ expires_at: newExpires }),
          });
          if (res.ok) {
            window.location.reload();
          } else {
            const err = await res.json().catch(function () { return {}; });
            showAlert({ icon: 'error', text: err.error || '' });
          }
        } else if (trigger === 'delete') {
          const swalTitle = btn.getAttribute('data-swal-title') || '';
          const swalText = btn.getAttribute('data-swal-text') || '';
          const confirmBtn = btn.getAttribute('data-swal-confirm-btn') || '';
          const cancelBtn = btn.getAttribute('data-swal-cancel-btn') || '';

          const conf = await showAlert({
            title: swalTitle,
            text: swalText,
            icon: 'error',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: confirmBtn,
            cancelButtonText: cancelBtn,
          });
          if (!conf.isConfirmed) return;

          const token = getCsrfToken();
          const res = await fetch('/api/v1/threads/' + threadId + '/poll', {
            method: 'DELETE',
            headers: {
              'Accept': 'application/json',
              'X-CSRF-TOKEN': token,
              'X-Requested-With': 'XMLHttpRequest',
            },
          });
          if (res.ok) {
            window.location.reload();
          } else {
            const err = await res.json().catch(function () { return {}; });
            showAlert({ icon: 'error', text: err.error || '' });
          }
        }
      });
    });

    if (form) {
      form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const threadId = modal.getAttribute('data-thread-id');
        const pollId = idInput ? idInput.value : '';
        const isEdit = Boolean(pollId);

        const question = qInput ? qInput.value.trim() : '';
        const optInputs = modal.querySelectorAll('[data-poll-modal-option-input]');
        const options = [];
        const seen = new Set();
        let hasDuplicate = false;

        optInputs.forEach(function (inp) {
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
          showAlert({ icon: 'warning', text: modal.getAttribute('data-i18n-invalid-question') || '' });
          return;
        }

        if (options.length < 2 || options.length > 10) {
          showAlert({ icon: 'warning', text: modal.getAttribute('data-i18n-options-count') || '' });
          return;
        }

        if (hasDuplicate) {
          showAlert({ icon: 'warning', text: modal.getAttribute('data-i18n-duplicate-options') || '' });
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

        const token = getCsrfToken();
        const url = '/api/v1/threads/' + threadId + '/poll';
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
            sessionStorage.removeItem('poll_draft_' + threadId);
            window.location.reload();
          } else {
            const err = await res.json().catch(function () { return {}; });
            showAlert({ icon: 'error', text: err.error || '' });
          }
        } catch (netErr) {
          showAlert({ icon: 'error', text: modal.getAttribute('data-i18n-network-error') || '' });
        }
      });
    }

    const currentThreadId = modal.getAttribute('data-thread-id');
    if (currentThreadId) {
      const draftKey = 'poll_draft_' + currentThreadId;
      const rawDraft = sessionStorage.getItem(draftKey);
      if (rawDraft) {
        try {
          const draftData = JSON.parse(rawDraft);
          openModal('create', draftData);
          showToast('Draft recovered', 'info');
        } catch (e) {
          sessionStorage.removeItem(draftKey);
        }
      }
    }
  }

  function initPollCards() {
    const cards = document.querySelectorAll('[data-poll-card]');
    cards.forEach(function (card) {
      const pollId = card.getAttribute('data-poll-id');
      const voteForm = card.querySelector('[data-poll-vote-form]');
      const resultsView = card.querySelector('[data-poll-results-view]');

      const toResultsBtn = card.querySelector('[data-action="toggle-to-results"]');
      const toVoteBtn = card.querySelector('[data-action="toggle-to-vote"]');

      if (toResultsBtn && voteForm && resultsView) {
        toResultsBtn.addEventListener('click', function () {
          voteForm.classList.add('hidden');
          resultsView.classList.remove('hidden');
        });
      }

      if (toVoteBtn && voteForm && resultsView) {
        toVoteBtn.addEventListener('click', function () {
          resultsView.classList.add('hidden');
          voteForm.classList.remove('hidden');
        });
      }

      if (voteForm) {
        voteForm.addEventListener('submit', async function (e) {
          e.preventDefault();
          const selected = [];
          voteForm.querySelectorAll('[data-poll-option-choice]:checked').forEach(function (inp) {
            selected.push(parseInt(inp.value, 10));
          });

          if (!selected.length) {
            showAlert({ icon: 'warning', text: card.getAttribute('data-i18n-select-option') || '' });
            return;
          }

          const isMulti = card.getAttribute('data-is-multiple') === '1';
          const maxChoices = parseInt(card.getAttribute('data-max-choices'), 10) || 1;

          if (isMulti && selected.length > maxChoices) {
            showAlert({ icon: 'warning', text: card.getAttribute('data-i18n-too-many-options') || '' });
            return;
          }

          const token = getCsrfToken();
          const bodyPayload = isMulti || selected.length > 1
            ? { option_ids: selected }
            : { option_id: selected[0] };

          try {
            const res = await fetch('/api/v1/polls/' + pollId + '/vote', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
              },
              body: JSON.stringify(bodyPayload),
            });

            if (!res.ok) {
              const err = await res.json().catch(function () { return {}; });
              showAlert({ icon: 'error', text: err.error || '' });
              return;
            }

            const fresh = await fetch('/api/v1/polls/' + pollId, {
              headers: { 'Accept': 'application/json' },
            });

            if (fresh.ok) {
              const freshData = await fresh.json();
              const pData = freshData.data ? freshData.data.poll : freshData.poll;
              const optsData = freshData.data ? freshData.data.options : freshData.options;

              const totalVotesEl = card.querySelector('[data-poll-total-votes]');
              if (totalVotesEl && pData && pData.total_votes !== undefined) {
                totalVotesEl.textContent = 'Total ' + pData.total_votes + ' votes';
              }

              if (Array.isArray(optsData)) {
                optsData.forEach(function (opt) {
                  const bar = card.querySelector("[data-result-bar='" + opt.id + "']");
                  if (bar && opt.percentage !== null && opt.percentage !== undefined) {
                    bar.style.width = opt.percentage + '%';
                    const row = bar.closest('.poll-result-row');
                    if (row) {
                      const countSpan = row.querySelector('.font-mono');
                      if (countSpan) {
                        countSpan.textContent = opt.percentage + '% (' + opt.votes_count + ')';
                      }
                    }
                  }
                });
              }

              if (voteForm && resultsView) {
                voteForm.classList.add('hidden');
                resultsView.classList.remove('hidden');
              }
              showToast(card.getAttribute('data-i18n-voted') || '');
            } else {
              window.location.reload();
            }
          } catch (netErr) {
            showAlert({ icon: 'error', text: card.getAttribute('data-i18n-network-error') || '' });
          }
        });
      }
    });
  }

  window.PollPlugin = {
    initComposer: initPollComposer,
    initModal: initPollModal,
    initCards: initPollCards,
  };

  if (!window.__pollPluginInitialized) {
    window.__pollPluginInitialized = true;
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', function () {
        initPollComposer();
        initPollModal();
        initPollCards();
      });
    } else {
      initPollComposer();
      initPollModal();
      initPollCards();
    }
  }
})();
