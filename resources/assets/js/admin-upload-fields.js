document.addEventListener('DOMContentLoaded', () => {
    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(2) + ' MB';
    }

    document.querySelectorAll('.fb-upload-zone').forEach(zone => {
        const input = zone.querySelector('.fb-upload-input');
        const idle = zone.querySelector('.fb-upload-idle');
        const filled = zone.querySelector('.fb-upload-filled');
        if (!input || !idle || !filled) return;

        const thumb = filled.querySelector('.fb-upload-thumb');
        const fileIcon = filled.querySelector('.fb-upload-file-icon');
        const fname = filled.querySelector('.fb-upload-fname');
        const fsize = filled.querySelector('.fb-upload-fsize');
        const removeBtn = filled.querySelector('.fb-upload-remove');

        function showFilled(file) {
            idle.classList.add('hidden');
            filled.classList.remove('hidden');
            if (fname) fname.textContent = file.name;
            if (fsize) fsize.textContent = formatSize(file.size);

            const isImage = file.type.startsWith('image/');
            if (isImage && thumb) {
                const reader = new FileReader();
                reader.onload = e => {
                    thumb.src = e.target.result;
                    thumb.classList.remove('hidden');
                    if (fileIcon) fileIcon.classList.add('hidden');
                };
                reader.readAsDataURL(file);
            } else {
                if (thumb) thumb.classList.add('hidden');
                if (fileIcon) fileIcon.classList.remove('hidden');
            }

            zone.classList.add('fb-upload-filled-state');
        }

        function reset() {
            input.value = '';
            idle.classList.remove('hidden');
            filled.classList.add('hidden');
            if (thumb) { thumb.src = ''; thumb.classList.remove('hidden'); }
            if (fileIcon) fileIcon.classList.add('hidden');
            zone.classList.remove('fb-upload-filled-state');
        }

        input.addEventListener('change', () => {
            if (input.files && input.files[0]) {
                showFilled(input.files[0]);
            }
        });

        if (removeBtn) {
            removeBtn.addEventListener('click', e => {
                e.preventDefault();
                e.stopPropagation();
                reset();
            });
        }

        let dragCounter = 0;
        zone.addEventListener('dragenter', e => {
            e.preventDefault();
            dragCounter++;
            zone.classList.add('is-dragover');
        });
        zone.addEventListener('dragleave', e => {
            e.preventDefault();
            dragCounter--;
            if (dragCounter <= 0) {
                dragCounter = 0;
                zone.classList.remove('is-dragover');
            }
        });
        zone.addEventListener('dragover', e => e.preventDefault());
        zone.addEventListener('drop', e => {
            e.preventDefault();
            dragCounter = 0;
            zone.classList.remove('is-dragover');
            if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                input.files = e.dataTransfer.files;
                showFilled(e.dataTransfer.files[0]);
            }
        });
    });

    document.querySelectorAll('[data-upload-zone]').forEach(zone => {
        const fileInput = zone.querySelector('input[type="file"]');
        const previewContainer = zone.querySelector('[data-upload-preview]');
        if (!fileInput) return;

        zone.addEventListener('dragover', (e) => {
            e.preventDefault();
            zone.classList.add('border-brand-500', 'bg-brand-500/5');
        });

        zone.addEventListener('dragleave', () => {
            zone.classList.remove('border-brand-500', 'bg-brand-500/5');
        });

        zone.addEventListener('drop', (e) => {
            e.preventDefault();
            zone.classList.remove('border-brand-500', 'bg-brand-500/5');
            if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                if (previewContainer && fileInput.files[0]) {
                    previewContainer.replaceChildren();
                    if (fileInput.files[0].type.startsWith('image/')) {
                        const img = document.createElement('img');
                        img.classList.add('max-h-32', 'rounded-lg', 'object-cover', 'border', 'border-dark-border');
                        const reader = new FileReader();
                        reader.onload = ev => { img.src = ev.target.result; };
                        reader.readAsDataURL(fileInput.files[0]);
                        previewContainer.appendChild(img);
                    }
                }
            }
        });

        fileInput.addEventListener('change', () => {
            if (fileInput.files && fileInput.files[0] && previewContainer) {
                previewContainer.replaceChildren();
                if (fileInput.files[0].type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.classList.add('max-h-32', 'rounded-lg', 'object-cover', 'border', 'border-dark-border');
                    const reader = new FileReader();
                    reader.onload = ev => { img.src = ev.target.result; };
                    reader.readAsDataURL(fileInput.files[0]);
                    previewContainer.appendChild(img);
                }
            }
        });
    });
});
