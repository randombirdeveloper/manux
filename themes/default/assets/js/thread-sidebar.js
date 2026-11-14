(() => {
  const initTocScrollspy = () => {
    const tocList = document.querySelector('[data-toc-list]');
    if (!tocList) return;

    const tocItems = Array.from(tocList.querySelectorAll('.sidebar-toc__item'));
    if (!tocItems.length) return;

    const postElements = Array.from(document.querySelectorAll('.postbit[id]'));
    if (!postElements.length) return;

    if (!tocList.__tocClickBound) {
      tocList.__tocClickBound = true;
      tocList.addEventListener('click', (e) => {
        const link = e.target.closest('[data-toc-link]');
        if (!link) return;

        const targetId = link.getAttribute('href');
        if (!targetId || !targetId.startsWith('#')) return;

        const targetEl = document.querySelector(targetId);
        if (targetEl) {
          e.preventDefault();
          targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
          history.pushState(null, '', targetId);

          const postId = targetId.replace('#post-', '');
          tocItems.forEach((item) => {
            if (item.dataset.tocPostId === postId) {
              item.classList.add('is-active');
            } else {
              item.classList.remove('is-active');
            }
          });
        }
      });
    }

    if ('IntersectionObserver' in window) {
      let activePostId = null;

      const observer = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              const postId = entry.target.dataset.postId || entry.target.id.replace('post-', '');
              if (postId) {
                activePostId = postId;
              }
            }
          });

          if (activePostId) {
            tocItems.forEach((item) => {
              if (item.dataset.tocPostId === activePostId) {
                item.classList.add('is-active');
              } else {
                item.classList.remove('is-active');
              }
            });
          }
        },
        {
          rootMargin: '-15% 0px -65% 0px',
          threshold: 0.1,
        }
      );

      postElements.forEach((el) => observer.observe(el));
    }
  };

  const initAsyncSimilarTopics = () => {
    const container = document.querySelector('[data-similar-topics-async]');
    if (!container) return;

    const query = container.dataset.query || '';
    const currentId = container.dataset.currentId || '0';
    if (!query || query.length < 3) return;

    const baseApiUrl = container.dataset.endpoint || window.__appConfig?.api?.threadsSimilar || '';
    if (!baseApiUrl) return;
    const urlObj = new URL(baseApiUrl, window.location.origin);
    urlObj.searchParams.set('title', query);
    urlObj.searchParams.set('limit', '5');
    const apiUrl = urlObj.toString();

    fetch(apiUrl, {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    })
      .then((res) => (res.ok ? res.json() : null))
      .then((data) => {
        if (!data || !data.similar_topics || !data.similar_topics.length) return;

        const filtered = data.similar_topics.filter((t) => String(t.id) !== String(currentId));
        if (!filtered.length) return;

        let html = "<div class='sidebar-similar__list'>";
        filtered.slice(0, 5).forEach((item) => {
          const title = item.title || '';
          const replies = item.reply_count || item.replies_count || 0;
          const url = item.url || `/threads/${item.id}`;

          const escapeHtml = (str) =>
            String(str).replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));

          html += `
            <a href="${escapeHtml(url)}" class="sidebar-similar__item">
              <div class="sidebar-similar__content">
                <i class="fa-regular fa-file-lines sidebar-similar__icon" aria-hidden="true"></i>
                <span class="sidebar-similar__text truncate">${escapeHtml(title)}</span>
              </div>
              <span class="sidebar-similar__badge">${replies}</span>
            </a>
          `;
        });
        html += '</div>';

        container.outerHTML = html;
      })
      .catch(() => {});
  };

  const initMobileSidebarToggle = () => {
    const toggleBtn = document.querySelector('[data-action="toggle-thread-sidebar"]');
    const content = document.getElementById('thread-sidebar-content');
    const chevron = document.querySelector('[data-sidebar-toggle-chevron]');
    if (!toggleBtn || !content) return;

    if (toggleBtn.__sidebarToggleBound) return;
    toggleBtn.__sidebarToggleBound = true;

    toggleBtn.addEventListener('click', () => {
      const isExpanded = toggleBtn.getAttribute('aria-expanded') === 'true';
      const nextState = !isExpanded;
      toggleBtn.setAttribute('aria-expanded', nextState ? 'true' : 'false');
      content.classList.toggle('is-mobile-open', nextState);
      if (chevron) {
        chevron.style.transform = nextState ? 'rotate(180deg)' : 'rotate(0deg)';
      }
    });
  };

  window.initThreadSidebar = () => {
    initTocScrollspy();
    initAsyncSimilarTopics();
    initMobileSidebarToggle();
  };

  document.addEventListener('htmx:after:swap', (e) => {
    if ((e.detail?.ctx?.target ?? e.target) && ((e.detail?.ctx?.target ?? e.target).matches?.('.thread-view-grid') || (e.detail?.ctx?.target ?? e.target).querySelector?.('[data-thread-sidebar]'))) {
      window.initThreadSidebar();
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initThreadSidebar);
  } else {
    window.initThreadSidebar();
  }
})();
