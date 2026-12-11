<?php
/**
 * MOCK VENDOR — simulated third-party ID-verification provider (dev/test ONLY).
 *
 * Runs on its OWN origin (http://localhost:8092) to demonstrate the
 * browser→vendor direct path: document bytes go HERE, never to /api/* on the
 * Kabaro backend. Mimics vendor-side retention (files land in
 * backend/.data/vendor-mock/) and returns an HMAC-signed result token that
 * the Kabaro backend can verify without ever having seen the document.
 *
 * Run:  npm run vendor:mock      (php -S localhost:8092 backend/vendor-mock.php)
 *
 * NOT for production. Real vendors replace this with their hosted SDK.
 */
if (!date_default_timezone_set('UTC')) date_default_timezone_set('UTC');

$secret = getenv('KABARO_VERIFY_MOCK_SECRET') ?: 'dev-only-mock-secret-change-me';
$origin = getenv('KABARO_CORS_ORIGIN') ?: '*';

header('Access-Control-Allow-Origin: ' . $origin);
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('X-Content-Type-Options: nosniff');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path   = preg_replace('/\?.*$/', '', $_SERVER['REQUEST_URI'] ?? '/');
$path   = rtrim($path, '/');
if ($path === '') $path = '/';

if ($method === 'OPTIONS') { http_response_code(204); exit(0); }

function mock_json ($code, $payload) {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit(0);
}

// ── GET /health ──────────────────────────────────────────────────────────────
if ($path === '/health' && $method === 'GET') {
  mock_json(200, array('status' => 'ok', 'service' => 'kabaro-mock-vendor', 'time' => date('c')));
}

// ── POST /upload — vendor receives the document DIRECTLY ─────────────────────
if ($path === '/upload' && $method === 'POST') {
  $requestId = isset($_POST['request_id']) ? preg_replace('/[^A-Fa-f0-9-]/', '', (string) $_POST['request_id']) : '';
  if ($requestId === '' || !isset($_FILES['document'])) {
    mock_json(400, array('ok' => false, 'error' => 'missing_request_or_document'));
  }

  // Vendor-side retention: the mock vendor keeps its copy under ITS storage
  // (never under Kabaro's API path) — mirrors the "vendor keeps its own copy"
  // disclosure in the consent copy.
  $dir = __DIR__ . '/.data/vendor-mock';
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  $tmp  = $_FILES['document']['tmp_name'];
  $safe = $requestId . '-' . bin2hex(random_bytes(4));
  if (is_string($tmp) && is_uploaded_file($tmp)) {
    @move_uploaded_file($tmp, $dir . '/' . $safe . '.bin');
  }

  // Sign the result so Kabaro can verify it without ever seeing the document.
  $token = hash_hmac('sha256', $requestId, $secret);
  mock_json(200, array(
    'ok'           => true,
    'request_id'   => $requestId,
    'vendor_token' => $token,
    'retention'    => 'vendor-copy-retained-per-mock-policy',
  ));
}

// ── GET /widget — simulated vendor upload widget (browser→vendor direct) ─────
if ($path === '/widget' && $method === 'GET') {
  header('Content-Type: text/html; charset=utf-8');
  readfile(__DIR__ . '/vendor-mock-widget.html');
  exit(0);
}

mock_json(404, array('ok' => false, 'error' => 'not_found', 'path' => $path));