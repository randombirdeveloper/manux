export class MailApiActions {
    constructor(state) {
        this.state = state;
    }

    getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    saveDraft() {
        const payload = {
            layout_id: this.state.layoutId,
            subject_translations: this.state.subjectTranslations,
            preheader_translations: this.state.preheaderTranslations,
            documents: this.state.documents,
        };

        fetch(this.state.config.endpoints.saveDraft, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': this.getCsrfToken(),
            },
            body: JSON.stringify(payload),
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: data.message,
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2000,
                    });
                }
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: this.state.config.translations.error || '',
                        text: data.message || this.state.config.translations.draftSaveFailed || '',
                    });
                }
            }
        })
        .catch(err => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: this.state.config.translations.error || '', text: err.message });
            }
        });
    }

    publishDraft() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: this.state.config.translations.confirmPublish,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: this.state.config.translations.publish || '',
                cancelButtonText: this.state.config.translations.cancel,
            }).then(result => {
                if (result.isConfirmed) {
                    this.executePublish();
                }
            });
        } else {
            this.executePublish();
        }
    }

    executePublish() {
        const payload = {
            layout_id: this.state.layoutId,
            subject_translations: this.state.subjectTranslations,
            preheader_translations: this.state.preheaderTranslations,
            documents: this.state.documents,
        };

        fetch(this.state.config.endpoints.publish, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': this.getCsrfToken(),
            },
            body: JSON.stringify(payload),
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: data.message,
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    window.location.reload();
                }
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: this.state.config.translations.publishError || '',
                        text: data.message,
                    });
                }
            }
        })
        .catch(err => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: this.state.config.translations.error || '', text: err.message });
            }
        });
    }

    openTestSendModal() {
        if (typeof Swal === 'undefined') return;

        Swal.fire({
            title: this.state.config.translations.sendTest,
            input: 'email',
            inputLabel: this.state.config.translations.recipientEmail,
            inputPlaceholder: 'ornek@alanadi.com',
            showCancelButton: true,
            confirmButtonText: this.state.config.translations.sendTest,
            cancelButtonText: this.state.config.translations.cancel,
            showLoaderOnConfirm: true,
            preConfirm: (email) => {
                return fetch(this.state.config.endpoints.sendTest, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': this.getCsrfToken(),
                    },
                    body: JSON.stringify({
                        recipient: email,
                        purpose: this.state.config.purpose,
                        template_id: this.state.config.templateId,
                        locale: this.state.currentLocale,
                    }),
                })
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(json => { throw new Error(json.message || this.state.config.translations.sendFailed || ''); });
                    }
                    return response.json();
                })
                .catch(error => {
                    Swal.showValidationMessage(error.message);
                });
            },
            allowOutsideClick: () => !Swal.isLoading(),
        }).then((result) => {
            if (result.isConfirmed && result.value && result.value.success) {
                Swal.fire({
                    icon: 'success',
                    title: result.value.message,
                    timer: 2500,
                    showConfirmButton: false,
                });
            }
        });
    }
}
