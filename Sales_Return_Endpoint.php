<?php
/*
 * Sales Return AJAX endpoint (document-root copy).
 *
 * Why this file exists: the browser submits the sales return to this
 * root-level URL instead of includes/SalesReturn.inc.php. Some hardened
 * nginx / hosting-panel setups deny direct HTTP access to "includes/"
 * paths (or ".inc.php" files) with a bare "403 Forbidden" page before PHP
 * ever runs, which made every sales return fail with
 * "Invalid server response: 403 Forbidden".
 *
 * Including the handler below uses the FILESYSTEM (not HTTP), so the deny
 * rules cannot block it, while the actual logic stays in the original file
 * (single source of truth, no duplicated code).
 */

include __DIR__ . '/includes/SalesReturn.inc.php';
