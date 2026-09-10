<?php
if (!isset($app_dialog_base)) {
    $app_dialog_base = '../assets';
}
$adb = htmlspecialchars(rtrim($app_dialog_base, '/'), ENT_QUOTES, 'UTF-8');
?>
<script src="<?php echo $adb; ?>/js/app-dialog.js"></script>
