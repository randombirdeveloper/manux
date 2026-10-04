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
  const div = document.createElement('div');
  div.textContent = string;
  return div.innerHTML;
}

export function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') : '';
}

export function showAlert(icon, title, text) {
  if (window.Swal && typeof window.Swal.fire === 'function') {
    window.Swal.fire({
      icon: icon,
      title: title,
      text: text,
      confirmButtonColor: 'var(--color-primary, #6366f1)',
    });
  }
}
