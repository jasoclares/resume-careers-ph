<?php
/**
 * Stage B HTTP no-fallback gate — over real HTTP against a live panel.
 *
 * Standalone: php stage_b_http.php <base-url> <user> <pass> <secretB32>
 * Included:    run_b7_http(base, user, pass, secret) -> bool
 */
if (!defined('KABARO_B7_INCLUDED')) {
  if (php_sapi_name() !== 'cli') exit(0);
}

function b7_http ($method, $path, $body = null, $extraHeaders = array()) {
  global $b7_base, $b7_jar;
  $headers = array('Accept: text/html,application/json');
  if (!empty($b7_jar)) $headers[] = 'Cookie: ' . implode('; ', array_map(function ($k, $v) { return "$k=$v"; }, array_keys($b7_jar), $b7_jar));
  foreach ($extraHeaders as $h) $headers[] = $h;
  $ctx = stream_context_create(array('http' => array(
    'method' => $method, 'header' => $headers, 'content' => $body,
    'ignore_errors' => true, 'timeout' => 5, 'follow_location' => false,
  )));
  $resp = @file_get_contents($b7_base . $path, false, $ctx);
  $code = 0;
  foreach ($http_response_header as $h) {
    if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) $code = (int) $m[1];
    if (preg_match('#^Set-Cookie:\s*([^=]+)=([^;]+)#i', $h, $m2)) $b7_jar[$m2[1]] = $m2[2];
  }
  return array($code, $resp);
}
function b7_csrf ($html) {
  return preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $m) ? $m[1] : '';
}

function run_b7_http ($base, $user, $pass, $sec) {
  global $b7_base, $b7_jar;
  if (!defined('KABARO_B7_INCLUDED')) define('KABARO_B7_INCLUDED', true);
  $b7_base = rtrim($base, '/'); $b7_jar = array();
  $pass = 0; $fail = 0;
  $ck = function ($n, $ok, $d = '') use (&$pass, &$fail) { echo ($ok?'PASS':'FAIL')."  $n".($d?'  ['.$d.']':'').PHP_EOL; $ok?$pass++:$fail++; };

  list($c, $html) = b7_http('GET', '/');
  $ck('B7 GET / (unauth) serves login page', $c === 200 && strpos($html, 'sign-in') !== false, "code=$c");
  $csrf = b7_csrf($html);

  list($c, $j) = b7_http('GET', '/queue');
  $ck('B7 GET /queue (no session) -> 401', $c === 401, "code=$c");

  list($c, $html) = b7_http('POST', '/login', http_build_query(array('username' => $user, 'password' => $pass, 'csrf' => $csrf)), array('Content-Type: application/x-www-form-urlencoded'));
  $ck('B7 POST /login (correct pw) sets session', $c === 302 && isset($b7_jar['KABARO_REVIEWER']), "code=$c cookie=" . (isset($b7_jar['KABARO_REVIEWER']) ? 'yes' : 'no'));

  list($c, $j) = b7_http('GET', '/queue');
  $ck('B7 GET /queue AFTER password login, BEFORE TOTP -> 403 (NO-FALLBACK GATE)', $c === 403, "code=$c");

  list($c, $html) = b7_http('GET', '/enroll');
  $ck('B7 GET /enroll shows secret at setup stage', $c === 200 && strpos($html, $sec) !== false, "code=$c");
  $csrf2 = b7_csrf($html);

  list($c, $j) = b7_http('POST', '/totp', http_build_query(array('code' => '000000', 'csrf' => $csrf2)), array('Content-Type: application/x-www-form-urlencoded'));
  $ck('B7 POST /totp wrong code -> 401, still locked', $c === 401, "code=$c");
  list($c, $j) = b7_http('GET', '/queue');
  $ck('B7 queue still 403 after wrong TOTP', $c === 403, "code=$c");

  $code = KabaroAuth::totpAt($sec, intdiv(time(), 30));
  list($c, $j) = b7_http('POST', '/totp', http_build_query(array('code' => $code, 'csrf' => $csrf2)), array('Content-Type: application/x-www-form-urlencoded'));
  $ck('B7 POST /totp correct code -> 302 authed', $c === 302, "code=$c used=$code");

  list($c, $html) = b7_http('GET', '/queue');
  $ck('B7 GET /queue AFTER TOTP confirm -> 200 (unblocked)', $c === 200 && strpos($html, 'Review queue') !== false, "code=$c");

  list($c, $html) = b7_http('GET', '/enroll');
  $ck('B7 enrolled reviewer redirected from enroll (secret not re-shown)', $c === 302 || strpos($html, $sec) === false, "code=$c secret_shown=" . (strpos($html, $sec) !== false ? 'YES' : 'no'));

  echo PHP_EOL . "RESULT: $pass passed, $fail failed" . PHP_EOL;
  return $fail === 0;
}

if (php_sapi_name() === 'cli' && isset($argv[1]) && $argv[1] !== '--included') {
  array_shift($argv);
  if (count($argv) < 4) { fwrite(STDERR, "Usage: php stage_b_http.php <base> <user> <pass> <secretB32>\n"); exit(2); }
  exit(run_b7_http($argv[0], $argv[1], $argv[2], $argv[3]) ? 0 : 1);
}