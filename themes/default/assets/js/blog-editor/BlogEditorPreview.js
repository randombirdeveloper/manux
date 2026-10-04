export async function updateLivePreview(contentTextarea, previewPane, previewUrl) {
  if (!contentTextarea || !previewPane) return;
  const content = contentTextarea.value;

  try {
    const res = await fetch(previewUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({ content }),
    });
    const data = await res.json();
    previewPane.innerHTML = data.html || '';
  } catch {}
}
