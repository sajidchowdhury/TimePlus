<?php
/**
 * includes/secrets_loader.php  (COMMITTED)
 *
 * Loads runtime credentials from includes/secrets.php (NOT committed).
 * Setup on a new server:
 *   cp includes/secrets.sample.php includes/secrets.php
 *   (then edit includes/secrets.php with the real values)
 */

function secrets_load(): array {
    static $secrets = null;
    if ($secrets !== null) {
        return $secrets;
    }

    $file = __DIR__ . '/secrets.php';
    if (!file_exists($file)) {
        die(
            "Setup required: copy includes/secrets.sample.php to includes/secrets.php "
            . "and fill in the database, mail and SMS credentials."
        );
    }

    $secrets = require $file;
    if (!is_array($secrets)) {
        die("Invalid includes/secrets.php - it must `return [` an array `];`");
    }

    return $secrets;
}
