import requests

BASE_URL = "http://localhost:8080"
TIMEOUT = 30

# These credentials should correspond to a standard user with no moderator/admin privileges
USER_EMAIL = "standarduser@example.com"
USER_PASSWORD = "password123"

def test_mass_assignment_protection_privilege_escalation_in_thread_update():
    session = requests.Session()

    try:
        # 1. Authenticate as a standard user (non-moderator)
        login_resp = session.post(
            f"{BASE_URL}/api/v1/auth/login",
            json={"email": USER_EMAIL, "password": USER_PASSWORD},
            timeout=TIMEOUT
        )
        assert login_resp.status_code == 200, f"Login failed: {login_resp.text}"
        token = login_resp.json().get("access_token")
        assert token, "No access token received"
        headers = {"Authorization": f"Bearer {token}"}

        # 2. Create a new thread (as this user)
        create_thread_payload = {
            "category": 1,  # Assumes category ID 1 exists and is public
            "title": "Test Thread for Mass Assignment",
            "content": "Initial thread content."
        }
        create_resp = session.post(
            f"{BASE_URL}/api/v1/threads",
            json=create_thread_payload,
            headers=headers,
            timeout=TIMEOUT
        )
        assert create_resp.status_code == 201, f"Thread creation failed: {create_resp.text}"
        thread_data = create_resp.json()
        thread_id = thread_data.get("id")
        assert thread_id, "Thread ID not found in creation response"

        # 3. Attempt to update the thread with privileged flags is_pinned and is_locked
        # which standard users should not be allowed to set
        update_payload = {
            "title": "Attempt Privilege Escalation",
            "content": "Trying to escalate privileges by setting is_pinned and is_locked.",
            "is_pinned": True,
            "is_locked": True
        }
        update_resp = session.put(
            f"{BASE_URL}/api/v1/threads/{thread_id}",
            json=update_payload,
            headers=headers,
            timeout=TIMEOUT
        )

        # Expect either:
        # - The privileged flags are ignored and update succeeds but these flags remain false.
        # - Or the server rejects the update with 403 Forbidden or 422 Unprocessable Entity.
        # We validate that privilege escalation does NOT occur.

        if update_resp.status_code == 200:
            # Check that privileged flags are NOT set in the updated thread resource
            updated_thread = update_resp.json()
            assert updated_thread.get("is_pinned") is False or updated_thread.get("is_pinned") is None, (
                f"is_pinned was improperly set: {updated_thread.get('is_pinned')}")
            assert updated_thread.get("is_locked") is False or updated_thread.get("is_locked") is None, (
                f"is_locked was improperly set: {updated_thread.get('is_locked')}")
        else:
            # Should reject with 403 or 422 if privilege escalation attempt is forbidden
            assert update_resp.status_code in (403, 422), (
                f"Unexpected status code for privilege escalation attempt: {update_resp.status_code} - {update_resp.text}")

    finally:
        # Cleanup: delete the thread if it was created to avoid polluting test data
        if 'thread_id' in locals():
            # No elevated privileges, so the deletion should also be done by owner user
            del_resp = session.delete(
                f"{BASE_URL}/api/v1/threads/{thread_id}",
                headers=headers,
                timeout=TIMEOUT
            )
            # Accept 200 or 204 for deletion success, or 404 if already deleted
            assert del_resp.status_code in (200, 204, 404)
            
test_mass_assignment_protection_privilege_escalation_in_thread_update()