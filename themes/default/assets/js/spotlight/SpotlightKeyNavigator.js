export function handleKeyDown(e, state, callbacks) {
  const { backdrop, resultsContainer, selectedIndex } = state;
  const { closeModal, openModal, setSelectedIndex } = callbacks;

  if (!backdrop || !backdrop.classList) return;

  if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) {
    e.preventDefault();
    if (backdrop.classList.contains('is-open')) {
      closeModal();
    } else {
      openModal();
    }
    return;
  }

  if (!backdrop.classList.contains('is-open')) return;

  if (e.key === 'Escape') {
    e.preventDefault();
    closeModal();
  } else if (e.key === 'ArrowDown') {
    e.preventDefault();
    const items = resultsContainer ? resultsContainer.querySelectorAll('.spotlight-item') : [];
    if (items.length > 0) {
      const next = (selectedIndex + 1) % items.length;
      setSelectedIndex(next);
    }
  } else if (e.key === 'ArrowUp') {
    e.preventDefault();
    const items = resultsContainer ? resultsContainer.querySelectorAll('.spotlight-item') : [];
    if (items.length > 0) {
      const prev = (selectedIndex - 1 + items.length) % items.length;
      setSelectedIndex(prev);
    }
  } else if (e.key === 'Enter') {
    const items = resultsContainer ? resultsContainer.querySelectorAll('.spotlight-item') : [];
    if (selectedIndex >= 0 && selectedIndex < items.length) {
      e.preventDefault();
      items[selectedIndex].click();
    }
  }
}
