import requests
import uuid

BASE_URL = "http://localhost:8080"
THREADS_ENDPOINT = "/api/v1/threads"
LOGIN_ENDPOINT = "/api/v1/auth/login"
TIMEOUT = 30

# Credentials for an existing valid user for authentication
TEST_USER_EMAIL = "testuser@example.com"
TEST_USER_PASSWORD = "TestPassword123!"

def test_idempotency_key_enforcement_on_thread_creation():
    # Authenticate and get bearer token
    login_payload = {
        "email": TEST_USER_EMAIL,
        "password": TEST_USER_PASSWORD
    }
    try:
        login_resp = requests.post(
            BASE_URL + LOGIN_ENDPOINT,
            json=login_payload,
            timeout=TIMEOUT
        )
        login_resp.raise_for_status()
        token = login_resp.json().get("access_token")
        assert token, "Login did not return an access token"
    except Exception as e:
        raise AssertionError(f"Authentication failed: {e}")

    headers = {
        "Authorization": f"Bearer {token}",
        "Content-Type": "application/json",
    }

    # Thread creation payload
    thread_payload = {
        "category": "general",  # assuming 'general' is a valid category slug or id accepted
        "title": "Idempotency Key Test Thread",
        "content": "Testing idempotency key header behavior on duplicate POST requests"
    }

    # Generate a unique idempotency key
    idempotency_key = str(uuid.uuid4())

    headers["Idempotency-Key"] = idempotency_key

    thread_id = None

    try:
        # First POST request to create thread
        resp1 = requests.post(
            BASE_URL + THREADS_ENDPOINT,
            json=thread_payload,
            headers=headers,
            timeout=TIMEOUT
        )
        assert resp1.status_code == 201, f"Expected 201 Created, got {resp1.status_code}"
        created_thread = resp1.json()
        thread_id = created_thread.get("id")
        assert thread_id, "Created thread response missing 'id'"

        # Second POST request with same Idempotency-Key should return cached response
        resp2 = requests.post(
            BASE_URL + THREADS_ENDPOINT,
            json=thread_payload,
            headers=headers,
            timeout=TIMEOUT
        )
        # Status code should still be 201 or 200 depending on implementation of idempotency responses
        # But crucially X-Cache-Hit header should be set
        assert resp2.status_code in [200, 201], f"Expected 200 or 201, got {resp2.status_code}"
        assert "X-Cache-Hit" in resp2.headers, "X-Cache-Hit header missing in duplicate request response"
        # The response body should be the same as the first response (at least same id)
        duplicate_thread = resp2.json()
        assert duplicate_thread.get("id") == thread_id, "Duplicate request returned different thread ID"

        # Validate no duplicate creation by checking the thread list contains only one with this id
        list_resp = requests.get(
            BASE_URL + THREADS_ENDPOINT,
            params={"title": thread_payload["title"]},
            headers={"Authorization": f"Bearer {token}"},
            timeout=TIMEOUT
        )
        list_resp.raise_for_status()
        threads = list_resp.json()
        if isinstance(threads, dict) and "data" in threads:
            threads = threads["data"]
        # Count how many threads match the id (should be exactly one)
        matching_threads = [t for t in threads if t.get("id") == thread_id]
        assert len(matching_threads) == 1, "Duplicate threads found, idempotency enforcement failed"

    finally:
        # Cleanup: Delete created thread if possible
        if thread_id:
            try:
                del_headers = {"Authorization": f"Bearer {token}"}
                del_resp = requests.delete(
                    f"{BASE_URL}{THREADS_ENDPOINT}/{thread_id}",
                    headers=del_headers,
                    timeout=TIMEOUT
                )
                # Accept 200 OK or 204 No Content on successful deletion
                assert del_resp.status_code in [200, 204], f"Failed to delete thread; status code: {del_resp.status_code}"
            except Exception:
                # Just pass to avoid masking test results on cleanup failure
                pass

test_idempotency_key_enforcement_on_thread_creation()