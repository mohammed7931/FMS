# FMS v1.9 — Password policy and reset update

For isolated local/testing environments the password minimum is six characters.
For other environments, the minimum is 15 characters for new or changed passwords.
The existing bcrypt hashing settings and login throttle are unchanged.

This is a patch for the installed v1.9 project. It does not replace the SQLite database,
.env, APP_KEY, previous searchable field update, dependencies, or balances.

1. Stop the development server and back up any locally edited files.
2. Extract the ZIP directly into the existing FMS_v1.9 folder containing artisan.
   Replace the matching files. The supplied console.php already includes reset-password;
   do not append the old snippet again.
3. Verify APP_ENV=local in .env for isolated local testing, and run:
   php artisan optimize:clear
4. Reset each existing account, using its actual email:
   php artisan fms:reset-password admin@fms.test
   php artisan fms:reset-password officer@fms.test
   php artisan fms:reset-password management@fms.test
5. Run php artisan serve --port=8001 and log in using your new passwords.

The CLI reset preserves the account, role and active/disabled status, invalidates database-backed
sessions for that account, clears its remember token and records an audit event without storing
the password or its hash in the audit log. No database migration or npm build is required.

For real data or hosting, use APP_ENV=production and reset any short test passwords to strong,
unique passwords of at least 15 characters before deployment. Changing the configured minimum
does not automatically replace existing passwords or prevent existing shorter passwords from logging in.
Do not expose an APP_ENV=local development installation to the network.

Optional isolated regression check: php artisan test --filter=PasswordPolicyTest
A PHP runtime was unavailable in the preparation environment; feature tests were written but
not executed here. The patch was checked structurally.
