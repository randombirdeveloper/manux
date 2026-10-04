import requests

BASE_URL = "http://localhost:8080"
UPLOAD_ENDPOINT = "/admin/plugins/add"
TIMEOUT = 30

# Since /admin/plugins/add requires authentication, login first as admin to get session cookie
# Use a typical admin credential for the test (adjust if needed)
ADMIN_CREDENTIALS = {
    "username": "admin",
    "password": "adminpass"
}

def test_file_upload_validation_and_dangerous_extension_rejection():
    session = requests.Session()
    try:
        # Authenticate to get session cookie
        login_resp = session.post(
            f"{BASE_URL}/admin/login",
            data=ADMIN_CREDENTIALS,
            timeout=TIMEOUT,
            allow_redirects=False
        )
        assert login_resp.status_code == 302, "Admin login failed, expected 302 redirect"
        assert "session" in session.cookies.get_dict(), "Session cookie missing after login"

        url = f"{BASE_URL}{UPLOAD_ENDPOINT}"

        # Construct files with dangerous extensions and multi-extension tries
        files_to_test = {
            "dangerous_php": ("exploit.php", b"<?php echo 'bad'; ?>", "application/x-php"),
            "dangerous_sh": ("script.sh", b"#!/bin/bash\necho 'bad'", "application/x-sh"),
            "multi_ext_bypass": ("good.jpg.php", b"<?php echo 'bad'; ?>", "application/x-php"),
            "multi_ext_bypass2": ("image.png.sh", b"#!/bin/bash\necho 'bad'", "application/x-sh"),
        }

        for key, file_tuple in files_to_test.items():
            files = {"file": file_tuple}
            resp = session.post(url, files=files, timeout=TIMEOUT)
            # Expect rejection due to dangerous extension, 400 Bad Request or 422 Unprocessable Entity are typical
            assert resp.status_code in (400, 422), f"Upload allowed dangerous file {file_tuple[0]} with status {resp.status_code}"
            # Optionally check response content has specific error message keywords
            content_lower = resp.text.lower()
            assert any(
                keyword in content_lower for keyword in ["extension", "file type", "forbidden", "invalid", "rejected", "dangerous"]
            ), f"Error message unclear or missing for file {file_tuple[0]} rejection"

        # Test payload exceeding size limits (beyond typical e.g. 10MB)
        big_payload = b"a" * (11 * 1024 * 1024)  # 11 MB
        big_file = ("bigfile.jpg", big_payload, "image/jpeg")
        resp = session.post(url, files={"file": big_file}, timeout=TIMEOUT)
        # Expect rejection due to size, usually 413 Payload Too Large or 400/422
        assert resp.status_code in (400, 413, 422), f"Upload allowed file exceeding size limit with status {resp.status_code}"
        content_lower = resp.text.lower()
        assert any(
            keyword in content_lower for keyword in ["size", "too large", "payload", "limit", "exceed"]
        ), "Error message unclear or missing for oversized file rejection"

    finally:
        session.close()


test_file_upload_validation_and_dangerous_extension_rejection()
