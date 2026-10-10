export function createBlogAutosaver({ form, titleInput, contentTextarea, versionInput, autosaveBadge, autosaveUrl, editor, onStatus, fallbackError }) {
  let isDirty = false;
  let autosaveTimeout = null;

  function markDirty(callback) {
    isDirty = true;
    if (autosaveBadge) {
      autosaveBadge.classList.add('is-dirty');
    }
    triggerAutosave();
    if (typeof callback === 'function') {
      callback();
    }
  }

  function triggerAutosave() {
    if (autosaveTimeout) {
      clearTimeout(autosaveTimeout);
    }
    autosaveTimeout = setTimeout(executeAutosave, 1500);
  }

  async function executeAutosave() {
    if (!form || !autosaveUrl) {
      return;
    }

    const title = titleInput?.value ? titleInput.value.trim() : '';
    const content = contentTextarea?.value ? contentTextarea.value.trim() : '';
    const existingPostId = form.querySelector('input[name="post_id"]')?.value || editor?.dataset?.postId;

    if (!existingPostId && !title && !content) {
      return;
    }

    if (autosaveBadge) {
      autosaveBadge.classList.remove('is-dirty');
      autosaveBadge.classList.add('is-saving');
    }

    const formData = new FormData(form);
    const csrfToken = form.querySelector('input[name="_token"]')?.value
      || form.querySelector('input[name="csrf_token"]')?.value
      || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
      || '';

    try {
      const headers = {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      };
      if (csrfToken) {
        headers['X-CSRF-Token'] = csrfToken;
      }

      const response = await fetch(autosaveUrl, {
        method: 'POST',
        headers,
        body: formData,
      });

      const data = await response.json().catch(() => ({}));

      if (response.status === 409) {
        if (typeof onStatus === 'function') {
          onStatus('warning', data.error || data.message || fallbackError || '');
        }
        return;
      }

      if (response.ok) {
        let activeVersionInput = versionInput || form?.querySelector('#blog-editor-version');
        if (!activeVersionInput && data.version && form) {
          activeVersionInput = document.createElement('input');
          activeVersionInput.type = 'hidden';
          activeVersionInput.name = 'version';
          activeVersionInput.id = 'blog-editor-version';
          form.appendChild(activeVersionInput);
        }
        if (data.version && activeVersionInput) {
          activeVersionInput.value = String(data.version);
        }
        let postIdInput = form?.querySelector('input[name="post_id"]');
        if (!postIdInput && data.post_id && form) {
          postIdInput = document.createElement('input');
          postIdInput.type = 'hidden';
          postIdInput.name = 'post_id';
          form.appendChild(postIdInput);
        }
        if (postIdInput && data.post_id) {
          postIdInput.value = String(data.post_id);
        }
        if (editor && data.post_id) {
          editor.dataset.postId = String(data.post_id);
        }
        if (editor && data.version) {
          editor.dataset.version = String(data.version);
        }
        isDirty = false;
        return;
      }

      if (typeof onStatus === 'function') {
        onStatus('danger', data.error || data.message || fallbackError || '');
      }
    } catch (error) {
      if (typeof onStatus === 'function') {
        onStatus('danger', error instanceof Error && error.message ? error.message : fallbackError || '');
      }
    } finally {
      if (autosaveBadge) {
        autosaveBadge.classList.remove('is-saving');
        if (isDirty) {
          autosaveBadge.classList.add('is-dirty');
        }
      }
    }
  }

  return {
    markDirty,
    isDirty: () => isDirty,
    cancelPending: () => {
      if (autosaveTimeout) {
        clearTimeout(autosaveTimeout);
        autosaveTimeout = null;
      }
    },
    resetDirty: () => {
      isDirty = false;
      if (autosaveBadge) {
        autosaveBadge.classList.remove('is-dirty', 'is-saving');
      }
    },
  };
}
