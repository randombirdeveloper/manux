import { PollDomUtils } from './PollDomUtils.js';

export class PollComposer {
  static init() {
    const composer = document.querySelector('[data-poll-composer]');
    if (!composer || composer.dataset.pollBound === '1') return;
    composer.dataset.pollBound = '1';

    const toggle = composer.querySelector('[data-poll-composer-toggle]');
    const fields = composer.querySelector('[data-poll-composer-fields]');
    const multiToggle = composer.querySelector('[data-poll-multi-toggle]');
    const maxChoicesWrap = composer.querySelector('[data-poll-max-choices-wrap]');
    const optionsList = composer.querySelector('[data-poll-options-list]');

    if (toggle && fields) {
      const syncState = () => {
        if (toggle.checked) {
          fields.classList.remove('hidden');
          composer.classList.add('is-active');
          toggle.setAttribute('aria-expanded', 'true');
        } else {
          fields.classList.add('hidden');
          composer.classList.remove('is-active');
          toggle.setAttribute('aria-expanded', 'false');
        }
      };
      toggle.addEventListener('change', syncState);
      syncState();
    }

    if (multiToggle && maxChoicesWrap) {
      const syncMulti = () => {
        if (multiToggle.checked) {
          maxChoicesWrap.classList.remove('hidden');
        } else {
          maxChoicesWrap.classList.add('hidden');
        }
      };
      multiToggle.addEventListener('change', syncMulti);
      syncMulti();
    }

    if (optionsList) {
      const firstInput = optionsList.querySelector('input');
      const placeholderTpl = firstInput ? firstInput.getAttribute('placeholder') : '';
      PollDomUtils.initDynamicOptionRows(optionsList, 'poll_options[]', placeholderTpl);
    }

    const threadForm = composer.closest('form');
    if (threadForm) {
      threadForm.addEventListener('submit', (e) => PollComposer.handleSubmit(e, composer, threadForm, toggle, multiToggle));
    }
  }

  static async handleSubmit(e, composer, threadForm, toggle, multiToggle) {
    if (!toggle || !toggle.checked) return;

    const qInput = composer.querySelector('[data-poll-question]');
    const question = qInput ? qInput.value.trim() : '';
    const optInputs = composer.querySelectorAll('[data-poll-option-input]');
    const options = [];
    const seen = new Set();
    let hasDuplicate = false;

    optInputs.forEach((inp) => {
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
      PollDomUtils.showAlert({ icon: 'warning', text: qInput?.placeholder || composer.dataset.i18nQuestionRequired || '' });
      return;
    }

    if (options.length < 2 || options.length > 10) {
      e.preventDefault();
      PollDomUtils.showAlert({ icon: 'warning', text: composer.dataset.i18nOptionsCount || '' });
      return;
    }

    if (hasDuplicate) {
      e.preventDefault();
      PollDomUtils.showAlert({ icon: 'warning', text: composer.dataset.i18nDuplicateOptions || '' });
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
    const token = PollDomUtils.getCsrfToken();
    if (token) headers['X-CSRF-TOKEN'] = token;

    try {
      const res = await fetch(threadForm.action, {
        method: 'POST',
        body: formData,
        headers: headers,
      });

      if (!res.ok) {
        const errData = await res.json().catch(() => ({}));
        PollDomUtils.showAlert({ icon: 'error', text: errData.error || '' });
        return;
      }

      const threadResult = await res.json();
      const threadId = threadResult.thread_id;
      const redirectUrl = threadResult.redirect_url || (threadResult.thread_url || '');

      try {
        const pollEndpointTpl = composer.getAttribute('data-poll-create-template') || window.__appConfig?.api?.threadPollTemplate || '';
        const pollUrl = pollEndpointTpl ? pollEndpointTpl.replace(':id', String(threadId)) : '';
        if (!pollUrl) return;
        const pollRes = await fetch(pollUrl, {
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
          sessionStorage.setItem(`poll_draft_${threadId}`, JSON.stringify(pollPayload));
          const delim = redirectUrl.includes('?') ? '&' : '?';
          window.location.href = `${redirectUrl}${delim}poll_retry=1`;
        }
      } catch (pollErr) {
        sessionStorage.setItem(`poll_draft_${threadId}`, JSON.stringify(pollPayload));
        const delim = redirectUrl.includes('?') ? '&' : '?';
        window.location.href = `${redirectUrl}${delim}poll_retry=1`;
      }
    } catch (fetchErr) {
      PollDomUtils.showAlert({ icon: 'error', text: composer.dataset.i18nNetworkError || '' });
    }
  }
}
