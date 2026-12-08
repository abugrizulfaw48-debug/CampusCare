<?php
// XAMPP defaults: user "root" with no password. Change these if yours differ.
define('DB_HOST', '127.0.0.1');
define('DB_NAME', getenv('CLINIC_DB') ?: 'clinic');
define('DB_USER', 'root');
define('DB_PASS', '');
// URL folder name under htdocs (http://localhost/clinic-queue)
define('BASE', '/clinic-queue');
// Africa's Talking sandbox. Leave empty for dry-run (texts are written to sms-log.txt).
define('AT_USERNAME', '');   // use 'sandbox'
define('AT_API_KEY', '');
