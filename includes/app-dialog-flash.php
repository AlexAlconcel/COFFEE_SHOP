<?php
/**
 * Output a flash message for AppDialog on page load.
 * @param string $message
 * @param string $type info|success|warning|error
 * @param string|null $redirect URL after OK
 */
function app_dialog_flash($message, $type = 'info', $redirect = null) {
    $msg = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    $typ = htmlspecialchars($type, ENT_QUOTES, 'UTF-8');
    echo '<div id="app-dialog-flash" style="display:none" data-message="' . $msg . '" data-type="' . $typ . '"';
    if ($redirect) {
        echo ' data-redirect="' . htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8') . '"';
    }
    echo '></div>';
}
