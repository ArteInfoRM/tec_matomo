"""Verify the actual PHP cURL requests against a disposable local HTTPS endpoint."""
import ssl
import subprocess
import tempfile
import threading
from http.server import BaseHTTPRequestHandler, HTTPServer
from pathlib import Path
from urllib.parse import parse_qs, urlsplit

received = []


class Handler(BaseHTTPRequestHandler):
    def do_GET(self):
        target = urlsplit(self.path)
        body = self.rfile.read(int(self.headers.get("Content-Length", 0))).decode()
        received.append((self.command, target.query, body))
        route = target.path.split("/")[1]
        self.send_response({"redirect": 302, "denied": 401}.get(route, 200))
        if route == "redirect":
            self.send_header("Location", "/ok/index.php")
        self.end_headers()
        self.wfile.write({
            "invalid": b"<html>proxy</html>",
            "empty": b"",
            "error": b'{"result":"error","message":"xxxxxxxxxxxxxxxxxxxxxxxxxxxxabc1"}',
        }.get(route, b'{"nb_visits":0}'))

    do_POST = do_GET

    def log_message(self, *args):
        pass


with tempfile.TemporaryDirectory() as temp, HTTPServer(("127.0.0.1", 0), Handler) as server:
    cert = str(Path(temp) / "localhost.pem")
    key = str(Path(temp) / "localhost.key")
    subprocess.run(["openssl", "req", "-x509", "-nodes", "-newkey", "rsa:2048",
                    "-keyout", key, "-out", cert, "-days", "1", "-subj", "/CN=localhost",
                    "-addext", "subjectAltName=IP:127.0.0.1"], check=True, capture_output=True)
    context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    context.load_cert_chain(cert, key)
    server.socket = context.wrap_socket(server.socket, server_side=True)
    threading.Thread(target=server.serve_forever, daemon=True).start()
    try:
        subprocess.run(["php", "-d", "curl.cainfo=" + cert, str(Path(__file__).with_suffix(".php")),
                        str(server.server_port)], check=True)
    finally:
        server.shutdown()
    assert [r[0] for r in received] == ["POST"] * 6 + ["GET"] * 6
    for verb, query, body in received:
        assert not (query if verb == "POST" else body)
        fields = parse_qs(body or query)
        assert fields["method"] == ["VisitsSummary.get"]
        assert fields["idSite"] == ["2"]
        assert fields["token_auth"] == ["x" * 28 + "abc1"]
    print("12 HTTPS reporting scenarios passed.")
