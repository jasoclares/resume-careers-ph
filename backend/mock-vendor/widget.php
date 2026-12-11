<?php
/**
 * Mock verification vendor widget (dev/test only).
 *
 * Simulates a browser-based identity document check that NEVER transmits
 * document bytes or PII to Kabaro's /api. The browser uploads to this widget
 * on a SEPARATE origin (localhost:8092); the widget only returns a vendor
 * result token to the browser, and the browser forwards that *token* to
 * /api/verify/complete. Kabaro's backend never sees the document.
 *
 * In production "mock" mode, config points here. Real vendors replace this
 * file entirely with their own iframe/SDK origin.
 */

// Allow cross-origin iframe embed from the dev frontend.
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
  http_response_code(204); exit(0);
}

$mode = isset($_GET['mode']) ? $_GET['mode'] : 'widget';

if ($mode === 'upload') {
  // Simulated upload endpoint. Accepts arbitrary form-data (browser-generated)
  // but does NOT parse or log file contents — the mock performs no real OCR.
  // Emits a vendor token = HMAC(request_id, mock_secret). In real vendor flow
  // the browser receives this token from the vendor JS directly.
  $requestId = $_POST['request_id'] ?? '';
  $secret    = getenv('KABARO_VERIFY_MOCK_SECRET') ?: 'dev-only-mock-secret-change-me';
  $token     = hash_hmac('sha256', (string) $requestId, $secret);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(array(
    'ok'         => true,
    'vendor_token' => $token,
    'message'    => 'mock vendor: document received (not stored)',
  ));
  exit(0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mock Verification Vendor</title>
  <style>
    :root { --green: #8dc63f; --green-d: #5a8f24; }
    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
           margin: 24px; color: #333; }
    h1 { font-size: 1.3rem; margin: 0 0 3px; }
    .sub { color: #666; font-size: .9rem; margin-bottom: 16px; }
    fieldset { border: 1px dashed #ccc; border-radius: 8px; padding: 14px; margin: 12px 0; }
    .row { display: flex; gap: 8px; align-items: center; }
    input[type=file] { font-size: .85rem; }
    button { background: var(--green); color:#fff; border:0; border-radius:6px;
             padding:10px 16px; font-size:1rem; cursor:pointer; transition:.15s; }
    button:hover { background: var(--green-d); }
    button:disabled { opacity:.5; cursor: not-allowed; }
    .note { font-size:.8rem; color:#888; margin-top:8px; }
  </style>
</head>
<body>
  <h1>Mock Identity Verification</h1>
  <p class="sub">Simulate uploading an ID or seafarer's book. This is a dev placeholder — no real verification, no document stored.</p>

  <form id="mockForm" method="post" enctype="multipart/form-data">
    <input type="hidden" name="request_id" id="reqId" value="">
    <fieldset>
      <div class="row">
        <label for="doc">Upload a document (anything):</label>
        <input type="file" name="doc" id="doc" accept="image/*,.pdf,.jpg,.jpeg">
      </div>
      <div class="row">
        <button type="submit">Confirm &amp; Verify</button>
      </div>
      <p class="note">In a real integration this would be the ID vendor's own widget/SDK running in this iframe.</p>
    </fieldset>
  </form>

  <div id="result" style="display:none;">
    <h3>✓ Mock verification complete</h3>
    <p>Clicking this dialog will call back into Kabaro with the confirmation token.</p>
    <button id="confirm">Return confirmation to Kabaro</button>
  </div>

  <script>
    // Pull request_id out of either query string (?request_id=uuid)
    // or postMessage from the parent (Kabaro iframe embed).
    var requestId = new URLSearchParams(window.location.search).get('request_id') || '';
    if (!requestId) {
      // Fallback: listen for postMessage({type:'setRequestId', id:'...'})
      window.addEventListener('message', function (e) {
        if (e.data && e.data.type === 'setRequestId') {
          requestId = e.data.id;
          document.getElementById('reqId').value = requestId;
        }
      });
    } else {
      document.getElementById('reqId').value = requestId;
    }

    document.getElementById('mockForm').addEventListener('submit', function (e) {
      e.preventDefault();
      // In dev we don't care about the file contents. We just proceed to emit a token.
      document.getElementById('result').style.display = 'block';
      document.getElementById('mockForm').style.display = 'none';
    });

    document.getElementById('confirm').addEventListener('click', function () {
      // Simulate the vendor returning a token to the browser via their JS SDK.
      // The browser then POSTs this token to Kabaro's /api/verify/complete.
      // We can't compute the HMAC in-browser (the secret is server-side) —
      // so we call a tiny server endpoint that the browser can reach instead.
      fetch('http://localhost:8092/upload?mode=upload', {
        method: 'POST',
        body: new FormData(document.getElementById('mockForm'))
      })
      .then(function(r){ return r.json(); })
      .then(function(json){
        // Hand the token back to the Kabaro parent frame.
        window.parent.postMessage({
          type: 'mockVerifyComplete',
          vendor_token: json.vendor_token,
          request_id: requestId
        }, 'http://localhost:3000');
      })
      .catch(function(err){
        window.parent.postMessage({
          type: 'mockVerifyError',
          error: err.toString()
        }, 'http://localhost:3000');
      });
    });
  </script>
</body>
</html>
