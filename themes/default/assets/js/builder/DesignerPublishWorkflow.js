export class DesignerPublishWorkflow {
  constructor(apiClient, panel, canPublish = false) {
    this.apiClient = apiClient;
    this.panel = panel;
    this.canPublish = canPublish;
    this.isSaving = false;
    this.pendingSave = false;
    this.saveTimeout = null;
    this.hasChanges = false;
  }

  setSaveStatus(status, text) {
    const badge = this.panel?.querySelector('#designer-save-status');
    if (!badge) return;
    badge.dataset.status = status;
    const iconMap = {
      saved: 'fa-circle-check',
      saving: 'fa-spinner fa-spin',
      publishing: 'fa-cloud-arrow-up',
      error: 'fa-triangle-exclamation',
      conflict: 'fa-triangle-exclamation',
      loading: 'fa-circle-notch fa-spin',
    };
    const icon = iconMap[status] || 'fa-circle-info';
    badge.innerHTML = `<i class="fa-solid ${icon}"></i> <span>${text}</span>`;
  }

  triggerAutoSave(draft, onSaved) {
    this.hasChanges = true;
    this.setSaveStatus('saving', window.ForumDesignerI18n?.status_saving || '');
    clearTimeout(this.saveTimeout);
    this.saveTimeout = setTimeout(() => this.saveDraft(draft, onSaved), 800);
  }

  async saveDraft(draft, onSaved) {
    if (!draft) return;
    if (this.isSaving) {
      this.pendingSave = true;
      return;
    }
    this.isSaving = true;
    this.pendingSave = false;
    try {
      const response = await this.apiClient.saveDraft(draft);
      if (!response) return;
      if (response.status === 409) {
        try {
          const checkRes = await this.apiClient.fetchDraftStatus(draft.id);
          const serverVer = checkRes?.data?.draft_version;
          if (serverVer && parseInt(serverVer, 10) !== parseInt(draft.draft_version, 10)) {
            draft.draft_version = parseInt(serverVer, 10);
            draft.expected_version = draft.draft_version;
            const retryResp = await this.apiClient.saveDraft(draft);
            if (retryResp && retryResp.ok) {
              const retryData = await retryResp.json();
              const payload = retryData?.data || retryData;
              if (payload?.draft_version) {
                draft.draft_version = parseInt(payload.draft_version, 10);
                draft.expected_version = draft.draft_version;
              }
              this.hasChanges = false;
              this.setSaveStatus('saved', window.ForumDesignerI18n?.status_saved || '');
              if (typeof onSaved === 'function') onSaved(draft);
              return;
            }
          }
        } catch (_) {}
        this.setSaveStatus('conflict', window.ForumDesignerI18n?.status_conflict || '');
        if (window.Swal) {
          const result = await window.Swal.fire({
            icon: 'warning',
            title: window.ForumDesignerI18n?.conflict_title || '',
            text: window.ForumDesignerI18n?.conflict_text || '',
            showCancelButton: true,
            confirmButtonText: window.ForumDesignerI18n?.conflict_resolve_btn || '',
            cancelButtonText: window.ForumDesignerI18n?.cancel_btn || '',
          });
          if (result.isConfirmed) await this.resolveConflict(draft, onSaved);
        }
        return;
      }
      const res = await response.json();
      const payload = res?.data || res;
      if (payload && payload.draft_version) {
        draft.draft_version = parseInt(payload.draft_version, 10);
        draft.expected_version = draft.draft_version;
      }
      const designerI18n = typeof window !== 'undefined' ? (window.ForumDesignerI18n || {}) : {};
      this.hasChanges = false;
      this.setSaveStatus('saved', designerI18n?.status_saved || '');
      if (typeof onSaved === 'function') onSaved(draft);
    } catch (_) {
      const designerI18n = typeof window !== 'undefined' ? (window.ForumDesignerI18n || {}) : {};
      this.setSaveStatus('error', designerI18n?.status_save_error || '');
    } finally {
      this.isSaving = false;
      if (this.pendingSave) {
        this.pendingSave = false;
        this.triggerAutoSave(draft, onSaved);
      }
    }
  }

  async resolveConflict(draft, onSaved) {
    try {
      const res = await this.apiClient.fetchDraftStatus(draft?.id);
      const payload = res?.data || res;
      if (payload && payload.draft_version) {
        draft.draft_version = parseInt(payload.draft_version, 10);
        draft.expected_version = draft.draft_version;
        await this.saveDraft(draft, onSaved);
      }
    } catch (_) {
      this.setSaveStatus('error', window.ForumDesignerI18n?.status_save_error || '');
    }
  }

  async publish(draft) {
    if (!this.canPublish || !draft) return;
    if (window.Swal) {
      const confirm = await window.Swal.fire({
        icon: 'question',
        title: window.ForumDesignerI18n?.publish_confirm_title || '',
        text: window.ForumDesignerI18n?.publish_confirm_text || '',
        showCancelButton: true,
        confirmButtonText: window.ForumDesignerI18n?.publish_confirm_btn || '',
        cancelButtonText: window.ForumDesignerI18n?.cancel_btn || '',
      });
      if (!confirm.isConfirmed) return;
    }
    try {
      this.setSaveStatus('publishing', window.ForumDesignerI18n?.status_publishing || '');
      const res = await this.apiClient.publishDraft(draft.id, window.ForumDesignerI18n?.publish_note || '');
      if (res?.error) throw new Error(res.message || (window.ForumDesignerI18n?.publish_failed || ''));
      if (window.Swal) {
        await window.Swal.fire({
          icon: 'success',
          title: window.ForumDesignerI18n?.publish_success_title || '',
          text: window.ForumDesignerI18n?.publish_success_text || '',
          timer: 1500,
          showConfirmButton: false,
        });
      }
      window.location.reload();
    } catch (err) {
      if (window.Swal) window.Swal.fire({ icon: 'error', title: window.ForumDesignerI18n?.publish_error_title || '', text: err.message });
      this.setSaveStatus('error', window.ForumDesignerI18n?.status_publish_error || '');
    }
  }

  async preview(draft, saveDraftFn = null) {
    if (!draft) return;
    try {
      if (this.hasChanges) {
        if (typeof saveDraftFn === 'function') await saveDraftFn(draft);
        else await this.saveDraft(draft);
      }
      const res = await this.apiClient.previewDraft(draft.id);
      if (res?.preview_url) {
        const win = window.open(res.preview_url, '_blank');
        if (!win || win.closed || typeof win.closed === 'undefined') {
          window.location.href = res.preview_url;
        }
      }
    } catch (_) {
      this.setSaveStatus('error', window.ForumDesignerI18n?.status_save_error || '');
    }
  }
}
