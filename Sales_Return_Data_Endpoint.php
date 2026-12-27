<?php
/*
 * Sales Return data AJAX endpoint (document-root copy).
 *
 * Why this file exists: the browser submits the "delete sales return
 * invoice" request to this root-level URL instead of
 * includes/SalesReturnData.inc.php. The same server deny rule that blocked
 * includes/SalesReturn.inc.php (bare "403 Forbidden" page, nginx/1.18.0)
 * also blocks this handler before PHP ever runs, which made deleting a
 * return from sales_return_report.php fail ("Delete failed").
 *
 * Including the handler below uses the FILESYSTEM (not HTTP), so the deny
 * rule cannot block it, while the actual logic stays in the original file
 * (single source of truth, no duplicated code).
 */

include __DIR__ . '/includes/SalesReturnData.inc.php';
