export class ApiClient {
  static async refreshCsrfToken() {
    try {
      const res = await fetch('/api/v1/csrf-token', {
        headers: { 'Accept': 'application/json' },
      });
      if (res.ok) {
        const data = await res.json();
        const newToken = data.token || (data.data && data.data.token);
        if (newToken) {
          let meta = document.querySelector('meta[name="csrf-token"]');
          if (!meta) {
            meta = document.createElement('meta');
            meta.name = 'csrf-token';
            document.head.appendChild(meta);
          }
          meta.content = newToken;
          document.querySelectorAll('input[name="_token"], input[name="csrf_token"]').forEach((input) => {
            input.value = newToken;
          });
          return newToken;
        }
      }
    } catch {
      return null;
    }
    return null;
  }

  static async request(url, method = 'GET', data = null, isRetry = false) {
    const options = {
      method,
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
    };

    const token = localStorage.getItem('jwt_token');
    if (token) {
      options.headers['Authorization'] = `Bearer ${token}`;
    }

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (csrfMeta && csrfMeta.content) {
      options.headers['X-CSRF-Token'] = csrfMeta.content;
    }

    if (data && (method === 'POST' || method === 'PUT' || method === 'PATCH')) {
      options.body = JSON.stringify(data);
    }

    const response = await fetch(url, options);

    if (response.status === 419 && !isRetry) {
      const refreshed = await this.refreshCsrfToken();
      if (refreshed) {
        return this.request(url, method, data, true);
      }
    }

    const json = await response.json();

    if (!response.ok) {
      throw new Error(json.message || `HTTP Error ${response.status}`);
    }

    return json;
  }

  static get(url) {
    return this.request(url, 'GET');
  }

  static post(url, data) {
    return this.request(url, 'POST', data);
  }

  static put(url, data) {
    return this.request(url, 'PUT', data);
  }

  static delete(url) {
    return this.request(url, 'DELETE');
  }
}
