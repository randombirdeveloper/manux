(function () {
  const root = document.documentElement, isPreview = root.getAttribute('data-preview') === 'true', overlayOpacity = root.getAttribute('data-overlay-opacity');
  if (overlayOpacity) root.style.setProperty('--overlay-opacity', overlayOpacity);
  let sakuraActive = localStorage.getItem('maintenance_sakura') !== 'false', animationFrameId = null;

  function initSakura() {
    const canvas = document.getElementById('sakura-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) sakuraActive = false;
    function resize() { canvas.width = window.innerWidth; canvas.height = window.innerHeight; }
    window.addEventListener('resize', resize, { passive: true });
    resize();
    class Petal {
      constructor() { this.reset(); }
      reset() { this.x = Math.random() * canvas.width; this.y = -20; this.size = Math.random() * 8 + 6; this.speedX = Math.random() * 1.5 - 0.5; this.speedY = Math.random() * 1.2 + 0.8; this.angle = Math.random() * 360; this.spin = Math.random() * 1.5 - 0.75; this.opacity = Math.random() * 0.4 + 0.2; }
      update() { this.x += this.speedX + Math.sin((this.angle * Math.PI) / 180) * 0.5; this.y += this.speedY; this.angle += this.spin; if (this.y > canvas.height + 20 || this.x > canvas.width + 20 || this.x < -20) this.reset(); }
      draw() { ctx.save(); ctx.translate(this.x, this.y); ctx.rotate((this.angle * Math.PI) / 180); ctx.fillStyle = `rgba(244, 114, 182, ${this.opacity})`; ctx.beginPath(); ctx.moveTo(0, 0); ctx.bezierCurveTo(this.size / 2, -this.size / 2, this.size, 0, 0, this.size * 1.3); ctx.bezierCurveTo(-this.size, 0, -this.size / 2, -this.size / 2, 0, 0); ctx.fill(); ctx.restore(); }
    }
    const count = window.innerWidth < 640 ? 15 : 30;
    const petals = Array.from({ length: count }, () => { const p = new Petal(); p.y = Math.random() * canvas.height; return p; });
    const loop = () => {
      if (!sakuraActive || document.hidden) { animationFrameId = null; return; }
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      for (let i = 0; i < petals.length; i++) { petals[i].update(); petals[i].draw(); }
      animationFrameId = requestAnimationFrame(loop);
    };
    const triggerLoop = () => { if (sakuraActive && !document.hidden && animationFrameId === null) animationFrameId = requestAnimationFrame(loop); };
    triggerLoop();
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) { if (animationFrameId !== null) { cancelAnimationFrame(animationFrameId); animationFrameId = null; } }
      else { triggerLoop(); }
    });
    const sakuraBtn = document.getElementById('btn-sakura-toggle');
    if (sakuraBtn) {
      sakuraBtn.addEventListener('click', (e) => {
        e.preventDefault(); sakuraActive = !sakuraActive;
        localStorage.setItem('maintenance_sakura', sakuraActive ? 'true' : 'false');
        sakuraBtn.classList.toggle('active', sakuraActive);
        if (sakuraActive) triggerLoop();
        else { if (animationFrameId !== null) { cancelAnimationFrame(animationFrameId); animationFrameId = null; } ctx.clearRect(0, 0, canvas.width, canvas.height); }
      });
    }
  }

  function initServerClock() {
    const clockEl = document.getElementById('maintenance-server-clock');
    if (!clockEl) return;
    const pad = (n) => n < 10 ? '0' + n : String(n);
    setInterval(() => {
      const now = new Date();
      clockEl.textContent = pad(now.getUTCHours()) + ':' + pad(now.getUTCMinutes()) + ':' + pad(now.getUTCSeconds()) + ' UTC';
    }, 1000);
  }

  function initCountdown() {
    const wrap = document.getElementById('maintenance-countdown');
    if (!wrap) return;
    const targetIso = wrap.getAttribute('data-target-time');
    if (!targetIso) return;
    const targetTime = new Date(targetIso).getTime();
    if (isNaN(targetTime)) return;
    const elDays = document.getElementById('val-days'), elHours = document.getElementById('val-hours'), elMins = document.getElementById('val-mins'), elSecs = document.getElementById('val-secs'), ongoingMsg = document.getElementById('ongoing-msg');
    const update = () => {
      const diff = targetTime - Date.now();
      if (diff <= 0) {
        if (elDays) elDays.textContent = '00'; if (elHours) elHours.textContent = '00'; if (elMins) elMins.textContent = '00'; if (elSecs) elSecs.textContent = '00';
        if (ongoingMsg) ongoingMsg.classList.remove('hidden');
        return;
      }
      const d = Math.floor(diff / 86400000), h = Math.floor((diff % 86400000) / 3600000), m = Math.floor((diff % 3600000) / 60000), s = Math.floor((diff % 60000) / 1000);
      if (elDays) elDays.textContent = d < 10 ? '0' + d : String(d);
      if (elHours) elHours.textContent = h < 10 ? '0' + h : String(h);
      if (elMins) elMins.textContent = m < 10 ? '0' + m : String(m);
      if (elSecs) elSecs.textContent = s < 10 ? '0' + s : String(s);
    };
    update(); setInterval(update, 1000);
  }

  async function checkMaintenanceStatus(manual = false) {
    const btn = document.getElementById('btn-recheck-status');
    if (manual && btn) { btn.setAttribute('disabled', 'true'); btn.classList.add('opacity-75'); }
    try {
      const statusEndpoint = window.__appConfig?.api?.maintenanceStatus || document.querySelector('[data-maintenance-status-url]')?.dataset.maintenanceStatusUrl || '';
      if (!statusEndpoint) return;
      const res = await fetch(statusEndpoint, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (res.ok) {
        const json = await res.json();
        const payload = (json && typeof json === 'object' && json.data) ? json.data : json;
        const status = (payload && payload.status) || (json && json.status);
        if (status === 'off' && !isPreview) { window.location.href = '/'; return; }
      }
    } catch (e) {} finally {
      if (manual && btn) { btn.removeAttribute('disabled'); btn.classList.remove('opacity-75'); }
    }
  }

  function initPolling() {
    if (isPreview) return;
    const delay = 30000;
    const poll = async () => { await checkMaintenanceStatus(false); setTimeout(poll, delay); };
    setTimeout(poll, delay);
  }

  function getEffectiveDsLevel() {
    if (window.DataSaver) {
      if (typeof window.DataSaver.getEffectiveLevel === 'function') return window.DataSaver.getEffectiveLevel();
      if (typeof window.DataSaver.getLevel === 'function') return window.DataSaver.getLevel();
    }
    const stored = localStorage.getItem('data_saver_level');
    if (stored === 'high' || stored === 'medium' || stored === 'low' || stored === 'off') return stored;
    if (stored === 'auto' || (!stored && (typeof navigator !== 'undefined' && navigator.connection && navigator.connection.saveData))) return 'high';
    return 'off';
  }

  function getEffectiveBgMode(userMode) {
    const dsLevel = getEffectiveDsLevel();
    if (dsLevel === 'high') return 'solid';
    if (userMode === 'auto') {
      if (dsLevel === 'medium') return 'solid';
      if (dsLevel === 'low') return 'static';
      return 'scrolling';
    }
    return userMode;
  }

  const bgKeys = ['auto', 'scrolling', 'static', 'solid'], dsKeys = ['off', 'low', 'medium', 'high'];

  function applyBgMode(mode) {
    const effective = getEffectiveBgMode(mode), wall = document.getElementById('anime-bg-wall');
    root.classList.remove('bg-mode-auto', 'bg-mode-scrolling', 'bg-mode-static', 'bg-mode-solid');
    document.body.classList.remove('bg-mode-auto', 'bg-mode-scrolling', 'bg-mode-static', 'bg-mode-solid');
    root.classList.add('bg-mode-' + effective); document.body.classList.add('bg-mode-' + effective);
    if (wall) {
      if (effective === 'solid') {
        wall.style.display = 'none';
        wall.querySelectorAll('img.anime-poster-img').forEach(img => {
          const src = img.getAttribute('src');
          if (src) { img.setAttribute('data-poster-src', src); img.removeAttribute('src'); }
        });
      } else {
        wall.style.display = '';
        wall.querySelectorAll('img.anime-poster-img').forEach(img => {
          const lazySrc = img.getAttribute('data-poster-src');
          if (lazySrc && !img.getAttribute('src')) img.setAttribute('src', lazySrc);
        });
        wall.querySelectorAll('.anime-row-track').forEach(t => { t.style.animation = effective === 'static' ? 'none' : ''; });
      }
    }
    const idx = Math.max(0, bgKeys.indexOf(mode));
    const slider = document.getElementById('bg-mode-slider'), fill = document.getElementById('bg-mode-track-fill'), badge = document.getElementById('bg-mode-badge');
    if (slider) slider.value = String(idx);
    if (fill) fill.style.width = ((idx / 3) * 100) + '%';
    document.querySelectorAll('.perf-slider-tick[data-bg-idx]').forEach(t => {
      const active = parseInt(t.getAttribute('data-bg-idx'), 10) === idx;
      t.classList.toggle('active', active);
      if (active && badge) badge.textContent = t.getAttribute('title') || mode;
    });
  }

  function updateDataSaverTrack(level) {
    const isAuto = level === 'auto', autoCheck = document.getElementById('datasaver-auto-check'), wrap = document.getElementById('datasaver-track-wrap'), badge = document.getElementById('datasaver-badge'), slider = document.getElementById('datasaver-slider'), fill = document.getElementById('datasaver-track-fill');
    if (autoCheck) autoCheck.checked = isAuto;
    if (wrap) wrap.classList.toggle('is-disabled', isAuto);
    const effLevel = isAuto ? getEffectiveDsLevel() : level;
    const idx = Math.max(0, dsKeys.indexOf(effLevel));
    if (slider && !isAuto) slider.value = String(idx);
    if (fill) fill.style.width = ((idx / 3) * 100) + '%';
    document.querySelectorAll('.perf-slider-tick[data-ds-idx]').forEach(t => {
      const active = parseInt(t.getAttribute('data-ds-idx'), 10) === idx;
      t.classList.toggle('active', active);
      if (active && badge) badge.textContent = isAuto ? (autoCheck && autoCheck.parentElement ? autoCheck.parentElement.textContent.trim() : 'Auto') : (t.getAttribute('title') || level);
    });
  }

  function initCustomizer() {
    const drawer = document.getElementById('appearance-drawer'), openBtn = document.getElementById('btn-open-customizer'), closeBtn = document.getElementById('btn-close-customizer');
    if (!drawer) return;
    if (openBtn) openBtn.addEventListener('click', () => drawer.classList.remove('hidden'));
    if (closeBtn) closeBtn.addEventListener('click', () => drawer.classList.add('hidden'));
    drawer.addEventListener('click', (e) => { if (e.target === drawer) drawer.classList.add('hidden'); });

    const accentMap = {
      crimson: { main: '#e11d48', glow: 'rgba(225, 29, 72, 0.2)' }, emerald: { main: '#10b981', glow: 'rgba(16, 185, 129, 0.2)' },
      indigo: { main: '#6366f1', glow: 'rgba(99, 102, 241, 0.2)' }, amber: { main: '#f59e0b', glow: 'rgba(245, 158, 11, 0.2)' }, cyan: { main: '#06b6d4', glow: 'rgba(6, 182, 212, 0.2)' }
    };
    let curBgMode = localStorage.getItem('theme_bg_mode') || 'auto';
    applyBgMode(curBgMode);
    let curDs = window.DataSaver ? (typeof window.DataSaver.getConfiguredLevel === 'function' ? window.DataSaver.getConfiguredLevel() : (window.DataSaver.getLevel ? window.DataSaver.getLevel() : 'off')) : (localStorage.getItem('data_saver_level') || 'off');
    updateDataSaverTrack(curDs);

    document.querySelectorAll('[data-mode-select]').forEach((btn) => {
      const curMode = root.getAttribute('data-theme') || 'dark';
      btn.classList.toggle('active', btn.getAttribute('data-mode-select') === curMode);
      btn.addEventListener('click', function () {
        const mode = this.getAttribute('data-mode-select');
        if (!mode) return;
        root.setAttribute('data-theme', mode);
        document.body.className = 'maintenance-body mode-' + mode + ' ' + (mode === 'light' ? 'light' : 'dark') + ' bg-mode-' + getEffectiveBgMode(curBgMode);
        document.cookie = 'theme_mode=' + encodeURIComponent(mode) + '; path=/; max-age=31536000';
        document.querySelectorAll('[data-mode-select]').forEach(b => b.classList.toggle('active', b.getAttribute('data-mode-select') === mode));
        savePreferenceToApi({ mode });
      });
    });

    document.querySelectorAll('[data-accent-select]').forEach((btn) => {
      const curAcc = root.getAttribute('data-theme-accent') || 'crimson';
      btn.classList.toggle('active', btn.getAttribute('data-accent-select') === curAcc);
      btn.addEventListener('click', function () {
        const accent = this.getAttribute('data-accent-select');
        if (!accent) return;
        root.setAttribute('data-theme-accent', accent);
        const map = accentMap[accent] || { main: accent, glow: 'rgba(225, 29, 72, 0.2)' };
        root.style.setProperty('--color-primary', map.main); root.style.setProperty('--primary-glow', map.glow);
        document.cookie = 'theme_accent=' + encodeURIComponent(accent) + '; path=/; max-age=31536000';
        document.querySelectorAll('[data-accent-select]').forEach(b => b.classList.toggle('active', b.getAttribute('data-accent-select') === accent));
        savePreferenceToApi({ accent });
      });
    });

    const bgSlider = document.getElementById('bg-mode-slider');
    if (bgSlider) bgSlider.addEventListener('input', function () { curBgMode = bgKeys[parseInt(this.value, 10)] || 'auto'; localStorage.setItem('theme_bg_mode', curBgMode); applyBgMode(curBgMode); });
    document.querySelectorAll('.perf-slider-tick[data-bg-idx]').forEach(t => t.addEventListener('click', function () { curBgMode = bgKeys[parseInt(this.getAttribute('data-bg-idx'), 10)] || 'auto'; localStorage.setItem('theme_bg_mode', curBgMode); applyBgMode(curBgMode); }));

    const dsSlider = document.getElementById('datasaver-slider'), dsAuto = document.getElementById('datasaver-auto-check');
    const setDsLevel = (lvl) => {
      if (window.DataSaver && typeof window.DataSaver.setLevel === 'function') {
        window.DataSaver.setLevel(lvl);
      } else {
        localStorage.setItem('data_saver_level', lvl);
        document.cookie = 'data_saver_level=' + encodeURIComponent(lvl) + '; path=/; max-age=31536000; SameSite=Lax';
      }
      updateDataSaverTrack(lvl); applyBgMode(curBgMode);
    };
    if (dsSlider) dsSlider.addEventListener('input', function () { if (dsAuto) dsAuto.checked = false; setDsLevel(dsKeys[parseInt(this.value, 10)] || 'off'); });
    document.querySelectorAll('.perf-slider-tick[data-ds-idx]').forEach(t => t.addEventListener('click', function () { if (dsAuto) dsAuto.checked = false; setDsLevel(dsKeys[parseInt(this.getAttribute('data-ds-idx'), 10)] || 'off'); }));
    if (dsAuto) dsAuto.addEventListener('change', function () { setDsLevel(this.checked ? 'auto' : (dsKeys[parseInt(dsSlider ? dsSlider.value : '0', 10)] || 'off')); });
  }

  async function savePreferenceToApi(prefs) {
    try {
      const endpoint = window.__appConfig?.api?.themePreferences || document.querySelector('[data-theme-preferences-url]')?.dataset.themePreferencesUrl || '';
      if (!endpoint) return;
      const csrfMeta = document.querySelector('meta[name="csrf-token"]'), csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
      await fetch(endpoint, { method: 'PUT', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' }, body: JSON.stringify(prefs) });
    } catch (e) {}
  }

  function initBypassCard() {
    const card = document.getElementById('bypass-prompt-card');
    if (!card) return;
    const btnProceed = document.getElementById('btn-proceed-site'), btnStay = document.getElementById('btn-stay-maintenance'), btnDismiss = document.getElementById('btn-dismiss-bypass'), rememberCheck = document.getElementById('bypass-remember-check');
    if (btnProceed) {
      btnProceed.addEventListener('click', async (e) => {
        e.preventDefault(); btnProceed.setAttribute('disabled', 'true'); btnProceed.classList.add('opacity-75');
        try {
          const endpoint = card.dataset.bypassUrl || window.__appConfig?.api?.maintenanceBypass || '';
          if (!endpoint) return;
          const csrfMeta = document.querySelector('meta[name="csrf-token"]'), csrf = csrfMeta ? csrfMeta.getAttribute('content') : '', remember = rememberCheck ? rememberCheck.checked : false;
          const res = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            body: JSON.stringify({ remember: remember }),
          });
          if (res.ok) {
            const json = await res.json();
            const payload = (json && typeof json === 'object' && json.data) ? json.data : json;
            const isBypassed = !!(json && (json.bypassed || (payload && payload.bypassed)));
            if (isBypassed) {
              const val = remember ? 'always' : 'session';
              document.cookie = 'maintenance_bypass=' + encodeURIComponent(val) + '; path=/;' + (remember ? ' max-age=31536000;' : '') + ' SameSite=Lax';
              const targetUrl = (payload && payload.redirect) || (json && json.redirect) || '/';
              window.location.replace(targetUrl);
              return;
            }
          }
        } catch (err) {} finally { btnProceed.removeAttribute('disabled'); btnProceed.classList.remove('opacity-75'); }
      });
    }
    if (btnStay) btnStay.addEventListener('click', (e) => { e.preventDefault(); card.style.display = 'none'; });
    if (btnDismiss) btnDismiss.addEventListener('click', (e) => { e.preventDefault(); card.style.display = 'none'; });
  }

  function initMouseSpotlight() {
    document.querySelectorAll('.glow-card').forEach((card) => {
      card.addEventListener('mousemove', (e) => {
        const rect = card.getBoundingClientRect();
        card.style.setProperty('--mouse-x', (e.clientX - rect.left) + 'px');
        card.style.setProperty('--mouse-y', (e.clientY - rect.top) + 'px');
      });
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initSakura(); initServerClock(); initCountdown(); initPolling(); initCustomizer(); initBypassCard(); initMouseSpotlight();
    const recheckBtn = document.getElementById('btn-recheck-status');
    if (recheckBtn) recheckBtn.addEventListener('click', (e) => { e.preventDefault(); checkMaintenanceStatus(true); });
  });
})();
