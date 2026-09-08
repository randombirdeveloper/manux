document.addEventListener('DOMContentLoaded', function() {
    var btn = document.getElementById('mobile-menu-toggle');
    var menu = document.getElementById('mobile-nav-menu');
    if (btn && menu) {
        btn.addEventListener('click', function() {
            var isHidden = menu.classList.toggle('hidden');
            btn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
                btn.setAttribute('aria-expanded', 'false');
                btn.focus();
            }
        });
    }
});
