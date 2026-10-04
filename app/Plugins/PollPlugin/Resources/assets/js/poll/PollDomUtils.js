export class PollDomUtils {
  static showAlert(options) {
    if (window.Swal && typeof window.Swal.fire === 'function') {
      return window.Swal.fire(options);
    }
    return Promise.resolve({ isConfirmed: true });
  }

  static showToast(message, icon = 'success') {
    if (window.Swal && typeof window.Swal.fire === 'function') {
      return window.Swal.fire({
        toast: true,
        position: 'top-end',
        icon: icon,
        title: message,
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
      });
    }
  }

  static getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) {
      return meta.getAttribute('content') || '';
    }
    const input = document.querySelector('input[name="_token"], input[name="csrf_token"]');
    return input ? input.value : '';
  }

  static initDynamicOptionRows(container, inputName, placeholderTemplate) {
    if (!container) return;

    const updateRowLimits = () => {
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

      rows.forEach((row, idx) => {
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
          counter.textContent = `${count} / 10`;
        }
      }
    };

    container.addEventListener('click', (e) => {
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
        addBtn.addEventListener('click', () => {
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
}
