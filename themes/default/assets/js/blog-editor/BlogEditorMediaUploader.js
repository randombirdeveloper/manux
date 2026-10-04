export function bindInlineImageUpload(inlineImageInput, contentTextarea, uploadUrl, markDirty) {
  if (!inlineImageInput) return;

  inlineImageInput.addEventListener('change', async () => {
    const file = inlineImageInput.files[0];
    if (!file) return;

    const uploadData = new FormData();
    uploadData.append('file', file);
    uploadData.append('role', 'inline');

    try {
      const res = await fetch(uploadUrl, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: uploadData,
      });
      const data = await res.json();
      if (data.success && data.url && contentTextarea) {
        const mdImage = `\n![${data.filename}](${data.url})\n`;
        const start = contentTextarea.selectionStart;
        contentTextarea.setRangeText(mdImage, start, start, 'end');
        if (typeof markDirty === 'function') {
          markDirty();
        }
      }
    } catch (e) {
      if (window.Swal) {
        window.Swal.fire({ icon: 'error', text: e?.message || '' });
      }
    }
  });
}

export function bindCoverImageUpload(coverFileInput, coverPathInput, coverPreviewBox, uploadUrl, markDirty) {
  if (!coverFileInput) return;

  coverFileInput.addEventListener('change', async () => {
    const file = coverFileInput.files[0];
    if (!file) return;

    const uploadData = new FormData();
    uploadData.append('file', file);
    uploadData.append('role', 'cover');

    try {
      const res = await fetch(uploadUrl, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: uploadData,
      });
      const data = await res.json();
      if (data.success && data.url) {
        if (coverPathInput) coverPathInput.value = data.url;
        if (coverPreviewBox) coverPreviewBox.style.backgroundImage = `url(${data.url})`;
        if (typeof markDirty === 'function') {
          markDirty();
        }
      }
    } catch (e) {
      if (window.Swal) {
        window.Swal.fire({ icon: 'error', text: e?.message || '' });
      }
    }
  });
}
