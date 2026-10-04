export class PostbitNotificationHelper {
  static showStatusCard(type, title, message = '') {
    let container = document.querySelector('#reply-form-status-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'reply-form-status-container';
      container.className = 'w-full mb-3';
      const form = document.querySelector('#reply-form');
      if (form) {
        form.prepend(container);
      }
    }
    const iconClass = type === 'warning'
      ? 'fa-solid fa-triangle-exclamation'
      : (type === 'danger' || type === 'error'
        ? 'fa-solid fa-circle-exclamation'
        : (type === 'success' ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-info'));
    const variantClass = type === 'error' ? 'danger' : type;
    const safeTitle = String(title || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const safeMsg = String(message || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const contentHtml = safeMsg
      ? `${safeTitle ? `<h4 class="status-card__title">${safeTitle}</h4>` : ''}<p class="status-card__message">${safeMsg}</p>`
      : `<p class="status-card__message">${safeTitle}</p>`;

    container.innerHTML = `
      <div class="card status-card status-card--${variantClass} status-card--compact status-card--motion w-full mb-2" role="alert">
        <div class="status-card__icon-wrap">
          <i class="${iconClass}"></i>
        </div>
        <div class="status-card__content">
          ${contentHtml}
        </div>
      </div>
    `;
    container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  static showToastNotification(type, title, message = '') {
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: type,
        title: title,
        text: message,
        toast: true,
        position: 'top-end',
        timer: 3500,
        showConfirmButton: false,
      });
      return;
    }

    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 right-4 z-50 px-4 py-3 rounded-lg text-sm text-white shadow-lg ${type === 'success' ? 'bg-emerald-600' : type === 'warning' ? 'bg-amber-600' : 'bg-rose-600'}`;
    toast.textContent = title + (message ? `: ${message}` : '');
    document.body.appendChild(toast);
    setTimeout(() => {
      if (toast.parentNode) {
        toast.parentNode.removeChild(toast);
      }
    }, 3500);
  }
}
