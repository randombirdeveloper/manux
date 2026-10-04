export function createBlogAutosaver({ form, titleInput, contentTextarea, versionInput, autosaveBadge, autosaveUrl }) {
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
    if (!titleInput || !contentTextarea) {
      return;
    }

    const title = titleInput.value.trim();
    if (!title) {
      return;
    }

    if (autosaveBadge) {
      autosaveBadge.classList.remove('is-dirty');
      autosaveBadge.classList.add('is-saving');
    }

    const formData = new FormData(form);

    try {
      const response = await fetch(autosaveUrl, {
        method: 'POST',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json',
        },
        body: formData,
      });

      if (response.status === 409) {
        const data = await response.json();
        if (window.Swal) {
          window.Swal.fire({
            icon: 'warning',
            title: data.error || '',
            text: data.message || '',
          });
        }
        return;
      }

      if (response.ok) {
        const data = await response.json();
        if (data.version && versionInput) {
          versionInput.value = data.version;
        }
        isDirty = false;
        if (autosaveBadge) {
          autosaveBadge.classList.remove('is-saving');
        }
      }
    } catch {
      if (autosaveBadge) {
        autosaveBadge.classList.remove('is-saving');
      }
    }
  }

  return {
    markDirty,
    isDirty: () => isDirty,
    resetDirty: () => { isDirty = false; },
  };
}
