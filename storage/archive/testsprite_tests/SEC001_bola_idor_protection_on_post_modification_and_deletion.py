import requests

BASE_URL = "http://localhost:8080"
TIMEOUT = 30

# Credentials for two distinct standard users (assumed to exist in the system).
USER1_EMAIL = "user1@example.com"
USER1_PASSWORD = "User1Pass123!"
USER2_EMAIL = "user2@example.com"
USER2_PASSWORD = "User2Pass123!"

def test_bola_idor_protection_on_post_modification_and_deletion():
    try:
        # 1. Authenticate User1 and get token
        resp = requests.post(
            f"{BASE_URL}/api/v1/auth/login",
            json={"email": USER1_EMAIL, "password": USER1_PASSWORD},
            timeout=TIMEOUT,
        )
        assert resp.status_code == 200, "User1 login failed"
        token_user1 = resp.json().get("access_token")
        assert token_user1, "User1 token missing"

        headers_user1 = {
            "Authorization": f"Bearer {token_user1}",
            "Content-Type": "application/json",
            "Accept": "application/json",
        }

        # 2. Authenticate User2 and get token
        resp = requests.post(
            f"{BASE_URL}/api/v1/auth/login",
            json={"email": USER2_EMAIL, "password": USER2_PASSWORD},
            timeout=TIMEOUT,
        )
        assert resp.status_code == 200, "User2 login failed"
        token_user2 = resp.json().get("access_token")
        assert token_user2, "User2 token missing"

        headers_user2 = {
            "Authorization": f"Bearer {token_user2}",
            "Content-Type": "application/json",
            "Accept": "application/json",
        }

        # 3. User1 creates a thread (post)
        category_resp = requests.get(
            f"{BASE_URL}/api/v1/categories", timeout=TIMEOUT
        )
        assert category_resp.status_code == 200, "Failed to get categories"
        categories = category_resp.json()
        if isinstance(categories, dict) and "data" in categories:
            categories = categories["data"]
        assert isinstance(categories, list) and categories, "Categories empty"

        category_id = categories[0].get("id")
        assert category_id, "Category id missing"

        thread_data = {
            "category": category_id,
            "title": "Test Thread by User1",
            "content": "Content of the thread created by User1",
        }
        resp = requests.post(
            f"{BASE_URL}/api/v1/threads",
            headers=headers_user1,
            json=thread_data,
            timeout=TIMEOUT,
        )
        assert resp.status_code == 201, "Thread creation failed"
        thread = resp.json()
        thread_id = thread.get("id")
        assert thread_id, "Created thread id missing"

        # 4. User2 attempts to update User1's thread - should get 403 Forbidden
        update_data = {"title": "Malicious Update Attempt"}
        update_resp = requests.put(
            f"{BASE_URL}/api/v1/threads/{thread_id}",
            headers=headers_user2,
            json=update_data,
            timeout=TIMEOUT,
        )
        assert update_resp.status_code == 403, "User2 should NOT update User1's thread"

        # 5. User2 attempts to delete User1's thread - should get 403 Forbidden
        delete_resp = requests.delete(
            f"{BASE_URL}/api/v1/threads/{thread_id}",
            headers=headers_user2,
            timeout=TIMEOUT,
        )
        assert delete_resp.status_code == 403, "User2 should NOT delete User1's thread"

        # 6. Verify that the thread remains unchanged and not deleted by User2 attempts
        get_resp = requests.get(
            f"{BASE_URL}/api/v1/threads/{thread_id}",
            headers=headers_user1,
            timeout=TIMEOUT,
        )
        assert get_resp.status_code == 200, "Thread missing after unauthorized attempts"
        thread_data_after = get_resp.json()
        assert thread_data_after.get("title") == thread_data["title"], "Thread title altered"
        assert thread_data_after.get("id") == thread_id, "Thread ID mismatch"

    finally:
        # Cleanup: delete the thread as User1
        try:
            requests.delete(
                f"{BASE_URL}/api/v1/threads/{thread_id}",
                headers=headers_user1,
                timeout=TIMEOUT,
            )
        except Exception:
            pass

test_bola_idor_protection_on_post_modification_and_deletion()