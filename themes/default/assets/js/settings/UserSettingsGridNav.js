import { UserSettingsDomUtils } from './UserSettingsDomUtils.js';

export class UserSettingsGridNav {
  static setupGrid2dNavigation(container, options = {}) {
    if (!container || container.dataset.gridNavBound === '1') return;
    container.dataset.gridNavBound = '1';

    const getMatchingItems = options.getMatchingItems || (() => []);
    const getRenderedCount = options.getRenderedCount || (() => 0);
    const setRenderedCount = options.setRenderedCount || (() => {});
    const renderChunks = options.renderChunks || (() => {});
    const chunkSize = options.chunkSize || 24;
    const itemSelector = options.itemSelector || '.avatar-preset-select-btn';

    const getVisibleButtons = () => {
      return Array.from(container.querySelectorAll(itemSelector)).filter((btn) => {
        const item = btn.closest('.avatar-preset-item, .banner-preset-item') || btn;
        return !item.classList.contains('hidden') && !item.classList.contains('preset-chunk-hidden') && btn.offsetParent !== null;
      });
    };

    const getColumnCount = () => {
      const btns = getVisibleButtons();
      if (btns.length < 2) return 1;
      const firstTop = btns[0].offsetTop;
      let count = 0;
      for (let i = 0; i < btns.length; i++) {
        if (Math.abs(btns[i].offsetTop - firstTop) < 8) count++;
        else break;
      }
      return Math.max(1, count);
    };

    container.addEventListener('keydown', (e) => {
      const navKeys = ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End', 'PageUp', 'PageDown', 'Enter', ' '];
      if (!navKeys.includes(e.key)) return;
      const visibleButtons = getVisibleButtons();
      if (!visibleButtons.length) return;

      const currentFocused = document.activeElement;
      let currentIndex = visibleButtons.indexOf(currentFocused);
      if (currentIndex === -1) {
        const activeBtn = container.querySelector(`${itemSelector}.is-active`);
        currentIndex = activeBtn ? visibleButtons.indexOf(activeBtn) : 0;
        if (currentIndex === -1) currentIndex = 0;
      }

      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        if (visibleButtons[currentIndex]) visibleButtons[currentIndex].click();
        return;
      }

      const cols = getColumnCount();
      const matchingItems = getMatchingItems();
      const totalCount = matchingItems.length || visibleButtons.length;
      let targetIndex = currentIndex;

      if (e.key === 'ArrowRight') targetIndex = Math.min(currentIndex + 1, totalCount - 1);
      else if (e.key === 'ArrowLeft') targetIndex = Math.max(0, currentIndex - 1);
      else if (e.key === 'ArrowDown') targetIndex = Math.min(currentIndex + cols, totalCount - 1);
      else if (e.key === 'ArrowUp') targetIndex = Math.max(0, currentIndex - cols);
      else if (e.key === 'Home') targetIndex = 0;
      else if (e.key === 'End') targetIndex = totalCount - 1;
      else if (e.key === 'PageDown') targetIndex = Math.min(currentIndex + cols * 3, totalCount - 1);
      else if (e.key === 'PageUp') targetIndex = Math.max(0, currentIndex - cols * 3);

      if (targetIndex === currentIndex && (e.key === 'ArrowRight' || e.key === 'ArrowDown')) return;
      e.preventDefault();

      let renderedCount = getRenderedCount();
      if (targetIndex >= renderedCount && renderedCount < totalCount) {
        setRenderedCount(Math.min(Math.max(renderedCount + chunkSize, targetIndex + 1), totalCount));
        renderChunks();
        UserSettingsDomUtils.setupPresetImageLoaders(container);
      }

      const updatedButtons = getVisibleButtons();
      const targetBtn = updatedButtons[targetIndex] || updatedButtons[updatedButtons.length - 1];
      if (targetBtn) {
        targetBtn.focus();
        targetBtn.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
        const name = targetBtn.dataset.presetName || targetBtn.dataset.title;
        const activeNameSpan = document.getElementById('avatar-active-name');
        if (activeNameSpan && name) activeNameSpan.textContent = name;
      }
    });

    let isMouseDown = false;
    let startY = 0;
    let startX = 0;
    let scrollTop = 0;
    let scrollLeft = 0;

    container.addEventListener('mousedown', (e) => {
      if (e.target.closest('button, input, a')) return;
      isMouseDown = true;
      startY = e.pageY - container.offsetTop;
      startX = e.pageX - container.offsetLeft;
      scrollTop = container.scrollTop;
      scrollLeft = container.scrollLeft;
    });
    container.addEventListener('mouseleave', () => { isMouseDown = false; });
    container.addEventListener('mouseup', () => { isMouseDown = false; });
    container.addEventListener('mousemove', (e) => {
      if (!isMouseDown) return;
      e.preventDefault();
      const y = e.pageY - container.offsetTop;
      const x = e.pageX - container.offsetLeft;
      container.scrollTop = scrollTop - (y - startY) * 1.2;
      container.scrollLeft = scrollLeft - (x - startX) * 1.2;
    });
  }
}
