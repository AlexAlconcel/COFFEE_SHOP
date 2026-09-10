<?php
/**
 * Include AppDialog assets. Set $app_dialog_base before including.
 * Example: $app_dialog_base = '../assets'; include '../includes/app-dialog.php';
 */
if (!isset($app_dialog_base)) {
    $app_dialog_base = '../assets';
}
$adb = htmlspecialchars(rtrim($app_dialog_base, '/'), ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="<?php echo $adb; ?>/css/app-dialog.css">
<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
if (!empty($_SESSION['app_dialog_message'])) {
    $flashMsg = htmlspecialchars($_SESSION['app_dialog_message'], ENT_QUOTES, 'UTF-8');
    $flashType = htmlspecialchars($_SESSION['app_dialog_type'] ?? 'info', ENT_QUOTES, 'UTF-8');
    $flashRedirect = !empty($_SESSION['app_dialog_redirect']) ? htmlspecialchars($_SESSION['app_dialog_redirect'], ENT_QUOTES, 'UTF-8') : '';
    echo '<div id="app-dialog-flash" style="display:none" data-message="' . $flashMsg . '" data-type="' . $flashType . '"';
    if ($flashRedirect) {
        echo ' data-redirect="' . $flashRedirect . '"';
    }
    echo '></div>';
    unset($_SESSION['app_dialog_message'], $_SESSION['app_dialog_type'], $_SESSION['app_dialog_redirect']);
}
?>
