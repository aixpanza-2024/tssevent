<?php
// Copy this file to config.php and fill in the real values.
// config.php is git-ignored so secrets never reach the repository.

// Meta WhatsApp Cloud API access token
define('META_WHATSAPP_TOKEN', 'YOUR_META_WHATSAPP_TOKEN');

// ---------------------------------------------------------------
// TransNational registration settings
// ---------------------------------------------------------------
// Database (registrations go in the tn_registrations table, which is
// created automatically on first use).
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_NAME')) define('DB_NAME', 'your_database');

// WhatsApp confirmation template name (body parameters: name, programme, refno).
// Leave empty to skip sending.
if (!defined('TN_WA_TEMPLATE')) define('TN_WA_TEMPLATE', '');
if (!defined('TN_WA_PHONE_ID')) define('TN_WA_PHONE_ID', 'YOUR_PHONE_NUMBER_ID');

// Counselling team WhatsApp, shown on the page and success screen.
if (!defined('TN_WHATSAPP_DISPLAY')) define('TN_WHATSAPP_DISPLAY', '+91 808 633 6664');
if (!defined('TN_WHATSAPP_LINK')) define('TN_WHATSAPP_LINK', 'https://wa.me/918086336664');

// Admin panel login (adminpanel/login.php).
// Generate a hash with:
//   php -r "echo password_hash('YourPassword', PASSWORD_DEFAULT);"
if (!defined('TN_ADMIN_USER')) define('TN_ADMIN_USER', 'admin');
if (!defined('TN_ADMIN_PASS_HASH')) define('TN_ADMIN_PASS_HASH', 'PASTE_PASSWORD_HASH_HERE');
