export class MailPreviewManager {
    constructor(dom, state) {
        this.dom = dom;
        this.state = state;
        this.previewDebounceTimer = null;
        this.currentAbortController = null;
        this.previewSequence = 0;
        this.lastRenderedHtml = '';
        this.previewDevice = 'desktop';
        this.previewFormat = 'html';
    }

    setPreviewDevice(device) {
        this.previewDevice = device;
        this.dom.previewIframe.style.maxWidth = device === 'mobile' ? '375px' : '600px';
    }

    setPreviewFormat(format) {
        this.previewFormat = format;
        if (format === 'html') {
            this.dom.previewIframe.style.display = 'block';
            this.dom.previewPlainText.style.display = 'none';
        } else {
            this.dom.previewIframe.style.display = 'none';
            this.dom.previewPlainText.style.display = 'block';
        }
    }

    schedulePreview(delay = 300) {
        clearTimeout(this.previewDebounceTimer);
        this.previewDebounceTimer = setTimeout(() => this.fetchPreview(), delay);
    }

    fetchPreview() {
        if (this.currentAbortController) {
            this.currentAbortController.abort();
        }
        this.currentAbortController = new AbortController();
        const thisSeq = ++this.previewSequence;

        const payload = {
            purpose: this.state.config.purpose,
            layout_id: this.state.layoutId,
            document: this.state.getCurrentDoc(),
            subject_translations: this.state.subjectTranslations,
            preheader_translations: this.state.preheaderTranslations,
            locale: this.state.currentLocale,
        };

        fetch(this.state.config.endpoints.preview, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            body: JSON.stringify(payload),
            signal: this.currentAbortController.signal,
        })
        .then(res => res.json())
        .then(data => {
            if (thisSeq !== this.previewSequence) return;

            if (data.success) {
                this.lastRenderedHtml = data.html || '';
                this.dom.previewIframe.srcdoc = data.html || '';
                this.dom.previewPlainText.textContent = data.plain_text || '';
            } else if (data.message && typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: this.state.config.translations.previewWarning || '',
                    text: data.message,
                    toast: true,
                    position: 'bottom-end',
                    showConfirmButton: false,
                    timer: 3000,
                });
            }
        })
        .catch(err => {
            if (err.name === 'AbortError') return;
        });
    }
}
