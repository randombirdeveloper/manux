export class ApiClient {
  static async request(url, method = 'GET', data = null) {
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

    if (data && (method === 'POST' || method === 'PUT' || method === 'PATCH')) {
      options.body = JSON.stringify(data);
    }

    const response = await fetch(url, options);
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
