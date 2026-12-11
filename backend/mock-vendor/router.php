<?php
// Router for the mock vendor dev server.
// Usage: php -S localhost:8092 backend/mock-vendor/router.php
//
// Routes both /widget and /upload to widget.php, which handles the mode query
// param internally (?mode=upload for the upload endpoint).
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = rtrim($uri, '/');
if ($uri === '' || $uri === '/widget' || $uri === '/upload') {
  require __DIR__ . '/widget.php';
  return;
}
http_response_code(404);
header('Content-Type: text/plain');
echo 'Not Found';
