<?php
// ============================================================
//  php/esewa_config.php  -  eSewa ePay v2 settings
// ============================================================
// TEST / SANDBOX credentials (publicly published by eSewa for developers).
// Swap these for your real merchant code + secret key before going live,
// and change ESEWA_FORM_URL to the production endpoint.

define('ESEWA_PRODUCT_CODE', 'EPAYTEST');
define('ESEWA_SECRET_KEY',   '8gBm/:&EnhH.1/q');
define('ESEWA_FORM_URL',     'https://rc-epay.esewa.com.np/api/epay/main/v2/form'); // test
// define('ESEWA_FORM_URL', 'https://epay.esewa.com.np/api/epay/main/v2/form');    // production

// Where eSewa redirects the customer back to after payment.
// BASE_URL must be reachable by the browser (adjust if your local folder name differs).
define('BASE_URL', 'http://localhost/actionfig_store');
define('ESEWA_SUCCESS_URL', BASE_URL . '/php/esewa_success.php');
define('ESEWA_FAILURE_URL', BASE_URL . '/php/esewa_failure.php');

/**
 * Build the base64 HMAC-SHA256 signature eSewa requires.
 * Field order must match $signed_field_names exactly.
 */
function esewa_signature($total_amount, $transaction_uuid, $product_code) {
    $message = "total_amount={$total_amount},transaction_uuid={$transaction_uuid},product_code={$product_code}";
    $hash = hash_hmac('sha256', $message, ESEWA_SECRET_KEY, true);
    return base64_encode($hash);
}
?>

