export class DesignerApiClient {
  constructor(options = {}) {
    this.csrfToken = options.csrfToken || '';
    this.catalogEndpoint = options.catalogEndpoint || '';
    this.draftsEndpoint = options.draftsEndpoint || '';
    this.categoriesEndpoint = options.categoriesEndpoint || '';
    this.translationsEndpoint = options.translationsEndpoint || '/api/v1/translations/overrides';
    this.previewFragmentEndpoint = options.previewFragmentEndpoint || '/api/v1/forum-design/preview-fragment';
  }

  getHeaders(extra = {}) {
    const headers = Object.assign({ 'Content-Type': 'application/json', Accept: 'application/json' }, extra);
    if (this.csrfToken) {
      headers['X-CSRF-Token'] = this.csrfToken;
    }
    return headers;
  }

  draftUrl(draftId, action = '') {
    const base = this.draftsEndpoint ? `${this.draftsEndpoint}/${encodeURIComponent(String(draftId || 0))}` : '';
    return action ? `${base}/${action}` : base;
  }

  async fetchInitialData(tenantId, theme) {
    const [catRes, draftRes] = await Promise.all([
      fetch(this.catalogEndpoint, { headers: { Accept: 'application/json' } }).then((r) => r.json()).catch(() => null),
      fetch(this.draftsEndpoint, { headers: { Accept: 'application/json' } }).then((r) => r.json()).catch(() => null),
    ]);

    const catPayload = catRes?.data || catRes || {};
    const catalog = Array.isArray(catPayload) ? catPayload : (Array.isArray(catPayload.catalog) ? catPayload.catalog : []);
    const rawCategories = Array.isArray(catPayload.categories) ? catPayload.categories : [];

    let draft = null;
    if (draftRes && draftRes.data) {
      draft = draftRes.data;
    } else {
      const createRes = await fetch(this.draftsEndpoint, {
        method: 'POST',
        headers: this.getHeaders(),
        body: JSON.stringify({ tenant_id: tenantId, theme }),
      }).then((r) => r.json()).catch(() => null);
      draft = createRes?.data || { draft_version: 1, documents: { shell: { nodes: [] } } };
    }

    return { catalog, rawCategories, draft };
  }

  async fetchCategories() {
    if (!this.categoriesEndpoint) return [];
    const res = await fetch(this.categoriesEndpoint, { headers: { Accept: 'application/json' } }).then((r) => r.json());
    return Array.isArray(res?.data) ? res.data : [];
  }

  async updateCategory(categoryId, payload) {
    if (!this.categoriesEndpoint || !categoryId) return null;
    return fetch(`${this.categoriesEndpoint}/${encodeURIComponent(String(categoryId))}`, {
      method: 'PUT',
      headers: this.getHeaders(),
      body: JSON.stringify(payload),
    }).then((r) => r.json()).catch(() => null);
  }

  async saveDraft(draft) {
    const url = this.draftUrl(draft?.id);
    if (!url || !draft) return null;
    const currentVer = parseInt(draft.draft_version, 10) || 1;
    draft.draft_version = currentVer;
    draft.expected_version = currentVer;

    const response = await fetch(url, {
      method: 'PUT',
      headers: this.getHeaders({
        'X-Expected-Version': String(currentVer),
      }),
      body: JSON.stringify(draft),
    });

    return response;
  }

  async fetchDraftStatus(draftId) {
    const url = this.draftUrl(draftId);
    if (!url) return null;
    return fetch(url, { headers: this.getHeaders() }).then((r) => r.json()).catch(() => null);
  }

  async publishDraft(draftId, note = '') {
    const url = this.draftUrl(draftId, 'publish');
    if (!url) return null;
    return fetch(url, {
      method: 'POST',
      headers: this.getHeaders(),
      body: JSON.stringify({ note }),
    }).then((r) => r.json());
  }

  async previewDraft(draftId) {
    const url = this.draftUrl(draftId, 'preview');
    if (!url) return null;
    return fetch(url, {
      method: 'POST',
      headers: this.getHeaders(),
    }).then((r) => r.json());
  }

  async saveTranslationOverride(locale, key, value, themeName) {
    return fetch(this.translationsEndpoint, {
      method: 'POST',
      headers: this.getHeaders(),
      body: JSON.stringify({
        locale,
        translation_key: key,
        value_text: value,
        theme_name: themeName,
      }),
    }).then((r) => r.json());
  }

  async deleteTranslationOverride(locale, key, themeName) {
    return fetch(this.translationsEndpoint, {
      method: 'DELETE',
      headers: this.getHeaders(),
      body: JSON.stringify({
        locale,
        translation_key: key,
        theme_name: themeName,
      }),
    }).then((r) => r.json());
  }

  async requestPreviewFragment(node, targetSlot = '', slotName = '') {
    if (!this.previewFragmentEndpoint) return null;
    return fetch(this.previewFragmentEndpoint, {
      method: 'POST',
      headers: this.getHeaders(),
      body: JSON.stringify({ node, target_slot: targetSlot, slot_name: slotName }),
    }).then((r) => r.json());
  }
}
