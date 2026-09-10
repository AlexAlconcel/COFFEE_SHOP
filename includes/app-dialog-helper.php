<?php
/**
 * Set a flash message shown via AppDialog on the next page load.
 */
function app_dialog_set_flash($message, $type = 'info', $redirect = null) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['app_dialog_message'] = $message;
    $_SESSION['app_dialog_type'] = $type;
    if ($redirect) {
        $_SESSION['app_dialog_redirect'] = $redirect;
    }
}
