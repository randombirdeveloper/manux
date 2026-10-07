import { PollDomUtils } from './PollDomUtils.js';

export class PollCardView {
  static init() {
    const cards = document.querySelectorAll('[data-poll-card]');
    cards.forEach((card) => {
      const pollId = card.getAttribute('data-poll-id');
      const voteForm = card.querySelector('[data-poll-vote-form]');
      const resultsView = card.querySelector('[data-poll-results-view]');

      const toResultsBtn = card.querySelector('[data-action="toggle-to-results"]');
      const toVoteBtn = card.querySelector('[data-action="toggle-to-vote"]');

      if (toResultsBtn && voteForm && resultsView) {
        toResultsBtn.addEventListener('click', () => {
          voteForm.classList.add('hidden');
          resultsView.classList.remove('hidden');
        });
      }

      if (toVoteBtn && voteForm && resultsView) {
        toVoteBtn.addEventListener('click', () => {
          resultsView.classList.add('hidden');
          voteForm.classList.remove('hidden');
        });
      }

      if (voteForm) {
        voteForm.addEventListener('submit', (e) => PollCardView.handleVoteSubmit(e, card, pollId, voteForm, resultsView));
      }
    });
  }

  static async handleVoteSubmit(e, card, pollId, voteForm, resultsView) {
    e.preventDefault();
    const selected = [];
    voteForm.querySelectorAll('[data-poll-option-choice]:checked').forEach((inp) => {
      selected.push(parseInt(inp.value, 10));
    });

    if (!selected.length) {
      PollDomUtils.showAlert({ icon: 'warning', text: card.getAttribute('data-i18n-select-option') || '' });
      return;
    }

    const isMulti = card.getAttribute('data-is-multiple') === '1';
    const maxChoices = parseInt(card.getAttribute('data-max-choices'), 10) || 1;

    if (isMulti && selected.length > maxChoices) {
      PollDomUtils.showAlert({ icon: 'warning', text: card.getAttribute('data-i18n-too-many-options') || '' });
      return;
    }

    const token = PollDomUtils.getCsrfToken();
    const bodyPayload = isMulti || selected.length > 1
      ? { option_ids: selected }
      : { option_id: selected[0] };

    try {
      const voteUrl = card.getAttribute('data-vote-url') || window.__appConfig?.api?.pollVoteTemplate?.replace(':id', String(pollId)) || '';
      if (!voteUrl) return;
      const res = await fetch(voteUrl, {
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
        const err = await res.json().catch(() => ({}));
        PollDomUtils.showAlert({ icon: 'error', text: err.error || '' });
        return;
      }

      const pollUrl = card.getAttribute('data-poll-url') || window.__appConfig?.api?.pollShowTemplate?.replace(':id', String(pollId)) || '';
      if (!pollUrl) return;
      const fresh = await fetch(pollUrl, {
        headers: { 'Accept': 'application/json' },
      });

      if (fresh.ok) {
        const freshData = await fresh.json();
        const pData = freshData.data ? freshData.data.poll : freshData.poll;
        const optsData = freshData.data ? freshData.data.options : freshData.options;

        const totalVotesEl = card.querySelector('[data-poll-total-votes]');
        if (totalVotesEl && pData && pData.total_votes !== undefined) {
          totalVotesEl.textContent = `Total ${pData.total_votes} votes`;
        }

        if (Array.isArray(optsData)) {
          optsData.forEach((opt) => {
            const bar = card.querySelector(`[data-result-bar='${opt.id}']`);
            if (bar && opt.percentage !== null && opt.percentage !== undefined) {
              bar.style.width = `${opt.percentage}%`;
              const row = bar.closest('.poll-result-row');
              if (row) {
                const countSpan = row.querySelector('.font-mono');
                if (countSpan) {
                  countSpan.textContent = `${opt.percentage}% (${opt.votes_count})`;
                }
              }
            }
          });
        }

        if (voteForm && resultsView) {
          voteForm.classList.add('hidden');
          resultsView.classList.remove('hidden');
        }
        PollDomUtils.showToast(card.getAttribute('data-i18n-voted') || '');
      } else {
        window.location.reload();
      }
    } catch (netErr) {
      PollDomUtils.showAlert({ icon: 'error', text: card.getAttribute('data-i18n-network-error') || '' });
    }
  }
}
