<?php
/**
 * Kabaro Agency Review panel (Stage B) — same-domain, path-scoped internal
 * tool served at /agency-review/. NOT part of the seafarer app shell; no
 * Vuetify, no external assets.
 *
 * EVERY authed route starts with KabaroAuth::requireAuthed() — L1 session
 * stage + L2 database TOTP-state re-verification + L3 role. There is no
 * "skip TOTP" route: password-only sessions land in stage 'setup'/'totp'
 * and are 403'd by requireAuthed() on queue/doc endpoints until a valid
 * TOTP code confirms enrollment in verifyTotp() — the only path that sets
 * totp_confirmed=1.
 *
 * Stage B scope: login, TOTP enrollment/step-up, logout, queue view,
 * document view. Decision + badge issuance = Stage C.
 *
 * Dev: php -S localhost:8094 backend/agency-review/index.php
 * Prod: /agency-review/.htaccess routes everything here.
 */

$cfg = $GLOBALS['KABARO_CONFIG'] = require __DIR__ . '/../lib/config.php';
require __DIR__ . '/../lib/logger.php';
require __DIR__ . '/../lib/db.php';
require __DIR__ . '/../lib/verify.php';
require __DIR__ . '/../lib/review.php';
require __DIR__ . '/../lib/auth.php';
require __DIR__ . '/../lib/analytics.php';
require __DIR__ . '/../lib/partner.php';

KabaroAuth::sessionBegin();
$pdo = KabaroAuth::db();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'self'");
header('Content-Type: text/html; charset=utf-8');

$base = '/agency-review';
$method = strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET');
$uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
$path = preg_replace('#^' . preg_quote($base, '#') . '#', '', preg_replace('/\?.*$/', '', $uri));
$path = '/' . trim($path, '/');
$sess = isset($_SESSION['auth']) ? $_SESSION['auth'] : null;

function h ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

function panel_page ($title, $body, $status = 200) {
  http_response_code($status);
  echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
     . '<meta name="viewport" content="width=device-width,initial-scale=1">'
     . '<title>' . h($title) . ' — Kabaro Agency Review</title>'
     . '<style>body{font-family:system-ui,sans-serif;margin:2rem auto;max-width:46rem;padding:0 1rem;color:#123}'
     . 'table{border-collapse:collapse;width:100%}td,th{border:1px solid #bbb;padding:.4rem .6rem;text-align:left}'
     . 'input,button{font-size:1rem;padding:.45rem .7rem;margin:.2rem 0}label{display:block;margin-top:.6rem}'
     . '.card{border:1px solid #ccd;border-radius:8px;padding:1rem;margin:1rem 0;background:#f8fafc}'
     . '.mono{font-family:ui-monospace,monospace;word-break:break-all}a{color:#0b5}</style></head>'
     . '<body><h1>' . h($title) . '</h1>' . $body . '</body></html>';
  exit;
}

function panel_json ($code, $payload) {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($payload, JSON_UNESCAPED_UNICODE);
  exit;
}

if ($path === '/' && $method === 'GET') {
  if ($sess && ($sess['stage'] ?? '') === 'authed') { header('Location: ' . $base . '/queue'); exit; }
  if ($sess) { header('Location: ' . $base . '/enroll'); exit; }
  panel_page('Reviewer sign-in',
    '<div class="card"><form method="post" action="' . h($base) . '/login">'
    . '<input type="hidden" name="csrf" value="' . h(KabaroAuth::csrfToken()) . '">'
    . '<label>Username<input name="username" autocomplete="username" required></label>'
    . '<label>Password<input type="password" name="password" autocomplete="current-password" required></label>'
    . '<button>Sign in</button></form></div>'
    . '<p>Access is restricted to partner-agency review staff. Sign-in requires your password AND your authenticator code.</p>');
}

if ($path === '/login' && $method === 'POST') {
  if (!KabaroAuth::csrfCheck(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
    panel_page('Session expired', '<p>Please <a href="' . h($base) . '/">start again</a>.</p>', 403);
  }
  $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
  list($code, $payload) = KabaroAuth::login($pdo, isset($_POST['username']) ? $_POST['username'] : '', isset($_POST['password']) ? $_POST['password'] : '', $ip);
  if ($code !== 200) {
    panel_page('Sign-in failed',
      '<div class="card"><p>' . h($payload['error']) . '</p><p><a href="' . h($base) . '/">Back to sign-in</a></p></div>', $code);
  }
  header('Location: ' . $base . '/enroll');
  exit;
}

if ($path === '/enroll' && $method === 'GET') {
  if (!$sess) { header('Location: ' . $base . '/'); exit; }
  $stage = $sess['stage'] ?? '';
  if ($stage === 'authed') { header('Location: ' . $base . '/queue'); exit; }
  $showSecret = ($stage === 'setup');
  $secret = $showSecret ? KabaroAuth::totpSecret($pdo, $sess['reviewer_id']) : null;
  panel_page('Two-factor verification',
    '<div class="card">'
    . ($showSecret && $secret !== null
        ? '<p><strong>First-time setup.</strong> Add this secret to your authenticator app (TOTP, 6 digits / 30s), then enter a current code. This step is <strong>mandatory</strong> — the review queue stays locked until it is done.</p>'
          . '<p class="mono">Secret: <code>' . h($secret) . '</code></p>'
          . '<p class="mono">URI: <code>' . h('otpauth://totp/Kabaro:' . rawurlencode($sess['username']) . '?issuer=Kabaro&secret=' . $secret) . '</code></p>'
        : '<p><strong>Two-factor required.</strong> Enter the current 6-digit code from your authenticator app.</p>')
    . '<form method="post" action="' . h($base) . '/totp">'
    . '<input type="hidden" name="csrf" value="' . h(KabaroAuth::csrfToken()) . '">'
    . '<label>Authenticator code<input name="code" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" required></label>'
    . '<button>Verify code</button></form>'
    . '<form method="post" action="' . h($base) . '/logout"><input type="hidden" name="csrf" value="' . h(KabaroAuth::csrfToken()) . '"><button type="submit">Cancel / sign out</button></form>'
    . '</div>');
}

if ($path === '/totp' && $method === 'POST') {
  if (!$sess) { header('Location: ' . $base . '/'); exit; }
  if (!KabaroAuth::csrfCheck(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
    panel_page('Session expired', '<p>Please sign in again.</p><p><a href="' . h($base) . '/">Sign-in</a></p>', 403);
  }
  list($code, $payload) = KabaroAuth::verifyTotp($pdo, isset($_POST['code']) ? $_POST['code'] : '');
  if ($code !== 200) {
    panel_page('Code not accepted',
      '<div class="card"><p>' . h(is_array($payload) ? ($payload['error'] ?? 'invalid_code') : $payload) . '</p>'
      . '<p><a href="' . h($base) . '/enroll">Try again</a> — the queue remains locked until a valid code is confirmed.</p></div>', $code);
  }
  header('Location: ' . $base . '/queue');
  exit;
}

if ($path === '/logout' && $method === 'POST') {
  if (KabaroAuth::csrfCheck(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
    unset($_SESSION['auth']);
    session_regenerate_id(true);
  }
  header('Location: ' . $base . '/');
  exit;
}
if ($path === '/queue' && $method === 'GET') {
  $g = $pdo ? KabaroAuth::requireAuthed($pdo) : array(503, 'unavailable');
  if ($g !== null) panel_json($g[0], array('ok' => false, 'error' => $g[1]));
  $rows = KabaroReview::queueForAgency($pdo, $sess['agency_id']);
  $out = '';
  if (!$rows) $out = '<p>No pending reviews for your agency.</p>';
  else {
    $out = '<table><tr><th>Request</th><th>Status</th><th>Submitted</th><th>Document</th></tr>';
    foreach ($rows as $r) {
      $docs = $pdo->prepare('SELECT doc_id FROM verification_documents WHERE request_id = ? AND deleted_at IS NULL');
      $docs->execute(array($r['request_id']));
      $doc = $docs->fetch(PDO::FETCH_ASSOC);
      $docs->closeCursor();
      $out .= '<tr><td class="mono">' . h($r['request_id']) . '</td><td>' . h($r['status']) . '</td><td>' . h($r['created_at']) . '</td><td>'
           . ($doc ? '<a href="' . h($base) . '/doc?id=' . h($doc['doc_id']) . '">open document</a>' : '—')
           . '</td></tr>';
    }
    $out .= '</table>';
  }
  panel_page('Review queue — ' . h($sess['username']) . ' (' . h($sess['role']) . ')',
    $out . '<form method="post" action="' . h($base) . '/logout" style="margin-top:1rem"><input type="hidden" name="csrf" value="' . h(KabaroAuth::csrfToken()) . '"><button>Sign out</button></form>');
}

if ($path === '/doc' && $method === 'GET') {
  $g = $pdo ? KabaroAuth::requireAuthed($pdo) : array(503, 'unavailable');
  if ($g !== null) panel_json($g[0], array('ok' => false, 'error' => $g[1]));
  list($err, $blob, $mime) = KabaroAuth::reviewerDoc($pdo, $sess, isset($_GET['id']) ? $_GET['id'] : '');
  if ($err === 'rate_limited') panel_json(429, array('ok' => false, 'error' => 'view_rate_exceeded'));
  if ($err !== null) panel_json($err === 'not_found' ? 404 : 503, array('ok' => false, 'error' => $err));
  header('Content-Type: ' . $mime . '; charset=binary');
  header('X-Content-Type-Options: nosniff');
  header('Content-Disposition: inline; filename="verification-document"');
  header('Content-Length: ' . strlen($blob));
  echo $blob;
  exit;
}

// Stage C: reviewer records approve/reject decision.
if ($path === '/decide' && $method === 'POST') {
  $g = KabaroAuth::requireAuthed($pdo);
  if ($g !== null) panel_json($g[0], array('ok' => false, 'error' => $g[1]));
  if (!KabaroAuth::csrfCheck(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
    panel_json(403, array('ok' => false, 'error' => 'csrf'));
  }
  $requestId = isset($_POST['request_id']) ? (string) $_POST['request_id'] : '';
  $decision  = isset($_POST['decision'])  ? (string) $_POST['decision']  : '';
  $res = KabaroVerify::recordDecision($requestId, $decision, $sess['reviewer_id'], $pdo, $cfg);
  // Log the document-view action for the audit trail (decision is an action on a request)
  KabaroReview::logAccess($pdo, $sess['reviewer_id'], $requestId, $decision, isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '', null);
  panel_json($res['ok'] ? 200 : 422, $res);
}

panel_json(404, array('ok' => false, 'error' => 'not_found'));