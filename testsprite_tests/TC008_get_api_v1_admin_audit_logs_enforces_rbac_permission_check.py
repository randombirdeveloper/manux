import requests

BASE_URL = "http://localhost:8080"
ADMIN_EMAIL = "admin@forum.local"
ADMIN_PASSWORD = "admin123"
TIMEOUT = 30

def test_get_api_v1_admin_audit_logs_enforces_rbac_permission_check():
    # Attempt access without auth - expect 401 or 403
    url = f"{BASE_URL}/api/v1/admin/audit-logs"
    try:
        response = requests.get(url, timeout=TIMEOUT)
        assert response.status_code in (401, 403), f"Expected 401 or 403 for unauthenticated access, got {response.status_code}"
    except requests.RequestException as e:
        assert False, f"Request failed unexpectedly: {e}"

    # Authenticate as admin to get token
    login_url = f"{BASE_URL}/api/v1/auth/login"
    login_payload = {
        "email": ADMIN_EMAIL,
        "password": ADMIN_PASSWORD
    }
    try:
        login_resp = requests.post(login_url, json=login_payload, timeout=TIMEOUT)
        assert login_resp.status_code == 200, f"Admin login failed with status {login_resp.status_code}"
        login_data = login_resp.json()
        token = login_data.get("access_token") or login_data.get("token")
        assert token and isinstance(token, str), "Access token not found or invalid in login response"
    except requests.RequestException as e:
        assert False, f"Admin login request failed: {e}"

    # Access with valid admin token - expect 200
    headers = {
        "Authorization": f"Bearer {token}"
    }
    try:
        auth_response = requests.get(url, headers=headers, timeout=TIMEOUT)
        assert auth_response.status_code == 200, f"Expected 200 for authorized admin access, got {auth_response.status_code}"
        json_data = auth_response.json()
        assert isinstance(json_data, dict) or isinstance(json_data, list), "Response data is not JSON object or array"
    except requests.RequestException as e:
        assert False, f"Authorized request failed: {e}"

test_get_api_v1_admin_audit_logs_enforces_rbac_permission_check()