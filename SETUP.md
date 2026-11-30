# TransNational Global – Event / Registration Site

PHP site with the "Check Your Eligibility" registration form, confirmation page and a password-protected admin panel.

## Setup
1. Put the project in your web root (e.g. `htdocs/eventtransnational`).
2. Copy `config.example.php` to `config.php` and fill in the database, WhatsApp and admin settings.
3. Create the admin password hash:
   `php -r "echo password_hash('YourPassword', PASSWORD_DEFAULT);"` and paste it into `TN_ADMIN_PASS_HASH`.
4. Open `index.php` for the site and `adminpanel/` for the admin panel.

`config.php` is git-ignored – never commit real tokens or passwords.
