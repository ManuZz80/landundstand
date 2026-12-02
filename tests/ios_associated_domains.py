"""Verify the iOS association through the production PHP entry point on loopback."""
import fnmatch
import http.client
import json
import os
from pathlib import Path
import re
import subprocess
import tempfile
import unittest


ROOT = Path(__file__).resolve().parents[1]
ENDPOINT = "/.well-known/apple-app-site-association"


class AssociatedDomainsTest(unittest.TestCase):
    def start_server(self, prefix):
        sessions = tempfile.TemporaryDirectory()
        self.addCleanup(sessions.cleanup)
        env = dict(os.environ, APP_ENV="production", IOS_APP_ID_PREFIX=prefix)
        server = subprocess.Popen(
            [os.environ.get("PHP_BINARY", "php"), "-d", "session.save_path=" + sessions.name,
             "-S", "127.0.0.1:0", "-t", "public", "public/index.php"],
            cwd=ROOT, env=env, stderr=subprocess.PIPE, text=True,
        )
        self.addCleanup(server.stderr.close)
        self.addCleanup(server.wait, 5)
        self.addCleanup(server.terminate)
        first_line = server.stderr.readline()
        match = re.search(r"127\.0\.0\.1:(\d+)", first_line)
        self.assertIsNotNone(match, first_line)
        return int(match[1])

    def request(self, port, host, method="GET"):
        connection = http.client.HTTPConnection("127.0.0.1", port, timeout=5)
        try:
            connection.request(method, ENDPOINT, headers={"Host": host, "X-Forwarded-Proto": "https"})
            response = connection.getresponse()
            return response.status, response.headers, response.read()
        finally:
            connection.close()

    def test_domains_methods_and_routes(self):
        port = self.start_server("PQGQWNT8Z5")
        for host in ["landundstand.de", "www.landundstand.de"]:
            with self.subTest(host=host):
                status, headers, body = self.request(port, host)
                self.assertEqual(status, 200)
                self.assertEqual(headers.get_content_type(), "application/json")
                self.assertIsNone(headers.get("Location"))
                self.assertIsNone(headers.get("Set-Cookie"))
                detail, = json.loads(body)["applinks"]["details"]
                self.assertEqual(detail["appIDs"], ["PQGQWNT8Z5.de.landundstand.app"])
                def matches(path):
                    for component in detail["components"]:
                        if fnmatch.fnmatchcase(path, component["/"]):
                            return not component.get("exclude", False)
                    return False
                token = "a" * 64
                for path in ["/stand/havel-imkerei", "/stand/id/" + "A" * 26, "/routenplaner",
                             "/stand/havel-imkerei/verwalten", "/stand/havel-imkerei/aktualisieren",
                             "/betreiber/anmelden/" + token, "/betreiber/einladung/" + token,
                             "/folgen/bestaetigen/" + token, "/newsletter/abmelden/" + token]:
                    self.assertTrue(matches(path), path)
                for path in ["/admin", "/etiketten-generator", "/stand/havel-imkerei/verwalten/massenimport",
                             "/newsletter/one-click-abmelden/" + token, "/betreiber/anmelden/kurz"]:
                    self.assertFalse(matches(path), path)
                status, headers, body = self.request(port, host, "HEAD")
                self.assertEqual((status, body), (200, b""))
                self.assertIsNone(headers.get("Set-Cookie"))
                status, headers, _ = self.request(port, host, "POST")
                self.assertEqual((status, headers.get("Allow")), (405, "GET, HEAD"))

    def test_default_paid_app_identifier(self):
        port = self.start_server("")
        status, _, body = self.request(port, "landundstand.de")
        self.assertEqual(status, 200)
        self.assertEqual(json.loads(body)["applinks"]["details"][0]["appIDs"], ["PQGQWNT8Z5.de.landundstand.app"])

    def test_invalid_configuration(self):
        port = self.start_server("invalid")
        status, headers, body = self.request(port, "landundstand.de")
        self.assertEqual((status, body), (503, b""))
        self.assertEqual(headers.get("Cache-Control"), "no-store")


if __name__ == "__main__":
    unittest.main()
