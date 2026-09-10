<?php
/**
 * Admin dashboard settings (income targets, etc.)
 */

function admin_settings_ensure_schema($link)
{
    mysqli_query($link, "CREATE TABLE IF NOT EXISTS `admin_settings` (
        `setting_key` varchar(64) NOT NULL,
        `setting_value` text NOT NULL,
        `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
        PRIMARY KEY (`setting_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function admin_setting_get($link, $key, $default = '')
{
    admin_settings_ensure_schema($link);
    $key = mysqli_real_escape_string($link, $key);
    $res = mysqli_query($link, "SELECT setting_value FROM admin_settings WHERE setting_key = '$key' LIMIT 1");
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        return $row['setting_value'];
    }
    return $default;
}

function admin_setting_set($link, $key, $value)
{
    admin_settings_ensure_schema($link);
    $key = mysqli_real_escape_string($link, $key);
    $value = mysqli_real_escape_string($link, (string) $value);
    mysqli_query($link, "INSERT INTO admin_settings (setting_key, setting_value)
        VALUES ('$key', '$value')
        ON DUPLICATE KEY UPDATE setting_value = '$value'");
}

function admin_income_targets_get($link)
{
    return [
        'daily' => max(0, floatval(admin_setting_get($link, 'daily_income_target', '30000'))),
        'weekly' => max(0, floatval(admin_setting_get($link, 'weekly_income_target', '7000'))),
        'monthly' => max(0, floatval(admin_setting_get($link, 'monthly_income_target', '30000'))),
    ];
}

function admin_income_targets_save($link, $daily, $weekly = null, $monthly = null)
{
    admin_setting_set($link, 'daily_income_target', max(0, floatval($daily)));
    if ($weekly !== null) {
        admin_setting_set($link, 'weekly_income_target', max(0, floatval($weekly)));
    }
    if ($monthly !== null) {
        admin_setting_set($link, 'monthly_income_target', max(0, floatval($monthly)));
    }
}

/** Today's income: online paid + POS (non-cancelled). */
function admin_today_income($link, $date = null)
{
    $date = $date ?: date('Y-m-d');
    $date = mysqli_real_escape_string($link, $date);

    $online = mysqli_fetch_assoc(mysqli_query(
        $link,
        "SELECT COALESCE(SUM(total_amount), 0) AS income FROM orders
         WHERE DATE(created_at) = '$date' AND payment_status = 'paid'"
    ));
    $pos = mysqli_fetch_assoc(mysqli_query(
        $link,
        "SELECT COALESCE(SUM(total_amount), 0) AS income FROM pos_orders
         WHERE DATE(created_at) = '$date' AND order_status != 'cancelled'"
    ));

    return floatval($online['income'] ?? 0) + floatval($pos['income'] ?? 0);
}

function admin_period_income($link, $start_date, $end_date)
{
    $start_date = mysqli_real_escape_string($link, $start_date);
    $end_date = mysqli_real_escape_string($link, $end_date);

    $online = mysqli_fetch_assoc(mysqli_query(
        $link,
        "SELECT COALESCE(SUM(total_amount), 0) AS income FROM orders
         WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date' AND payment_status = 'paid'"
    ));
    $pos = mysqli_fetch_assoc(mysqli_query(
        $link,
        "SELECT COALESCE(SUM(total_amount), 0) AS income FROM pos_orders
         WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date' AND order_status != 'cancelled'"
    ));

    return floatval($online['income'] ?? 0) + floatval($pos['income'] ?? 0);
}
