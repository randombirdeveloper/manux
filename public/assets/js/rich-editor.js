document.addEventListener('DOMContentLoaded', function() {
    var editors = document.querySelectorAll('[data-rich-editor]');
    editors.forEach(function(editor) {
        var textarea = editor.querySelector('textarea');
        if (!textarea) return;

        var boldBtn = editor.querySelector('[data-editor-action="bold"]');
        var italicBtn = editor.querySelector('[data-editor-action="italic"]');
        var codeBtn = editor.querySelector('[data-editor-action="code"]');

        if (boldBtn) {
            boldBtn.addEventListener('click', function() {
                wrapSelection(textarea, '**', '**');
            });
        }
        if (italicBtn) {
            italicBtn.addEventListener('click', function() {
                wrapSelection(textarea, '*', '*');
            });
        }
        if (codeBtn) {
            codeBtn.addEventListener('click', function() {
                wrapSelection(textarea, '`', '`');
            });
        }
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
});
