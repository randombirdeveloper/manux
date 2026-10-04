export class PostbitEditorToolbar {
  static init() {
    document.addEventListener('click', async (e) => {
      const formatBtn = e.target.closest('[data-format]');
      if (!formatBtn) return;
      e.preventDefault();

      const format = formatBtn.dataset.format;
      const textarea = document.querySelector('#thread-reply-textarea') || document.querySelector('textarea[name="content"]');
      if (!textarea) return;

      const start = textarea.selectionStart;
      const end = textarea.selectionEnd;
      const selected = textarea.value.substring(start, end);
      const placeholder = formatBtn.dataset.placeholder || '';
      const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
      let replacement = '';

      if (format === 'bold') {
        replacement = `**${selected || placeholder}**`;
      } else if (format === 'italic') {
        replacement = `*${selected || placeholder}*`;
      } else if (format === 'code') {
        replacement = selected.includes('\n') ? `\`\`\`\n${selected}\n\`\`\`` : `\`${selected || placeholder}\``;
      } else if (format === 'link') {
        const linkPromptTitle = formatBtn.dataset.linkPromptTitle || '';
        const linkPromptPlaceholder = formatBtn.dataset.linkPromptPlaceholder || 'https://';
        const defaultText = selected || placeholder;
        let url = 'https://';
        if (typeof Swal !== 'undefined') {
          const result = await Swal.fire({
            title: linkPromptTitle,
            input: 'url',
            inputPlaceholder: linkPromptPlaceholder,
            showCancelButton: true,
            confirmButtonText: swalConfig.swalOk || swalConfig.swalConfirmYes || '',
            cancelButtonText: swalConfig.swalCancel || swalConfig.swalConfirmNo || '',
          });
          if (!result.isConfirmed || !result.value) return;
          url = result.value.trim();
        }
        replacement = `[${defaultText}](${url})`;
      } else if (format === 'quote') {
        if (selected) {
          replacement = selected.split('\n').map((line) => `> ${line}`).join('\n') + '\n';
        } else {
          replacement = `> ${placeholder}\n`;
        }
      }

      textarea.setRangeText(replacement, start, end, 'end');
      textarea.focus();
      textarea.dispatchEvent(new Event('input', { bubbles: true }));
    });
  }
}
