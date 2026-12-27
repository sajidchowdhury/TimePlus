<?php

/*
 * Sales Return endpoint.
 *
 * FIX (sales return "An error occurred! Please try again"):
 * The browser did `res.json()` on this response. Whenever PHP printed even one
 * warning/notice/deprecation before the JSON (or died with a raw error page),
 * the response was no longer valid JSON, `res.json()` rejected, and the UI
 * fell into the generic catch in js/sales_return.js.
 *
 * This endpoint therefore guarantees a PURE JSON answer:
 *  - errors are logged, never printed (display_errors off here);
 *  - output buffering discards any accidental output before the JSON;
 *  - PHP warnings/notices are converted to exceptions and returned as JSON;
 *  - everything is caught with `Throwable` (TypeError/Error included);
 *  - values are normalized (empty/zero expiry dates become null) so strict
 *    SQL mode cannot kill the insert with "Incorrect date value: ''".
 */

// Never print PHP errors into the AJAX response; log them to the server log.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

// Discard any accidental output so the JSON body stays clean.
while (ob_get_level() > 0) {
    ob_end_clean();
}
ob_start();

// Convert PHP warnings/notices into catchable exceptions so they come back as
// a JSON message instead of corrupting the response body.
set_error_handler(function ($severity, $message, $file, $line) {
    // Respect @-suppressed errors.
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

/**
 * Send the final JSON answer: clean every open buffer first, then echo and stop.
 */
function sales_return_send(array $payload) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sales_return_send([
        'status' => 'error',
        'message' => 'Invalid request method.'
    ]);
}

// Read and decode the JSON request body
$rawData = file_get_contents("php://input");
$data = json_decode($rawData, true);

// Validate structure and required keys
if (
    !isset($data['items'], $data['sales_id'], $data['customer_id'], $data['invoice_date']) ||
    !is_array($data['items']) || empty($data['items'])
) {
    sales_return_send([
        'status' => 'error',
        'message' => 'Missing or invalid data.'
    ]);
}

include "autoloader.inc.php"; // Include your autoloader

// Extract values
$items        = $data['items'];
$sales_id     = $data['sales_id'];
$customer_id  = $data['customer_id'];
$invoice_date = $data['invoice_date'];

try {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Normalize each item before it reaches the controller/SQL layer:
    //  - '' or '0000-00-00' expiry dates are stored as NULL (strict SQL mode
    //    rejects empty strings for DATE columns);
    //  - quantities/prices become numbers;
    //  - missing notes default to 'N/A' (same default the UI uses).
    foreach ($items as &$item) {
        if (!isset($item['note']) || trim((string) $item['note']) === '') {
            $item['note'] = 'N/A';
        }
        if (!isset($item['expiry_date']) || $item['expiry_date'] === '' || $item['expiry_date'] === '0000-00-00') {
            $item['expiry_date'] = null;
        }
        $item['return_now'] = (float) $item['return_now'];
        $item['price']      = (float) $item['price'];
        $item['product_id'] = (int) $item['product_id'];
    }
    unset($item);

    // Call your controller
    $return = new SalesReturnContr('Sales Return', $items, '', '', $customer_id, $invoice_date, $sales_id);
    $response = $return->Action();

    // Output the result as JSON
    sales_return_send(is_array($response) ? $response : ['status' => 'error', 'message' => 'Unexpected controller response.']);
} catch (Throwable $e) {
    // Handle any errors gracefully (Exception AND Error/TypeError now)
    sales_return_send([
        'status' => 'error',
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
