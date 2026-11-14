(function () {
    'use strict';

    function initCodeBlocks(root) {
        var container = root instanceof Element || root instanceof Document ? root : document;
        var preElements = container.querySelectorAll('pre');
        preElements.forEach(function (pre) {
            var code = pre.querySelector('code');
            if (!code || pre.querySelector('.code-copy-btn')) {
                return;
            }

            pre.classList.add('code-block-wrapper');

            var metaConfig = document.querySelector('[data-swal-config]');
            var copyLabel = metaConfig?.dataset?.labelCopyCode || '';
            var copiedLabel = metaConfig?.dataset?.labelCodeCopied || metaConfig?.dataset?.swalCopiedMsg || '';

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'code-copy-btn';
            btn.setAttribute('aria-label', copyLabel);
            btn.innerHTML = '<i class="fa-regular fa-copy" aria-hidden="true"></i>';

            btn.addEventListener('click', function () {
                var text = code.innerText || code.textContent || '';
                if (!navigator.clipboard) {
                    return;
                }

                navigator.clipboard.writeText(text).then(function () {
                    btn.innerHTML = '<i class="fa-solid fa-check text-emerald-400" aria-hidden="true"></i>';
                    setTimeout(function () {
                        btn.innerHTML = '<i class="fa-regular fa-copy" aria-hidden="true"></i>';
                    }, 2000);

                    if (window.Swal && typeof window.Swal.fire === 'function' && copiedLabel) {
                        window.Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: copiedLabel,
                            showConfirmButton: false,
                            timer: 1500
                        });
                    }
                }).catch(function () {
                    btn.innerHTML = '<i class="fa-solid fa-xmark text-rose-400" aria-hidden="true"></i>';
                    setTimeout(function () {
                        btn.innerHTML = '<i class="fa-regular fa-copy" aria-hidden="true"></i>';
                    }, 2000);
                });
            });

            pre.appendChild(btn);
        });
    }

    if (typeof window !== 'undefined') {
        window.initCodeBlocks = initCodeBlocks;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initCodeBlocks();
        });
    } else {
        initCodeBlocks();
    }

    document.addEventListener('htmx:after:swap', function (e) {
        initCodeBlocks(e.target instanceof Element ? e.target : document);
    });
})();
