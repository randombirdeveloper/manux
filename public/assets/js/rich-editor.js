document.addEventListener('DOMContentLoaded', function() {
    var editors = document.querySelectorAll('[data-rich-editor]');
    editors.forEach(function(editor) {
        var textarea = editor.querySelector('textarea');
        if (!textarea) return;

        var uploadUrl = editor.dataset.uploadUrl || '/api/v1/uploads';
        var previewContainer = editor.querySelector('[data-editor-preview]');

        var boldBtn = editor.querySelector('[data-editor-action="bold"]');
        var italicBtn = editor.querySelector('[data-editor-action="italic"]');
        var codeBtn = editor.querySelector('[data-editor-action="code"]');
        var quoteBtn = editor.querySelector('[data-editor-action="quote"]');
        var linkBtn = editor.querySelector('[data-editor-action="link"]');
        var headingBtn = editor.querySelector('[data-editor-action="heading"]');
        var previewBtn = editor.querySelector('[data-editor-action="preview"]');

        if (boldBtn) {
            boldBtn.addEventListener('click', function() { wrapSelection(textarea, '**', '**'); });
        }
        if (italicBtn) {
            italicBtn.addEventListener('click', function() { wrapSelection(textarea, '*', '*'); });
        }
        if (codeBtn) {
            codeBtn.addEventListener('click', function() { wrapSelection(textarea, '`', '`'); });
        }
        if (quoteBtn) {
            quoteBtn.addEventListener('click', function() { wrapSelection(textarea, '> ', ''); });
        }
        if (linkBtn) {
            linkBtn.addEventListener('click', function() { wrapSelection(textarea, '[', '](https://)'); });
        }
        if (headingBtn) {
            headingBtn.addEventListener('click', function() { wrapSelection(textarea, '### ', ''); });
        }

        if (previewBtn && previewContainer) {
            previewBtn.addEventListener('click', function() {
                if (previewContainer.classList.contains('hidden')) {
                    previewContainer.innerHTML = formatMarkdownPreview(textarea.value);
                    previewContainer.classList.remove('hidden');
                    textarea.classList.add('hidden');
                } else {
                    previewContainer.classList.add('hidden');
                    textarea.classList.remove('hidden');
                }
            });
        }

        textarea.addEventListener('dragover', function(e) {
            e.preventDefault();
            textarea.classList.add('border-indigo-500');
        });

        textarea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            textarea.classList.remove('border-indigo-500');
        });

        textarea.addEventListener('drop', function(e) {
            e.preventDefault();
            textarea.classList.remove('border-indigo-500');

            var files = e.dataTransfer.files;
            if (!files || files.length === 0) return;

            for (var i = 0; i < files.length; i++) {
                handleFileUpload(files[i], textarea, uploadUrl, editor);
            }
        });
    });

    function wrapSelection(textarea, before, after) {
        var start = textarea.selectionStart;
        var end = textarea.selectionEnd;
        var text = textarea.value;
        var selected = text.substring(start, end);
        var replacement = before + selected + after;
        textarea.value = text.substring(0, start) + replacement + text.substring(end);
        textarea.focus();
        textarea.selectionStart = start + before.length;
        textarea.selectionEnd = end + before.length;
    }

    function formatMarkdownPreview(text) {
        var safe = text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        return safe
            .replace(/^### (.*$)/gim, '<h3>$1</h3>')
            .replace(/^## (.*$)/gim, '<h2>$1</h2>')
            .replace(/^# (.*$)/gim, '<h1>$1</h1>')
            .replace(/\*\*(.*)\*\*/gim, '<strong>$1</strong>')
            .replace(/\*(.*)\*/gim, '<em>$1</em>')
            .replace(/!\[(.*?)\]\((.*?)\)/gim, "<img alt='$1' src='$2' class='max-w-full h-auto rounded' />")
            .replace(/\[(.*?)\]\((.*?)\)/gim, "<a href='$2' target='_blank' class='text-indigo-600 underline'>$1</a>")
            .replace(/\n/g, '<br />');
    }

    function handleFileUpload(file, textarea, uploadUrl, editor) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var base64 = e.target.result.split(',')[1];
            fetch(uploadUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    filename: file.name,
                    content_base64: base64
                })
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data && data.data && data.data.url) {
                    var tag = '\n![' + file.name + '](' + data.data.url + ')\n';
                    wrapSelection(textarea, tag, '');
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'success',
                            title: editor.dataset.swalSuccessTitle || 'Success',
                            text: editor.dataset.swalSuccessText || 'Image uploaded'
                        });
                    }
                } else if (window.Swal) {
                    Swal.fire({
                        icon: 'error',
                        title: editor.dataset.swalErrorTitle || 'Error',
                        text: (data && data.error) ? data.error : 'Upload failed'
                    });
                }
            });
        };
        reader.readAsDataURL(file);
    }
});
