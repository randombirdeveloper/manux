export function promptLink(labels, dataSet, callback) {
  if (window.Swal && typeof window.Swal.fire === 'function') {
    window.Swal.fire({
      title: dataSet.swalLinkTitle || labels.link_prompt,
      input: 'url',
      inputPlaceholder: dataSet.swalLinkPlaceholder || 'https://',
      showCancelButton: true,
      confirmButtonText: labels.insert,
      cancelButtonText: labels.cancel,
    }).then(result => {
      if (result.isConfirmed && result.value) {
        callback(result.value);
      }
    });
  } else {
    callback('https://');
  }
}

export function promptImage(labels, callback) {
  if (window.Swal && typeof window.Swal.fire === 'function') {
    window.Swal.fire({
      title: labels.image_prompt,
      input: 'url',
      inputPlaceholder: 'https://',
      showCancelButton: true,
      confirmButtonText: labels.insert,
      cancelButtonText: labels.cancel,
    }).then(result => {
      if (result.isConfirmed && result.value) {
        callback(result.value);
      }
    });
  } else {
    callback('https://');
  }
}

export function promptSpoiler(labels, dataSet, callback) {
  if (window.Swal && typeof window.Swal.fire === 'function') {
    window.Swal.fire({
      title: dataSet.swalSpoilerTitle || labels.spoiler_prompt,
      input: 'text',
      inputPlaceholder: labels.spoiler_prompt,
      showCancelButton: true,
      confirmButtonText: labels.insert,
      cancelButtonText: labels.cancel,
    }).then(result => {
      if (result.isConfirmed) {
        callback(result.value || '');
      }
    });
  } else {
    callback('');
  }
}

export function promptVideo(labels, dataSet, callback) {
  if (window.Swal && typeof window.Swal.fire === 'function') {
    window.Swal.fire({
      title: dataSet.swalVideoTitle || labels.video_prompt,
      input: 'url',
      inputPlaceholder: 'https://www.youtube.com/watch?v=...',
      showCancelButton: true,
      confirmButtonText: labels.insert,
      cancelButtonText: labels.cancel,
    }).then(result => {
      if (result.isConfirmed && result.value) {
        callback(result.value);
      }
    });
  } else {
    callback('');
  }
}

export function parseVideoUrl(url) {
  if (!url) return null;
  const ytMatch = url.match(new RegExp('(?:youtube\\.com\\/(?:[^\\/]+\\/.+\\/|(?:v|e(?:mbed)?)\\/|.*[?&]v=)|youtu\\.be\\/)([^\"&?\\/\\s]{11})', 'i'));
  if (ytMatch) {
    return { provider: 'youtube', id: ytMatch[1] };
  }
  const vmMatch = url.match(new RegExp('(?:vimeo\\.com\\/)(\\d+)', 'i'));
  if (vmMatch) {
    return { provider: 'vimeo', id: vmMatch[1] };
  }
  const twMatch = url.match(new RegExp('(?:twitch\\.tv\\/)([a-zA-Z0-9_]+)', 'i'));
  if (twMatch) {
    return { provider: 'twitch', id: twMatch[1] };
  }
  return null;
}

export function openEmojiPicker(labels, callback) {
  const defaultEmojis = ['😀', '😂', '😍', '👍', '🎉', '🔥', '🚀', '❤️', '💡', '✨'];
  if (window.Swal && typeof window.Swal.fire === 'function') {
    const html = defaultEmojis.map(e => '<button type="button" class="rich-editor-emoji-option" data-emoji="' + e + '">' + e + '</button>').join(' ');
    window.Swal.fire({
      title: labels.emoji || '',
      html: '<div class="rich-editor-emoji-grid">' + html + '</div>',
      showConfirmButton: false,
      didOpen: popup => {
        popup.querySelectorAll('[data-emoji]').forEach(btn => {
          btn.addEventListener('click', () => {
            callback(btn.dataset.emoji);
            window.Swal.close();
          });
        });
      },
    });
  } else {
    callback(defaultEmojis[0] || '😀');
  }
}

export function promptCodeLanguage(labels, currentLang, callback) {
  const defaultLang = currentLang || 'php';
  if (window.Swal && typeof window.Swal.fire === 'function') {
    window.Swal.fire({
      title: labels.code_select_language || '',
      input: 'select',
      inputOptions: {
        'php': 'PHP',
        'javascript': 'JavaScript',
        'typescript': 'TypeScript',
        'python': 'Python',
        'html': 'HTML',
        'css': 'CSS',
        'sql': 'SQL',
        'bash': 'Bash / Shell',
        'json': 'JSON',
        'java': 'Java',
        'cpp': 'C++',
        'csharp': 'C#',
        'rust': 'Rust',
        'go': 'Go',
        'markdown': 'Markdown',
        'plaintext': 'Plain Text',
      },
      inputValue: defaultLang,
      showCancelButton: true,
      confirmButtonText: labels.insert || '',
      cancelButtonText: labels.cancel || '',
    }).then(result => {
      if (result.isConfirmed && result.value) {
        callback(result.value);
      }
    });
  } else {
    callback(defaultLang);
  }
}
