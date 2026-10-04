import requests

BASE_URL = "http://localhost:8080"
ADMIN_EMAIL = "admin@forum.local"
ADMIN_PASSWORD = "admin123"
TIMEOUT = 30

def test_post_api_v1_threads_handles_dynamic_property_deprecation_error():
    # Authenticate to get bearer token
    login_url = f"{BASE_URL}/api/v1/auth/login"
    login_payload = {
        "email": ADMIN_EMAIL,
        "password": ADMIN_PASSWORD
    }
    try:
        login_resp = requests.post(login_url, json=login_payload, timeout=TIMEOUT)
        login_resp.raise_for_status()
    except requests.RequestException as e:
        assert False, f"Login request failed: {e}"
    login_data = login_resp.json()
    access_token = login_data.get("access_token") or login_data.get("token")
    assert access_token, "Access token not found in login response"

    headers = {
        "Authorization": f"Bearer {access_token}",
        "Content-Type": "application/json"
    }

    thread_url = f"{BASE_URL}/api/v1/threads"
    thread_payload = {
        "category": 1,
        "title": "Test thread for dynamic property deprecation check",
        "content": "This is a test thread content to verify handling of tenant_id deprecation."
    }

    try:
        response = requests.post(thread_url, json=thread_payload, headers=headers, timeout=TIMEOUT)
    except requests.RequestException as e:
        assert False, f"Thread creation request failed: {e}"

    # Assert no HTTP 500 error (Internal Server Error) indicating unhandled dynamic property deprecation
    assert response.status_code != 500, f"Server returned HTTP 500 error: {response.text}"

    # Expect HTTP 201 Created or 200 OK for successful thread creation
    assert response.status_code in [200, 201], f"Unexpected status code {response.status_code}, response: {response.text}"

    resp_json = response.json()
    # Validate that response contains at least an id for the thread (typical for created resource)
    thread_id = resp_json.get("id") or resp_json.get("thread", {}).get("id")
    assert thread_id is not None, "Created thread ID not found in response"

    # Cleanup: delete the created thread to maintain test environment
    delete_url = f"{thread_url}/{thread_id}"
    try:
        del_resp = requests.delete(delete_url, headers=headers, timeout=TIMEOUT)
        # 204 No Content or 200 OK are acceptable success for delete
        assert del_resp.status_code in [200, 204], f"Failed to delete thread with ID {thread_id}, status: {del_resp.status_code}"
    except requests.RequestException as e:
        assert False, f"Thread deletion request failed: {e}"

test_post_api_v1_threads_handles_dynamic_property_deprecation_error()