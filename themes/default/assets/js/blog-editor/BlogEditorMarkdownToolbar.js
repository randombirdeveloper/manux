export function applyMarkdownFormat(contentTextarea, format, onFormatApplied) {
  if (!contentTextarea) return;

  const start = contentTextarea.selectionStart;
  const end = contentTextarea.selectionEnd;
  const text = contentTextarea.value;
  const selected = text.substring(start, end);
  let replacement = '';

  switch (format) {
    case 'bold':
      replacement = `**${selected || 'metin'}**`;
      break;
    case 'italic':
      replacement = `*${selected || 'metin'}*`;
      break;
    case 'heading':
      replacement = `\n## ${selected || ''}\n`;
      break;
    case 'quote':
      replacement = `\n> ${selected || ''}\n`;
      break;
    case 'code':
      replacement = selected.includes('\n') ? `\n\`\`\`\n${selected}\n\`\`\`\n` : `\`${selected || ''}\``;
      break;
    case 'link':
      replacement = `[${selected || ''}](https://)`;
      break;
  }

  contentTextarea.setRangeText(replacement, start, end, 'end');
  contentTextarea.focus();
  if (typeof onFormatApplied === 'function') {
    onFormatApplied();
  }
}
