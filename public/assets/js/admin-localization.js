document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('localization-form');
    var urlMode = document.getElementById('url_mode');
    var fixedUrlGroup = document.getElementById('fixed_url_lang_group');
    var dateMode = document.getElementById('date_mode');
    var fixedDateGroup = document.getElementById('fixed_date_locale_group');
    var dateStyleGroup = document.getElementById('date_style_group');
    var dateNumericPatternGroup = document.getElementById('date_numeric_pattern_group');
    var btnPreview = document.getElementById('btn-preview');
    var badge = document.getElementById('preview-status-badge');
    var urlsContainer = document.getElementById('preview-urls-container');
    var datesContainer = document.getElementById('preview-dates-container');

    if (!urlMode || !dateMode) {
        return;
    }

    function toggleDependentFields() {
        if (fixedUrlGroup) {
            fixedUrlGroup.classList.toggle('hidden', urlMode.value !== 'fixed');
        }

        if (fixedDateGroup && dateStyleGroup && dateNumericPatternGroup) {
            if (dateMode.value === 'fixed_locale') {
                fixedDateGroup.classList.remove('hidden');
                dateStyleGroup.classList.remove('hidden');
                dateNumericPatternGroup.classList.add('hidden');
            } else if (dateMode.value === 'numeric') {
                fixedDateGroup.classList.add('hidden');
                dateStyleGroup.classList.add('hidden');
                dateNumericPatternGroup.classList.remove('hidden');
            } else {
                fixedDateGroup.classList.add('hidden');
                dateStyleGroup.classList.remove('hidden');
                dateNumericPatternGroup.classList.add('hidden');
            }
        }
    }

    urlMode.addEventListener('change', toggleDependentFields);
    dateMode.addEventListener('change', toggleDependentFields);
    toggleDependentFields();

    function renderUrlSamples(samples) {
        if (!urlsContainer || !samples) return;
        urlsContainer.textContent = '';

        for (var key in samples) {
            if (!Object.prototype.hasOwnProperty.call(samples, key)) continue;
            var s = samples[key];
            var card = document.createElement('div');
            card.className = 'bg-dark-bg p-2.5 rounded-lg border border-dark-border/60 space-y-1.5';

            var title = document.createElement('div');
            title.className = 'text-[11px] font-sans font-bold text-white';
            title.textContent = s.label || key;
            card.appendChild(title);

            var grid = document.createElement('div');
            grid.className = 'grid grid-cols-1 gap-1 text-[11px]';

            for (var lk in s) {
                if (lk === 'label' || !Object.prototype.hasOwnProperty.call(s, lk)) continue;
                var row = document.createElement('div');
                row.className = 'flex items-center gap-2';

                var prefix = document.createElement('span');
                prefix.className = 'w-6 text-[10px] text-brand-400 font-bold';
                prefix.textContent = lk.toUpperCase() + ':';
                row.appendChild(prefix);

                var value = document.createElement('span');
                value.className = 'text-dark-muted truncate';
                value.textContent = s[lk] || '';
                row.appendChild(value);

                grid.appendChild(row);
            }

            card.appendChild(grid);
            urlsContainer.appendChild(card);
        }
    }

    function renderDateSamples(samples) {
        if (!datesContainer || !samples) return;
        datesContainer.textContent = '';

        for (var dKey in samples) {
            if (!Object.prototype.hasOwnProperty.call(samples, dKey)) continue;
            var d = samples[dKey];
            var card = document.createElement('div');
            card.className = 'bg-dark-bg p-2.5 rounded-lg border border-dark-border/60 space-y-1';

            var title = document.createElement('div');
            title.className = 'text-[11px] font-bold text-white';
            title.textContent = d.label || dKey;
            card.appendChild(title);

            var grid = document.createElement('div');
            grid.className = 'grid grid-cols-1 md:grid-cols-3 gap-2 text-[11px]';

            for (var dLk in d) {
                if (dLk === 'label' || !Object.prototype.hasOwnProperty.call(d, dLk)) continue;
                var col = document.createElement('div');
                col.className = 'text-dark-muted truncate';

                var prefix = document.createElement('span');
                prefix.className = 'font-bold text-brand-400';
                prefix.textContent = dLk.toUpperCase() + ': ';
                col.appendChild(prefix);

                var valText = document.createTextNode(d[dLk] || '');
                col.appendChild(valText);

                grid.appendChild(col);
            }

            card.appendChild(grid);
            datesContainer.appendChild(card);
        }
    }

    function fetchPreview() {
        if (!form) return;
        var previewUrl = form.getAttribute('data-preview-url') || '';
        if (!previewUrl) return;

        var formData = new FormData(form);
        var data = {};
        formData.forEach(function(val, key) { data[key] = val; });

        if (badge) {
            badge.textContent = badge.getAttribute('data-text-updating') || 'Updating...';
            badge.className = 'text-[10px] font-mono px-2 py-0.5 rounded bg-amber-500/10 text-amber-400 border border-amber-500/20';
        }

        fetch(previewUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        })
        .then(function(res) { return res.json(); })
        .then(function(preview) {
            if (!preview || !preview.url_samples) return;
            renderUrlSamples(preview.url_samples);
            renderDateSamples(preview.date_samples);

            if (badge) {
                badge.textContent = badge.getAttribute('data-text-current') || 'Current';
                badge.className = 'text-[10px] font-mono px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20';
            }
        })
        .catch(function() {
            if (badge) {
                badge.textContent = badge.getAttribute('data-text-error') || 'Error';
                badge.className = 'text-[10px] font-mono px-2 py-0.5 rounded bg-rose-500/10 text-rose-400 border border-rose-500/20';
            }
        });
    }

    if (btnPreview) {
        btnPreview.addEventListener('click', fetchPreview);
    }

    form.querySelectorAll('select').forEach(function(sel) {
        sel.addEventListener('change', fetchPreview);
    });
});
