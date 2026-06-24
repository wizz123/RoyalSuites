<?php
/* ============================================================
   setup_password.php
   Run this ONCE from the browser or CLI to generate the
   correct bcrypt hash for the seed Super Admin account,
   then UPDATE it in the database.

   Usage (CLI):  php setup_password.php
   Usage (web):  https://yourdomain.com/setup_password.php
                 → DELETE this file immediately after use.
   ============================================================ */

// Change this to your desired initial Super Admin password
$plain = 'Admin@1234';

$hash = password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]);

echo "Password : " . $plain . "\n";
echo "Hash     : " . $hash  . "\n\n";
echo "Run this SQL to update the seed admin:\n\n";
echo "UPDATE admins SET password_hash = '" . addslashes($hash) . "' WHERE email = 'admin@royalsuites.ph';\n";
