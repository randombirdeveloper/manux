const variants = ['danger', 'warning', 'success', 'info', 'neutral', 'purple'];

export function createBlogEditorStatus(container) {
  const host = container?.querySelector('[data-blog-editor-status]');
  const card = host?.querySelector('.status-card');

  const show = (variant, title, message) => {
    if (!host || !card) return;

    variants.forEach((name) => {
      card.classList.remove(`status-card--${name}`, `badge--${name}`);
    });

    const normalizedVariant = variants.includes(variant) ? variant : 'danger';
    card.classList.add(`status-card--${normalizedVariant}`, `badge--${normalizedVariant}`);
    card.setAttribute('role', normalizedVariant === 'danger' || normalizedVariant === 'warning' ? 'alert' : 'status');

    const content = card.querySelector('.status-card__content');
    if (!content) return;

    let titleElement = content.querySelector('.status-card__title');
    if (!titleElement) {
      titleElement = document.createElement('h4');
      titleElement.className = 'status-card__title';
      content.prepend(titleElement);
    }

    let messageElement = content.querySelector('.status-card__message');
    if (!messageElement) {
      messageElement = document.createElement('div');
      messageElement.className = 'status-card__message';
      content.appendChild(messageElement);
    }

    titleElement.textContent = title || '';
    titleElement.hidden = !title;
    messageElement.textContent = message || '';
    messageElement.hidden = !message;
    host.classList.remove('hidden');
  };

  const hide = () => {
    if (host) {
      host.classList.add('hidden');
    }
  };

  return { show, hide };
}
