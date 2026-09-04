import requests

BASE_URL = "http://localhost:8080"
AUTH_LOGIN_ENDPOINT = "/api/v1/auth/login"
THREADS_ENDPOINT = "/api/v1/threads"
TIMEOUT = 30

# Credentials for a valid user with permissions to create threads
VALID_USER_EMAIL = "testuser@example.com"
VALID_USER_PASSWORD = "TestPassword123!"

# Malicious payloads for injection and XSS testing
MALICIOUS_PAYLOADS = [
    "<script>alert('XSS')</script>",
    "'; DROP TABLE users; --",
    '" OR 1=1 --',
    "<img src=x onerror=alert('XSS')>",
    "1; EXEC xp_cmdshell('dir'); --",
    "<svg/onload=alert('XSS')>",
    "' OR '1'='1",
    "<body onload=alert('XSS')>",
    "'; SELECT * FROM information_schema.tables; --"
]


def test_sec003_injection_and_xss_payload_sanitization():
    session = requests.Session()
    created_thread_ids = []
    try:
        # Step 1: Authenticate and get bearer token
        login_payload = {
            "email": VALID_USER_EMAIL,
            "password": VALID_USER_PASSWORD
        }
        login_resp = session.post(
            BASE_URL + AUTH_LOGIN_ENDPOINT,
            json=login_payload,
            timeout=TIMEOUT
        )
        assert login_resp.status_code == 200, f"Login failed with status {login_resp.status_code}"
        login_data = login_resp.json()
        assert "access_token" in login_data, "No access_token found in login response"
        token = login_data["access_token"]
        headers = {
            "Authorization": f"Bearer {token}",
            "Content-Type": "application/json"
        }

        # Step 2: For each malicious payload, try to create a thread and check response
        for payload in MALICIOUS_PAYLOADS:
            thread_payload = {
                "category": 1,  # assuming category 1 exists and is valid public category
                "title": f"Security Test - Injection/XSS {payload[:20]}",
                "content": payload
            }
            resp = session.post(
                BASE_URL + THREADS_ENDPOINT,
                json=thread_payload,
                headers=headers,
                timeout=TIMEOUT
            )
            # Successful creation returns 201 or 200 with created resource
            assert resp.status_code in (200, 201), \
                f"Thread creation failed with status {resp.status_code} for payload: {payload}"
            resp_json = resp.json()
            # Validate that the content is sanitized/escaped in the response
            returned_content = resp_json.get("content") or ""
            returned_title = resp_json.get("title") or ""
            # The raw payload should not appear unescaped in the response content or title
            assert payload not in returned_content, f"Payload found unescaped in content response for: {payload}"
            assert payload not in returned_title, f"Payload found unescaped in title response for: {payload}"

            # Also ensure no server error indications
            assert "error" not in resp_json, f"Error found in response JSON for payload: {payload}"
            # Save thread id to delete later
            thread_id = resp_json.get("id")
            if thread_id is not None:
                created_thread_ids.append(thread_id)

    finally:
        # Cleanup created threads to keep test idempotent
        for tid in created_thread_ids:
            try:
                # Delete thread by ID - no auth specified for delete, assuming protected by token
                del_resp = session.delete(
                    f"{BASE_URL}/api/v1/threads/{tid}",
                    headers=headers,
                    timeout=TIMEOUT
                )
                # Allow 200, 204 or 404 if already deleted
                assert del_resp.status_code in (200, 204, 404), f"Failed deleting thread {tid}"
            except Exception:
                pass


test_sec003_injection_and_xss_payload_sanitization()