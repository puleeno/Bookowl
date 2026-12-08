<?php

declare(strict_types=1);

define('DB_CONNECTION', 'pgsql');
define('DB_NAME', 'bookowl');
define('DB_USER', 'prestoworld');
define('DB_PASSWORD', 'prestoworld');
define('DB_HOST', '127.0.0.1');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');

define('DB_PGSQL_DATABASE', 'bookowl');
define('DB_PGSQL_HOST', '127.0.0.1');
define('DB_PGSQL_PORT', 5432);
define('DB_PGSQL_USERNAME', 'prestoworld');
define('DB_PGSQL_PASSWORD', 'prestoworld');

$table_prefix = 'bow_';

define('AUTH_KEY', 'Ym9va293bC1hdXRoLWtleS1jaGFuZ2UtbWU');
define('SECURE_AUTH_KEY', 'Ym9va293bC1zZWN1cmUtYXV0aC1rZXktY2hhbmdlLW1l');
define('LOGGED_IN_KEY', 'Ym9va293bC1sb2dnZWQtaW4ta2V5LWNoYW5nZS1tZQ');
define('NONCE_KEY', 'Ym9va293bC1ub25jZS1rZXktY2hhbmdlLW1l');
define('AUTH_SALT', 'Ym9va293bC1hdXRoLXNhbHQtY2hhbmdlLW1l');
define('SECURE_AUTH_SALT', 'Ym9va293bC1zZWN1cmUtYXV0aC1zYWx0LWNoYW5nZS1tZQ');
define('LOGGED_IN_SALT', 'Ym9va293bC1sb2dnZWQtaW4tc2FsdC1jaGFuZ2UtbWU');
define('NONCE_SALT', 'Ym9va293bC1ub25jZS1zYWx0LWNoYW5nZS1tZQ');

define('APP_ENV', getenv('APP_ENV') ?: 'local');
define('APP_DEBUG', filter_var(getenv('APP_DEBUG') ?: 'true', FILTER_VALIDATE_BOOLEAN));
define('APP_URL', getenv('APP_URL') ?: 'https://bookowl.org');

define('PW_DEBUG', true);
define('PW_ACTIVE_THEME', 'jankx');
define('PW_THEME_ACTIVE', 'jankx');

define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);