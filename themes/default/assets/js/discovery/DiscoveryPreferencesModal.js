export class DiscoveryPreferencesModal {
  constructor(controller) {
    this.controller = controller;
  }

  setup() {
    const openBtn = document.getElementById('feed-open-preferences-btn');
    const modal = document.getElementById('feed-preferences-modal');
    const form = document.getElementById('feed-preferences-form');
    const ratioInput = document.getElementById('feed-pref-ratio');
    const ratioVal = document.getElementById('feed-ratio-value');
    const ratioFill = document.getElementById('feed-ratio-fill') || modal?.querySelector('.feed-track-fill');
    const tickButtons = Array.from(modal?.querySelectorAll('.feed-slider-tick, .perf-slider-tick') || []);
    const resetBtn = document.getElementById('feed-reset-learning-btn');

    if (!modal) return;

    const updateSliderUI = (rawVal) => {
      const parsed = parseFloat(rawVal);
      if (isNaN(parsed)) return;
      const clamped = Math.max(0.10, Math.min(0.50, parsed));
      if (ratioInput && Math.abs(parseFloat(ratioInput.value) - clamped) > 0.001) {
        ratioInput.value = clamped.toFixed(2);
      }
      if (ratioVal) {
        ratioVal.textContent = this.controller.formatPercent(clamped);
      }
      if (ratioFill) {
        const fillPct = Math.max(0, Math.min(100, Math.round(((clamped - 0.10) / 0.40) * 10000) / 100));
        ratioFill.style.width = `${fillPct}%`;
      }
      tickButtons.forEach((btn) => {
        const tickVal = parseFloat(btn.getAttribute('data-ratio-val'));
        btn.classList.toggle('active', !isNaN(tickVal) && Math.abs(tickVal - clamped) < 0.01);
      });
    };

    updateSliderUI(ratioInput?.value || 0.30);

    const openModal = async () => {
      modal.removeAttribute('hidden');
      modal.setAttribute('aria-hidden', 'false');
      modal.querySelector('button, input, [tabindex]:not([tabindex="-1"])')?.focus();

      try {
        const prefEndpoint = this.controller.container?.getAttribute('data-preferences-endpoint')
          || window.__appConfig?.api?.userFeedPreferences
          || '/api/v1/user/feed-preferences';
        if (prefEndpoint) {
          const p = await this.controller.request(prefEndpoint);
          const ratio = typeof p.discovery_ratio === 'number' ? p.discovery_ratio : (ratioInput?.value || 0.30);
          updateSliderUI(ratio);
          const learnCheckbox = document.getElementById('feed-pref-learn');
          if (learnCheckbox && typeof p.learn_from_behavior !== 'undefined') {
            learnCheckbox.checked = Boolean(p.learn_from_behavior);
          }
        }
      } catch (e) {
        if (e?.name !== 'AbortError') this.controller.showError(e?.message);
      }
    };

    const closeModal = () => {
      modal.setAttribute('hidden', '');
      modal.setAttribute('aria-hidden', 'true');
      openBtn?.focus();
    };

    if (openBtn) openBtn.addEventListener('click', openModal, { signal: this.controller.lifecycleAbortController.signal });

    modal.querySelectorAll('[data-modal-close]').forEach((el) => {
      el.addEventListener('click', closeModal, { signal: this.controller.lifecycleAbortController.signal });
    });

    modal.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        closeModal();
        return;
      }
      if (event.key !== 'Tab') return;

      const focusable = Array.from(modal.querySelectorAll('button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [href], [tabindex]:not([tabindex="-1"])'))
        .filter((element) => !element.hasAttribute('hidden'));
      if (focusable.length === 0) return;
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }, { signal: this.controller.lifecycleAbortController.signal });

    if (ratioInput) {
      ratioInput.addEventListener('input', (e) => {
        updateSliderUI(e.target.value);
      }, { signal: this.controller.lifecycleAbortController.signal });

      ratioInput.addEventListener('change', (e) => {
        updateSliderUI(e.target.value);
      }, { signal: this.controller.lifecycleAbortController.signal });
    }

    tickButtons.forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        const tickVal = btn.getAttribute('data-ratio-val');
        if (tickVal) {
          updateSliderUI(tickVal);
        }
      }, { signal: this.controller.lifecycleAbortController.signal });
    });

    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const discoveryRatio = parseFloat(ratioInput?.value || '0.30');
        const learnCheckbox = document.getElementById('feed-pref-learn');
        const learnFromBehavior = learnCheckbox ? learnCheckbox.checked : true;

        try {
          const prefEndpoint = this.controller.container?.getAttribute('data-preferences-endpoint')
          || window.__appConfig?.api?.userFeedPreferences
          || '/api/v1/user/feed-preferences';
          if (!prefEndpoint) return;
          await this.controller.request(prefEndpoint, {
            method: 'PUT',
            headers: {
              'Content-Type': 'application/json',
            },
            body: JSON.stringify({
              discovery_ratio: discoveryRatio,
              learn_from_behavior: learnFromBehavior,
            }),
          });
          closeModal();
          window.location.reload();
        } catch (err) {
          if (window.Swal) {
            window.Swal.fire({ icon: 'error', text: window.ForumFeedI18n?.save_error || '' });
          }
        }
      }, { signal: this.controller.lifecycleAbortController.signal });
    }

    if (resetBtn) {
      resetBtn.addEventListener('click', async () => {
        if (window.Swal) {
          const confirmResult = await window.Swal.fire({
            icon: 'question',
            text: window.ForumFeedI18n?.confirm_reset || '',
            showCancelButton: true,
            confirmButtonText: window.ForumFeedI18n?.confirm || resetBtn.dataset?.confirmYes || 'Evet',
            cancelButtonText: window.ForumFeedI18n?.cancel || resetBtn.dataset?.confirmNo || 'İptal',
          });
          if (!confirmResult.isConfirmed) return;
        }
        try {
          const resetEndpoint = this.controller.container?.getAttribute('data-reset-endpoint')
            || window.__appConfig?.api?.userFeedReset
            || '/api/v1/user/feed-preferences/reset-learning';
          if (!resetEndpoint) return;
          await this.controller.request(resetEndpoint, {
            method: 'POST',
          });
          if (window.Swal) {
            await window.Swal.fire({
              icon: 'success',
              text: window.ForumFeedI18n?.reset_success || '',
              timer: 1200,
              showConfirmButton: false,
            });
          }
          closeModal();
          window.location.reload();
        } catch (err) {
          if (window.Swal) {
            window.Swal.fire({ icon: 'error', text: window.ForumFeedI18n?.reset_error || '' });
          }
        }
      }, { signal: this.controller.lifecycleAbortController.signal });
    }
  }
}
