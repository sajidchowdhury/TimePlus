<?php
/**
 * includes/secrets.sample.php  (COMMITTED template)
 *
 * Copy this file to includes/secrets.php and fill in the real values.
 * includes/secrets.php is git-ignored - NEVER commit the real file.
 * After rotating any credential, update it here on the server only.
 */

return [
    // --- Database (must match what the app connects with) --------------
    'db_user' => 'timeplus_user',
    'db_pass' => 'CHANGE_ME_db_password',

    // --- OTP mail (Gmail account + app password, requires 2FA) ---------
    'smtp_user' => 'mycreativecodeotp@gmail.com',
    'smtp_pass' => 'CHANGE_ME_gmail_app_password',

    // OTPs are sent to the logging-in user's own email from the admin
    // table; if that row has no email, the OTP goes here instead.
    'otp_fallback_email' => 'salim.uddin197@gmail.com',

    // --- SMS gateway (jadusms) ------------------------------------------
    'sms_api_key' => 'CHANGE_ME_sms_api_key',
];
