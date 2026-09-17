document.addEventListener('DOMContentLoaded', function () {
    const selectAllThreads = document.getElementById('select-all');
    if (selectAllThreads) {
        selectAllThreads.addEventListener('change', function () {
            document.querySelectorAll('.thread-checkbox').forEach(function (cb) {
                cb.checked = selectAllThreads.checked;
            });
        });
    }

    const selectAllPosts = document.getElementById('select-all-posts');
    if (selectAllPosts) {
        selectAllPosts.addEventListener('change', function () {
            document.querySelectorAll('.post-checkbox').forEach(function (cb) {
                cb.checked = selectAllPosts.checked;
            });
        });
    }

    const banScopeSelect = document.getElementById('ban-scope-select');
    const banCategoryContainer = document.getElementById('ban-category-container');
    if (banScopeSelect && banCategoryContainer) {
        const updateBanCategoryVisibility = function () {
            banCategoryContainer.hidden = (banScopeSelect.value === 'site');
        };
        banScopeSelect.addEventListener('change', updateBanCategoryVisibility);
        updateBanCategoryVisibility();
    }

    document.querySelectorAll('[data-confirm]').forEach(function (element) {
        element.addEventListener('click', function (e) {
            const message = element.getAttribute('data-confirm');
            if (!message) {
                return;
            }
            if (typeof window.Swal !== 'undefined') {
                e.preventDefault();
                e.stopPropagation();
                const swalMeta = document.querySelector('meta[data-swal-config]');
                const confirmYes = swalMeta?.getAttribute('data-swal-confirm-yes') || 'Yes';
                const cancelText = swalMeta?.getAttribute('data-swal-cancel') || 'Cancel';
                window.Swal.fire({
                    title: message,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    confirmButtonText: confirmYes,
                    cancelButtonText: cancelText
                }).then(function (result) {
                    if (result.isConfirmed) {
                        const formId = element.getAttribute('form');
                        if (formId) {
                            const targetForm = document.getElementById(formId);
                            if (targetForm) {
                                targetForm.submit();
                                return;
                            }
                        }
                        if (element.form) {
                            element.form.submit();
                        } else if (element.closest('form')) {
                            element.closest('form').submit();
                        }
                    }
                });
            }
        });
    });
});
