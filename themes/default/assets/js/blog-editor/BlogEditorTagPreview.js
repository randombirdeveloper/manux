export function createBlogTagPreview({ editor, input, onDirty }) {
  const widget = editor?.querySelector('[data-blog-tags-widget="true"]');
  if (!widget || !input) {
    return null;
  }

  const previewList = widget.querySelector('#blog-tag-preview-list');
  const previewPanel = widget.querySelector('#blog-tag-preview-panel');
  const countBadge = widget.querySelector('#blog-tag-count');
  const clearBtn = widget.querySelector('#blog-tag-clear-btn');

  const removeLabel = widget.dataset.removeLabel || 'Sil';
  const moveLeftLabel = widget.dataset.moveLeftLabel || 'Sola taşı';
  const moveRightLabel = widget.dataset.moveRightLabel || 'Sağa taşı';
  const emptyLabel = widget.dataset.emptyLabel || 'Henüz etiket eklenmedi';
  const countPattern = widget.dataset.countPattern || ':count etiket';

  function parseTags(str) {
    if (!str || typeof str !== 'string') {
      return [];
    }
    const raw = str.split(',');
    const result = [];
    const seen = new Set();
    for (const item of raw) {
      const trimmed = item.trim();
      if (trimmed.length > 0) {
        const lower = trimmed.toLowerCase();
        if (!seen.has(lower)) {
          seen.add(lower);
          result.push(trimmed);
        }
      }
    }
    return result;
  }

  let tags = parseTags(input.value);
  let draggedIndex = null;

  function syncToInput(notify = true) {
    const serialized = tags.join(', ');
    if (input.value !== serialized) {
      input.value = serialized;
      if (notify) {
        input.dispatchEvent(new Event('input', { bubbles: true }));
        if (typeof onDirty === 'function') {
          onDirty();
        }
      }
    }
  }

  function render() {
    if (!previewList) {
      return;
    }
    previewList.innerHTML = '';
    const hasTags = tags.length > 0;
    if (previewPanel) {
      previewPanel.classList.toggle('has-tags', hasTags);
    }
    if (countBadge) {
      countBadge.textContent = countPattern.replace(':count', String(tags.length));
      countBadge.classList.toggle('is-empty', !hasTags);
    }
    if (clearBtn) {
      clearBtn.toggleAttribute('disabled', !hasTags);
      clearBtn.style.display = hasTags ? 'inline-flex' : 'none';
    }

    tags.forEach((tag, index) => {
      const chip = document.createElement('div');
      chip.className = 'blog-tag-chip';
      chip.setAttribute('role', 'listitem');
      chip.setAttribute('draggable', 'true');
      chip.dataset.index = String(index);
      chip.dataset.tag = tag;

      const dragHandle = document.createElement('span');
      dragHandle.className = 'blog-tag-chip__drag-handle';
      dragHandle.setAttribute('aria-hidden', 'true');
      dragHandle.innerHTML = '<i class="fa-solid fa-grip-vertical"></i>';

      const hash = document.createElement('span');
      hash.className = 'blog-tag-chip__hash';
      hash.setAttribute('aria-hidden', 'true');
      hash.textContent = '#';

      const text = document.createElement('span');
      text.className = 'blog-tag-chip__text';
      text.textContent = tag;
      text.title = tag;

      const actions = document.createElement('div');
      actions.className = 'blog-tag-chip__actions';

      if (index > 0) {
        const btnLeft = document.createElement('button');
        btnLeft.type = 'button';
        btnLeft.className = 'blog-tag-chip__btn blog-tag-chip__btn--move-left';
        btnLeft.dataset.action = 'move-left';
        btnLeft.title = moveLeftLabel;
        btnLeft.setAttribute('aria-label', moveLeftLabel);
        btnLeft.innerHTML = '<i class="fa-solid fa-chevron-left"></i>';
        actions.appendChild(btnLeft);
      }

      if (index < tags.length - 1) {
        const btnRight = document.createElement('button');
        btnRight.type = 'button';
        btnRight.className = 'blog-tag-chip__btn blog-tag-chip__btn--move-right';
        btnRight.dataset.action = 'move-right';
        btnRight.title = moveRightLabel;
        btnRight.setAttribute('aria-label', moveRightLabel);
        btnRight.innerHTML = '<i class="fa-solid fa-chevron-right"></i>';
        actions.appendChild(btnRight);
      }

      const btnRemove = document.createElement('button');
      btnRemove.type = 'button';
      btnRemove.className = 'blog-tag-chip__btn blog-tag-chip__btn--remove';
      btnRemove.dataset.action = 'remove';
      btnRemove.title = removeLabel;
      btnRemove.setAttribute('aria-label', removeLabel);
      btnRemove.innerHTML = '<i class="fa-solid fa-xmark"></i>';
      actions.appendChild(btnRemove);

      chip.appendChild(dragHandle);
      chip.appendChild(hash);
      chip.appendChild(text);
      chip.appendChild(actions);

      chip.addEventListener('dragstart', (e) => {
        draggedIndex = index;
        chip.classList.add('is-dragging');
        if (e.dataTransfer) {
          e.dataTransfer.effectAllowed = 'move';
          e.dataTransfer.setData('text/plain', String(index));
        }
      });

      chip.addEventListener('dragend', () => {
        chip.classList.remove('is-dragging');
        previewList.querySelectorAll('.blog-tag-chip').forEach((c) => {
          c.classList.remove('is-drag-over');
        });
        draggedIndex = null;
      });

      chip.addEventListener('dragover', (e) => {
        e.preventDefault();
        if (e.dataTransfer) {
          e.dataTransfer.dropEffect = 'move';
        }
        if (draggedIndex !== null && draggedIndex !== index) {
          chip.classList.add('is-drag-over');
        }
      });

      chip.addEventListener('dragleave', () => {
        chip.classList.remove('is-drag-over');
      });

      chip.addEventListener('drop', (e) => {
        e.preventDefault();
        chip.classList.remove('is-drag-over');
        if (draggedIndex === null || draggedIndex === index) {
          return;
        }
        const movedItem = tags.splice(draggedIndex, 1)[0];
        tags.splice(index, 0, movedItem);
        draggedIndex = null;
        render();
        syncToInput(true);
      });

      chip.addEventListener('click', (e) => {
        const targetBtn = e.target.closest('button');
        if (targetBtn) {
          const action = targetBtn.dataset.action;
          if (action === 'remove') {
            e.stopPropagation();
            removeTagAt(index);
          } else if (action === 'move-left') {
            e.stopPropagation();
            moveTag(index, index - 1);
          } else if (action === 'move-right') {
            e.stopPropagation();
            moveTag(index, index + 1);
          }
          return;
        }
        removeTagAt(index);
      });

      previewList.appendChild(chip);
    });
  }

  function removeTagAt(idx) {
    if (idx >= 0 && idx < tags.length) {
      tags.splice(idx, 1);
      render();
      syncToInput(true);
    }
  }

  function moveTag(fromIdx, toIdx) {
    if (fromIdx < 0 || fromIdx >= tags.length || toIdx < 0 || toIdx >= tags.length) {
      return;
    }
    const item = tags.splice(fromIdx, 1)[0];
    tags.splice(toIdx, 0, item);
    render();
    syncToInput(true);
  }

  function clearAll() {
    if (tags.length === 0) {
      return;
    }
    tags = [];
    render();
    syncToInput(true);
  }

  input.addEventListener('input', () => {
    const parsed = parseTags(input.value);
    const areSame = parsed.length === tags.length && parsed.every((t, i) => t === tags[i]);
    if (!areSame) {
      tags = parsed;
      render();
    }
  });

  input.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      const val = input.value.trim();
      if (val.length > 0 && !val.endsWith(',')) {
        input.value = val + ', ';
        input.dispatchEvent(new Event('input', { bubbles: true }));
      }
    }
  });

  if (clearBtn) {
    clearBtn.addEventListener('click', () => {
      clearAll();
      input.focus();
    });
  }

  render();

  return {
    getTags: () => [...tags],
    setTags: (newTags) => {
      tags = Array.isArray(newTags) ? newTags : parseTags(String(newTags));
      render();
      syncToInput(true);
    },
    removeTagAt,
    moveTag,
    clearAll,
  };
}
