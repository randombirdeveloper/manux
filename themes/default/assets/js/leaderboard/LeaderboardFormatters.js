export function formatNumber(num) {
  try {
    return new Intl.NumberFormat().format(num);
  } catch {
    return String(num);
  }
}

export function escapeHtml(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

export function getInitials(name) {
  if (!name) return '??';
  const clean = String(name).replace(/^@/, '').trim();
  if (!clean) return '??';
  const converted = clean.replace(/i/g, 'İ').replace(/ı/g, 'I');
  return Array.from(converted).slice(0, 2).join('').toUpperCase();
}
