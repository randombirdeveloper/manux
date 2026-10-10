export function bindCoverImageUpload(coverFileInput, coverPathInput, coverPreviewBox, uploadUrl, markDirty, onError, fallbackError = '') {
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
      const data = await res.json().catch(() => ({}));
      if (!res.ok || !data.success) {
        throw new Error(data.error || data.message || fallbackError);
      }
      if (data.success && data.url) {
        if (coverPathInput) coverPathInput.value = data.url;
        if (coverPreviewBox) coverPreviewBox.style.backgroundImage = `url(${data.url})`;
        if (typeof markDirty === 'function') {
          markDirty();
        }
      }
    } catch (error) {
      if (typeof onError === 'function') {
        onError(error instanceof Error ? error.message : fallbackError);
      }
    }
  });
}
