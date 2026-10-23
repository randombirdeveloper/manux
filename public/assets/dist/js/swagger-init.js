function initSwaggerUi() {
    var el = document.getElementById('swagger-ui');
    if (!el || typeof SwaggerUIBundle === 'undefined') return;
    var specUrl = el.dataset.specUrl || '/docs/spec';
    window.ui = SwaggerUIBundle({
        url: specUrl,
        dom_id: '#swagger-ui',
        deepLinking: true,
        presets: [
            SwaggerUIBundle.presets.apis,
            SwaggerUIStandalonePreset
        ],
        plugins: [
            SwaggerUIBundle.plugins.DownloadUrl
        ],
        layout: 'StandaloneLayout'
    });
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSwaggerUi);
} else {
    initSwaggerUi();
}
