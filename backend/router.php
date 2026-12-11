<?php
/**
 * Development bootstrap for the PHP API.
 * Run:  npm run backend:dev        (→ php -S localhost:8091 backend/router.php)
 * The PHP built-in server routes every request through this script.
 *
 * Dev-only: allows the verified-badge feature to use a local SQLite store
 * when no MySQL is configured. Production (Apache/cPanel) never sets this,
 * so it requires MySQL — see backend/lib/verify.php.
 */
putenv('KABARO_DEV_DB=sqlite');

require __DIR__ . '/api/index.php';