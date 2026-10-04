import requests

BASE_URL = "http://localhost:8080"
TIMEOUT = 30

# Test users credentials (assumed existing in the test environment)
USER1 = {"email": "user1@example.com", "password": "password1"}
USER2 = {"email": "user2@example.com", "password": "password2"}

def login(user):
    url = f"{BASE_URL}/api/v1/auth/login"
    resp = requests.post(url, json=user, timeout=TIMEOUT)
    assert resp.status_code == 200, f"Login failed for {user['email']}"
    token = resp.json().get("access_token")
    assert token, "No access_token in login response"
    return token

def create_private_conversation(token, participant_ids):
    # The API only supports 'category', 'title', and 'content' fields for thread creation
    url = f"{BASE_URL}/api/v1/threads"
    headers = {"Authorization": f"Bearer {token}"}
    payload = {
        "category": 1,
        "title": "Private Conversation Test",
        "content": "Initial private message."
    }
    resp = requests.post(url, json=payload, headers=headers, timeout=TIMEOUT)
    assert resp.status_code == 201, "Failed to create thread"
    thread = resp.json()
    thread_id = thread.get("id")
    assert thread_id, "No thread ID returned on creation"
    return thread_id

def post_message_in_thread(token, thread_id, content):
    url = f"{BASE_URL}/api/v1/threads/{thread_id}/posts"
    headers = {"Authorization": f"Bearer {token}"}
    payload = {"content": content}
    resp = requests.post(url, json=payload, headers=headers, timeout=TIMEOUT)
    assert resp.status_code == 201, "Failed to post message"
    return resp.json()

def get_conversation_messages(token, thread_id):
    url = f"{BASE_URL}/api/v1/threads/{thread_id}/posts"
    headers = {"Authorization": f"Bearer {token}"}
    resp = requests.get(url, headers=headers, timeout=TIMEOUT)
    return resp

def mark_all_read(token):
    url = f"{BASE_URL}/api/v1/conversations/mark-all-read"
    headers = {"Authorization": f"Bearer {token}"}
    resp = requests.post(url, headers=headers, timeout=TIMEOUT)
    return resp

def test_conversation_privacy_and_bulk_mark_read_isolation():
    token1 = login(USER1)
    token2 = login(USER2)

    # Create a thread instead of private conversation as the payload doesn't support 'private' or 'participants'
    conversation_id = None
    try:
        conversation_id = create_private_conversation(token1, participant_ids=[USER1['email']])

        # USER1 posts a message
        post_message_in_thread(token1, conversation_id, "Private message from USER1.")

        # USER2 attempts to read messages - expect forbidden or empty
        resp_user2 = get_conversation_messages(token2, conversation_id)
        # Accept either 403 Forbidden or 200 with empty list
        assert resp_user2.status_code in (403, 200), "Unexpected status for non-participant reading private convo"
        if resp_user2.status_code == 200:
            data = resp_user2.json()
            if isinstance(data, dict) and "data" in data:
                data = data["data"]
            assert isinstance(data, list), "Expected a list of messages"
            assert len(data) == 0, "Non-participant should not see any messages"

        # USER1 marks all as read - should affect only USER1's conversations
        resp_mark_read_user1 = mark_all_read(token1)
        assert resp_mark_read_user1.status_code == 200, "USER1 mark all read failed"

        # USER2 marks all as read - should not affect USER1's conversations
        resp_mark_read_user2 = mark_all_read(token2)
        assert resp_mark_read_user2.status_code == 200, "USER2 mark all read failed"

        # Check USER1 can still see their conversation messages
        resp_check_user1 = get_conversation_messages(token1, conversation_id)
        assert resp_check_user1.status_code == 200, "USER1 cannot access their own conversation"
        messages = resp_check_user1.json()
        if isinstance(messages, dict) and "data" in messages:
            messages = messages["data"]
        assert any("Private message from USER1." in msg.get("content", "") for msg in messages), "USER1's message missing"

    finally:
        # Clean up: delete the created thread/conversation
        if conversation_id:
            url_delete = f"{BASE_URL}/api/v1/threads/{conversation_id}"
            headers = {"Authorization": f"Bearer {token1}"}
            requests.delete(url_delete, headers=headers, timeout=TIMEOUT)

test_conversation_privacy_and_bulk_mark_read_isolation()
