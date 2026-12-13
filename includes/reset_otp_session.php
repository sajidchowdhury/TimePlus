<?php
/**
 * includes/reset_otp_session.php
 *
 * MISSING FILE RESTORED (was referenced by login_success.php but not committed).
 * Called via fetch() right after a successful OTP verification.
 * Clears the temporary OTP login state; the real access token
 * (admin_access_token) was already set by DeviceLogger::OtpVarifiaction().
 */

session_start();

// Clear OTP-related temporary session keys
unset($_SESSION['otp_start_time']);   // set by login_success.php
unset($_SESSION['admin_temp_user_id']); // temp id used only until OTP verify

header('Content-Type: application/json');
echo json_encode(['status' => 'success', 'message' => 'OTP session reset']);
exit;
