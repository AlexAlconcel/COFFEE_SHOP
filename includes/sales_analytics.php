<?php
/**
 * Combined online + POS sales analytics.
 */

function sales_analytics_period_range($period, $reference_date = null)
{
    $ref = $reference_date ? strtotime($reference_date) : time();
    if ($ref === false) {
        $ref = time();
    }

    $period = strtolower(trim($period));
    switch ($period) {
        case 'weekly':
            $start = strtotime('monday this week', $ref);
            $end = strtotime('sunday this week 23:59:59', $ref);
            $label = 'This week (' . date('M d', $start) . ' – ' . date('M d, Y', $end) . ')';
            break;
        case 'monthly':
            $start = strtotime(date('Y-m-01', $ref));
            $end = strtotime(date('Y-m-t 23:59:59', $ref));
            $label = date('F Y', $ref);
            break;
        case 'yearly':
            $start = strtotime(date('Y-01-01', $ref));
            $end = strtotime(date('Y-12-31 23:59:59', $ref));
            $label = date('Y', $ref);
            break;
        case 'daily':
        default:
            $period = 'daily';
            $start = strtotime(date('Y-m-d', $ref));
            $end = strtotime(date('Y-m-d 23:59:59', $ref));
            $label = date('F d, Y', $ref);
            break;
    }

    return [
        'period' => $period,
        'start' => date('Y-m-d H:i:s', $start),
        'end' => date('Y-m-d H:i:s', $end),
        'label' => $label,
        'ref_date' => date('Y-m-d', $ref),
    ];
}

function sales_analytics_online_totals($link, $start, $end)
{
    $start_esc = mysqli_real_escape_string($link, $start);
    $end_esc = mysqli_real_escape_string($link, $end);
    $sql = "SELECT COUNT(*) AS order_count, COALESCE(SUM(total_amount), 0) AS revenue
            FROM orders
            WHERE order_status != 'cancelled'
            AND payment_status = 'paid'
            AND created_at >= '$start_esc' AND created_at <= '$end_esc'";
    $row = mysqli_fetch_assoc(mysqli_query($link, $sql));
    return [
        'order_count' => (int) ($row['order_count'] ?? 0),
        'revenue' => (float) ($row['revenue'] ?? 0),
    ];
}

function sales_analytics_pos_totals($link, $start, $end)
{
    $t = mysqli_query($link, "SHOW TABLES LIKE 'pos_orders'");
    if (!$t || mysqli_num_rows($t) === 0) {
        return ['order_count' => 0, 'revenue' => 0.0];
    }
    $start_esc = mysqli_real_escape_string($link, $start);
    $end_esc = mysqli_real_escape_string($link, $end);
    $sql = "SELECT COUNT(*) AS order_count, COALESCE(SUM(total_amount), 0) AS revenue
            FROM pos_orders
            WHERE order_status != 'cancelled'
            AND created_at >= '$start_esc' AND created_at <= '$end_esc'";
    $row = mysqli_fetch_assoc(mysqli_query($link, $sql));
    return [
        'order_count' => (int) ($row['order_count'] ?? 0),
        'revenue' => (float) ($row['revenue'] ?? 0),
    ];
}

function sales_analytics_combined($link, $period, $reference_date = null)
{
    $range = sales_analytics_period_range($period, $reference_date);
    $online = sales_analytics_online_totals($link, $range['start'], $range['end']);
    $pos = sales_analytics_pos_totals($link, $range['start'], $range['end']);

    return [
        'range' => $range,
        'online' => $online,
        'pos' => $pos,
        'total_orders' => $online['order_count'] + $pos['order_count'],
        'total_revenue' => $online['revenue'] + $pos['revenue'],
    ];
}

function sales_analytics_chart_points($link, $period, $reference_date = null)
{
    $range = sales_analytics_period_range($period, $reference_date);
    $points = [];

    if ($period === 'daily') {
        for ($h = 0; $h < 24; $h++) {
            $label = sprintf('%02d:00', $h);
            $points[$label] = ['online' => 0.0, 'pos' => 0.0];
        }
        $start_esc = mysqli_real_escape_string($link, $range['start']);
        $end_esc = mysqli_real_escape_string($link, $range['end']);

        $oq = mysqli_query($link, "SELECT HOUR(created_at) AS h, SUM(total_amount) AS s FROM orders
            WHERE order_status != 'cancelled' AND payment_status = 'paid'
            AND created_at >= '$start_esc' AND created_at <= '$end_esc'
            GROUP BY HOUR(created_at)");
        while ($oq && ($r = mysqli_fetch_assoc($oq))) {
            $key = sprintf('%02d:00', (int) $r['h']);
            if (isset($points[$key])) {
                $points[$key]['online'] = (float) $r['s'];
            }
        }

        $pq = mysqli_query($link, "SHOW TABLES LIKE 'pos_orders'");
        if ($pq && mysqli_num_rows($pq) > 0) {
            $pr = mysqli_query($link, "SELECT HOUR(created_at) AS h, SUM(total_amount) AS s FROM pos_orders
                WHERE order_status != 'cancelled'
                AND created_at >= '$start_esc' AND created_at <= '$end_esc'
                GROUP BY HOUR(created_at)");
            while ($pr && ($r = mysqli_fetch_assoc($pr))) {
                $key = sprintf('%02d:00', (int) $r['h']);
                if (isset($points[$key])) {
                    $points[$key]['pos'] = (float) $r['s'];
                }
            }
        }
        return $points;
    }

    if ($period === 'weekly') {
        $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        foreach ($days as $d) {
            $points[$d] = ['online' => 0.0, 'pos' => 0.0];
        }
        $start_esc = mysqli_real_escape_string($link, $range['start']);
        $end_esc = mysqli_real_escape_string($link, $range['end']);
        $day_map = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

        $oq = mysqli_query($link, "SELECT DAYOFWEEK(created_at) AS dow, SUM(total_amount) AS s FROM orders
            WHERE order_status != 'cancelled' AND payment_status = 'paid'
            AND created_at >= '$start_esc' AND created_at <= '$end_esc'
            GROUP BY DAYOFWEEK(created_at)");
        while ($oq && ($r = mysqli_fetch_assoc($oq))) {
            $mysql_dow = (int) $r['dow'];
            $idx = $mysql_dow === 1 ? 7 : $mysql_dow - 1;
            if (isset($day_map[$idx])) {
                $points[$day_map[$idx]]['online'] = (float) $r['s'];
            }
        }

        $pq = mysqli_query($link, "SHOW TABLES LIKE 'pos_orders'");
        if ($pq && mysqli_num_rows($pq) > 0) {
            $pr = mysqli_query($link, "SELECT DAYOFWEEK(created_at) AS dow, SUM(total_amount) AS s FROM pos_orders
                WHERE order_status != 'cancelled'
                AND created_at >= '$start_esc' AND created_at <= '$end_esc'
                GROUP BY DAYOFWEEK(created_at)");
            while ($pr && ($r = mysqli_fetch_assoc($pr))) {
                $mysql_dow = (int) $r['dow'];
                $idx = $mysql_dow === 1 ? 7 : $mysql_dow - 1;
                if (isset($day_map[$idx])) {
                    $points[$day_map[$idx]]['pos'] = (float) $r['s'];
                }
            }
        }
        return $points;
    }

    if ($period === 'monthly') {
        $days_in_month = (int) date('t', strtotime($range['ref_date']));
        for ($d = 1; $d <= $days_in_month; $d++) {
            $points[(string) $d] = ['online' => 0.0, 'pos' => 0.0];
        }
        $start_esc = mysqli_real_escape_string($link, $range['start']);
        $end_esc = mysqli_real_escape_string($link, $range['end']);

        $oq = mysqli_query($link, "SELECT DAY(created_at) AS d, SUM(total_amount) AS s FROM orders
            WHERE order_status != 'cancelled' AND payment_status = 'paid'
            AND created_at >= '$start_esc' AND created_at <= '$end_esc'
            GROUP BY DAY(created_at)");
        while ($oq && ($r = mysqli_fetch_assoc($oq))) {
            $key = (string) (int) $r['d'];
            if (isset($points[$key])) {
                $points[$key]['online'] = (float) $r['s'];
            }
        }

        $pq = mysqli_query($link, "SHOW TABLES LIKE 'pos_orders'");
        if ($pq && mysqli_num_rows($pq) > 0) {
            $pr = mysqli_query($link, "SELECT DAY(created_at) AS d, SUM(total_amount) AS s FROM pos_orders
                WHERE order_status != 'cancelled'
                AND created_at >= '$start_esc' AND created_at <= '$end_esc'
                GROUP BY DAY(created_at)");
            while ($pr && ($r = mysqli_fetch_assoc($pr))) {
                $key = (string) (int) $r['d'];
                if (isset($points[$key])) {
                    $points[$key]['pos'] = (float) $r['s'];
                }
            }
        }
        return $points;
    }

    // yearly — by month
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    foreach ($months as $m) {
        $points[$m] = ['online' => 0.0, 'pos' => 0.0];
    }
    $year = date('Y', strtotime($range['ref_date']));
    $start_esc = mysqli_real_escape_string($link, $year . '-01-01 00:00:00');
    $end_esc = mysqli_real_escape_string($link, $year . '-12-31 23:59:59');

    $oq = mysqli_query($link, "SELECT MONTH(created_at) AS m, SUM(total_amount) AS s FROM orders
        WHERE order_status != 'cancelled' AND payment_status = 'paid'
        AND created_at >= '$start_esc' AND created_at <= '$end_esc'
        GROUP BY MONTH(created_at)");
    while ($oq && ($r = mysqli_fetch_assoc($oq))) {
        $idx = (int) $r['m'] - 1;
        if (isset($months[$idx])) {
            $points[$months[$idx]]['online'] = (float) $r['s'];
        }
    }

    $pq = mysqli_query($link, "SHOW TABLES LIKE 'pos_orders'");
    if ($pq && mysqli_num_rows($pq) > 0) {
        $pr = mysqli_query($link, "SELECT MONTH(created_at) AS m, SUM(total_amount) AS s FROM pos_orders
            WHERE order_status != 'cancelled'
            AND created_at >= '$start_esc' AND created_at <= '$end_esc'
            GROUP BY MONTH(created_at)");
        while ($pr && ($r = mysqli_fetch_assoc($pr))) {
            $idx = (int) $r['m'] - 1;
            if (isset($months[$idx])) {
                $points[$months[$idx]]['pos'] = (float) $r['s'];
            }
        }
    }
    return $points;
}
