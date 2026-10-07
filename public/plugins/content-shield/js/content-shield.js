(function () {
    'use strict';

    function init() {
        document.addEventListener('click', handleToggleContent);
        initSandbox();
    }

    function handleToggleContent(e) {
        const btn = e.target.closest('.btn-toggle-shield-content');
        if (!btn) return;

        e.preventDefault();
        const targetId = btn.getAttribute('data-target');
        if (!targetId) return;

        const targetEl = document.getElementById(targetId);
        if (!targetEl) return;

        const isHidden = targetEl.classList.contains('content-shield-masked--hidden');
        const showText = btn.getAttribute('data-show-text') || '';
        const hideText = btn.getAttribute('data-hide-text') || '';
        const span = btn.querySelector('span');
        const icon = btn.querySelector('i');

        if (isHidden) {
            targetEl.classList.remove('content-shield-masked--hidden');
            if (span) span.textContent = hideText;
            if (icon) {
                icon.className = 'fa-solid fa-eye-slash mr-1';
            }
        } else {
            targetEl.classList.add('content-shield-masked--hidden');
            if (span) span.textContent = showText;
            if (icon) {
                icon.className = 'fa-solid fa-eye mr-1';
            }
        }
    }

    function initSandbox() {
        const sandboxForm = document.getElementById('shield-sandbox-form');
        const sandboxInput = document.getElementById('shield-sandbox-input');
        if (!sandboxForm || !sandboxInput) return;

        let debounceTimer = null;

        function runAnalysis() {
            const text = sandboxInput.value.trim();
            if (text === '') return;

            const resultsContainer = document.getElementById('shield-sandbox-results');
            if (resultsContainer) {
                resultsContainer.style.opacity = '0.5';
            }

            const endpoint = sandboxInput.dataset.analyzeUrl || window.__appConfig?.api?.contentShieldAnalyze || '';
            if (!endpoint) return;

            fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ text: text })
            })
            .then(function (res) {
                return res.json();
            })
            .then(function (data) {
                if (resultsContainer) {
                    resultsContainer.style.opacity = '1';
                }
                renderSandboxResults(data);
            })
            .catch(function () {
                if (resultsContainer) {
                    resultsContainer.style.opacity = '1';
                }
            });
        }

        sandboxForm.addEventListener('submit', function (e) {
            e.preventDefault();
            runAnalysis();
        });

        sandboxInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runAnalysis, 400);
        });
    }

    function renderSandboxResults(data) {
        const stepNorm = document.getElementById('sandbox-step-normalized');
        const stepRules = document.getElementById('sandbox-step-rules');
        const stepScoreText = document.getElementById('sandbox-step-score-text');
        const stepScoreFill = document.getElementById('sandbox-step-score-fill');
        const stepPreview = document.getElementById('sandbox-step-preview');

        if (stepNorm) {
            stepNorm.textContent = data.normalized || '-';
        }

        if (stepRules) {
            if (!data.detected || !data.matches || data.matches.length === 0) {
                stepRules.innerHTML = '<span class="text-xs text-emerald-400 font-semibold"><i class="fa-solid fa-check-circle mr-1"></i>Temiz (İhlal Tespit Edilmedi)</span>';
            } else {
                stepRules.innerHTML = data.matches.map(function (m) {
                    return `<span class="px-2 py-1 rounded text-xs bg-rose-500/15 text-rose-300 border border-rose-500/30 inline-flex items-center gap-1 font-mono">
                        <i class="fa-solid fa-triangle-exclamation text-[10px]"></i>
                        ${escapeHtml(m.matched_word)} (Severity: ${m.severity})
                    </span>`;
                }).join(' ');
            }
        }

        const score = data.score || 0;
        if (stepScoreText) {
            stepScoreText.textContent = score + '/100 (' + (data.suggested_action || 'none') + ')';
        }

        if (stepScoreFill) {
            stepScoreFill.style.width = score + '%';
            if (score >= 70) {
                stepScoreFill.style.background = '#f43f5e';
            } else if (score >= 40) {
                stepScoreFill.style.background = '#f59e0b';
            } else {
                stepScoreFill.style.background = '#10b981';
            }
        }

        if (stepPreview) {
            if (data.card_preview_html) {
                stepPreview.innerHTML = data.card_preview_html;
            } else {
                stepPreview.innerHTML = '<div class="p-4 rounded-xl border border-white/10 bg-white/[0.02] text-xs text-muted text-center">İhlal olmadığı için uyarı kartı oluşturulmayacak.</div>';
            }
        }
    }

    function escapeHtml(str) {
        return (str || '').replace(/[&<>"']/g, function (m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
