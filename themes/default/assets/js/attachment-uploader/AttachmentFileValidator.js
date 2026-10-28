export function formatBytes(bytes) {
  if (bytes === 0) return '0 B';
  const k = 1024;
  const sizes = ['B', 'KB', 'MB', 'GB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}

export function getExtension(filename) {
  const parts = filename.split('.');
  return parts.length > 1 ? parts.pop().toLowerCase() : '';
}

export function getIconForExtension(ext) {
  if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'avif'].indexOf(ext) !== -1) {
    return 'fa-image';
  }
  if (['pdf'].indexOf(ext) !== -1) {
    return 'fa-file-pdf';
  }
  if (['zip', 'rar', 'tar', 'gz', '7z'].indexOf(ext) !== -1) {
    return 'fa-file-zipper';
  }
  if (['txt', 'md', 'doc', 'docx'].indexOf(ext) !== -1) {
    return 'fa-file-lines';
  }
  return 'fa-file';
}

export function escapeHtml(string) {
  return String(string ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

export function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') : '';
}

export function showAlert(icon, title, text) {
  if (window.Swal && typeof window.Swal.fire === 'function') {
    const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
    const resolvedTitle = title || (icon === 'warning' ? swalConfig.swalWarning : swalConfig.swalError) || '';

    return window.Swal.fire({
      icon: icon,
      title: resolvedTitle,
      text: text,
      confirmButtonText: swalConfig.swalOk || swalConfig.swalClose || 'Tamam',
      confirmButtonColor: 'var(--color-primary, #6366f1)',
      showCloseButton: true,
      allowOutsideClick: true,
      allowEscapeKey: true,
      heightAuto: false,
      returnFocus: false,
    });
  }

  return Promise.resolve();
}
