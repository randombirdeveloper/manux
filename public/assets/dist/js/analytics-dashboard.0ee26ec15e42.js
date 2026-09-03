(function () {
    'use strict';

    var root = document.querySelector('[data-analytics-dashboard]');
    if (!root) {
        return;
    }

    function renderRows(target, rows, formatter) {
        target.replaceChildren();
        rows.forEach(function (row) {
            var item = document.createElement('div');
            item.className = 'flex items-center justify-between rounded-lg bg-dark-bg px-3 py-2 text-sm';
            var values = formatter(row);
            var label = document.createElement('span');
            var count = document.createElement('strong');
            label.textContent = values[0];
            count.textContent = values[1];
            item.append(label, count);
            target.appendChild(item);
        });
    }

    fetch(root.dataset.url, { headers: { Accept: 'application/json' } })
        .then(function (response) { return response.json(); })
        .then(function (payload) {
            var data = payload.data;
            root.querySelector('[data-analytics-dau]').textContent = String(data.traffic.dau);
            root.querySelector('[data-analytics-mau]').textContent = String(data.traffic.mau);
            root.querySelector('[data-analytics-conversion]').textContent = String(data.conversion_rate) + '%';
            renderRows(root.querySelector('[data-analytics-search]'), data.search_opportunities, function (row) { return [row.query, String(row.searches)]; });
            renderRows(root.querySelector('[data-analytics-categories]'), data.categories, function (row) { return [row.name, String(row.posts)]; });
            if (window.ApexCharts) {
                new window.ApexCharts(root.querySelector('[data-analytics-chart]'), {
                    chart: { type: 'area', height: 320, toolbar: { show: false } },
                    theme: { mode: 'dark' },
                    xaxis: { categories: data.traffic.timeline.map(function (row) { return row.date; }) },
                    series: [
                        { name: root.dataset.usersLabel, data: data.traffic.timeline.map(function (row) { return row.users; }) },
                        { name: root.dataset.threadsLabel, data: data.traffic.timeline.map(function (row) { return row.threads; }) },
                        { name: root.dataset.postsLabel, data: data.traffic.timeline.map(function (row) { return row.posts; }) }
                    ]
                }).render();
            }
        })
        .catch(function () { return null; });
}());
