<?php
/**
 * Ingredient stock lots (FEFO by expiry) with cached total on ingredients.stock_quantity.
 */

function ingredient_lots_ensure_schema($link)
{
    $t = mysqli_query($link, "SHOW TABLES LIKE 'ingredient_lots'");
    if ($t && mysqli_num_rows($t) === 0) {
        mysqli_query($link, "CREATE TABLE ingredient_lots (
            id int(11) NOT NULL AUTO_INCREMENT,
            ingredient_id int(11) NOT NULL,
            qty_received decimal(10,2) NOT NULL,
            qty_remaining decimal(10,2) NOT NULL,
            expiry_date date DEFAULT NULL,
            received_at datetime NOT NULL DEFAULT current_timestamp(),
            notes varchar(255) DEFAULT NULL,
            status enum('active','depleted','expired') NOT NULL DEFAULT 'active',
            PRIMARY KEY (id),
            KEY ingredient_id (ingredient_id),
            KEY idx_fefo (ingredient_id, status, expiry_date, received_at),
            CONSTRAINT ingredient_lots_ingredient_fk
                FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    ingredient_lots_migrate_opening_balances($link);
}

/** One opening lot per ingredient that has stock but no lots yet. */
function ingredient_lots_migrate_opening_balances($link)
{
    $sql = "SELECT i.id, i.stock_quantity
            FROM ingredients i
            WHERE i.stock_quantity > 0
              AND NOT EXISTS (SELECT 1 FROM ingredient_lots l WHERE l.ingredient_id = i.id)";
    $res = mysqli_query($link, $sql);
    if (!$res) {
        return;
    }
    while ($row = mysqli_fetch_assoc($res)) {
        $iid = (int) $row['id'];
        $qty = floatval($row['stock_quantity']);
        $notes = mysqli_real_escape_string($link, 'Opening balance');
        mysqli_query($link, "INSERT INTO ingredient_lots (ingredient_id, qty_received, qty_remaining, notes, status)
            VALUES ($iid, $qty, $qty, '$notes', 'active')");
    }
}

function ingredient_sync_stock_total($link, $ingredient_id)
{
    $ingredient_id = (int) $ingredient_id;
    $sum_res = mysqli_query($link, "SELECT COALESCE(SUM(qty_remaining), 0) AS total
        FROM ingredient_lots
        WHERE ingredient_id = $ingredient_id AND status = 'active' AND qty_remaining > 0");
    $total = 0.0;
    if ($sum_res && ($row = mysqli_fetch_assoc($sum_res))) {
        $total = floatval($row['total']);
    }
    mysqli_query($link, "UPDATE ingredients SET stock_quantity = $total WHERE id = $ingredient_id");
    return $total;
}

function ingredient_lot_receive($link, $ingredient_id, $qty, $expiry_date = null, $notes = '')
{
    ingredient_lots_ensure_schema($link);
    $ingredient_id = (int) $ingredient_id;
    $qty = max(0, floatval($qty));
    if ($ingredient_id <= 0 || $qty <= 0) {
        return false;
    }

    $expiry_sql = 'NULL';
    if ($expiry_date !== null && $expiry_date !== '') {
        $expiry_esc = mysqli_real_escape_string($link, $expiry_date);
        $expiry_sql = "'$expiry_esc'";
    }
    $notes_esc = mysqli_real_escape_string($link, trim((string) $notes));

    $ok = mysqli_query($link, "INSERT INTO ingredient_lots (ingredient_id, qty_received, qty_remaining, expiry_date, notes, status)
        VALUES ($ingredient_id, $qty, $qty, $expiry_sql, '$notes_esc', 'active')");
    if ($ok) {
        ingredient_sync_stock_total($link, $ingredient_id);
    }
    return (bool) $ok;
}

/**
 * Deduct using FEFO: earliest expiry date first, then oldest delivery.
 * Lots without expiry are used after dated lots. Expired lots are skipped.
 */
function ingredient_lot_deduct($link, $ingredient_id, $qty)
{
    ingredient_lots_ensure_schema($link);
    $ingredient_id = (int) $ingredient_id;
    $remaining = max(0, floatval($qty));
    if ($ingredient_id <= 0 || $remaining <= 0) {
        return true;
    }

    $fefo_order = '(expiry_date IS NULL), expiry_date ASC, received_at ASC, id ASC';
    $base_where = "ingredient_id = $ingredient_id AND status = 'active' AND qty_remaining > 0";

    // Pass 1: non-expired lots only (earliest expiry first)
    $sql = "SELECT id, qty_remaining, expiry_date
            FROM ingredient_lots
            WHERE $base_where AND (expiry_date IS NULL OR expiry_date >= CURDATE())
            ORDER BY $fefo_order";
    $res = mysqli_query($link, $sql);
    if (!$res) {
        return false;
    }

    while ($remaining > 0 && ($lot = mysqli_fetch_assoc($res))) {
        $remaining = ingredient_lot_deduct_from_row($link, $lot, $remaining);
    }

    ingredient_sync_stock_total($link, $ingredient_id);
    return $remaining <= 0.00001;
}

function ingredient_lot_deduct_from_row($link, array $lot, $remaining)
{
    $remaining = max(0, floatval($remaining));
    if ($remaining <= 0) {
        return 0.0;
    }

    $lot_id = (int) $lot['id'];
    $available = floatval($lot['qty_remaining']);
    if ($available <= 0) {
        return $remaining;
    }
    $take = min($available, $remaining);
    $new_qty = $available - $take;
    $remaining -= $take;
    $status = $new_qty <= 0 ? 'depleted' : 'active';
    $status_esc = mysqli_real_escape_string($link, $status);
    mysqli_query($link, "UPDATE ingredient_lots
        SET qty_remaining = $new_qty, status = '$status_esc'
        WHERE id = $lot_id");
    return $remaining;
}

function ingredient_get_active_lots($link, $ingredient_id)
{
    ingredient_lots_ensure_schema($link);
    $ingredient_id = (int) $ingredient_id;
    $lots = [];
    $sql = "SELECT id, qty_received, qty_remaining, expiry_date, received_at, notes, status
            FROM ingredient_lots
            WHERE ingredient_id = $ingredient_id AND qty_remaining > 0
            ORDER BY (expiry_date IS NULL), expiry_date ASC, received_at ASC";
    $res = mysqli_query($link, $sql);
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $lots[] = $row;
    }
    return $lots;
}

function ingredient_lot_count_active($link, $ingredient_id)
{
    $ingredient_id = (int) $ingredient_id;
    $res = mysqli_query($link, "SELECT COUNT(*) AS c FROM ingredient_lots
        WHERE ingredient_id = $ingredient_id AND status = 'active' AND qty_remaining > 0");
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        return (int) $row['c'];
    }
    return 0;
}

/** Short label for list: earliest expiry among active lots. */
function ingredient_expiry_summary($link, $ingredient_id)
{
    $ingredient_id = (int) $ingredient_id;
    $res = mysqli_query($link, "SELECT expiry_date, SUM(qty_remaining) AS qty
        FROM ingredient_lots
        WHERE ingredient_id = $ingredient_id AND status = 'active' AND qty_remaining > 0 AND expiry_date IS NOT NULL
        GROUP BY expiry_date
        ORDER BY expiry_date ASC
        LIMIT 1");
    if (!$res || mysqli_num_rows($res) === 0) {
        return null;
    }
    $row = mysqli_fetch_assoc($res);
    $expiry = $row['expiry_date'];
    $days = (int) floor((strtotime($expiry) - strtotime('today')) / 86400);
    return [
        'expiry_date' => $expiry,
        'qty' => floatval($row['qty']),
        'days_left' => $days,
    ];
}

function ingredient_format_expiry_badge($summary)
{
    if ($summary === null) {
        return '';
    }
    $days = $summary['days_left'];
    $date = date('M j, Y', strtotime($summary['expiry_date']));
    if ($days < 0) {
        return '<span class="badge badge-danger" title="Expired">Expired ' . htmlspecialchars($date) . '</span>';
    }
    if ($days <= 3) {
        return '<span class="badge badge-warning" title="Use soon">Expires ' . htmlspecialchars($date) . '</span>';
    }
    return '<span class="badge badge-secondary" title="Earliest lot">Expires ' . htmlspecialchars($date) . '</span>';
}

/** Ingredients at or below low_stock_threshold (excludes water). */
function ingredient_get_low_stock_list($link, $limit = 20)
{
    ingredient_lots_ensure_schema($link);
    $limit = max(1, (int) $limit);
    $items = [];
    $res = mysqli_query(
        $link,
        "SELECT id, ingredient_name, unit, stock_quantity, low_stock_threshold
         FROM ingredients
         WHERE LOWER(ingredient_name) <> 'water'
           AND stock_quantity <= low_stock_threshold
         ORDER BY stock_quantity ASC, ingredient_name ASC
         LIMIT $limit"
    );
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $items[] = $row;
    }
    return $items;
}

/** Active lots expiring within $days (includes already expired). */
function ingredient_get_expiring_lots($link, $days = 7, $limit = 30)
{
    ingredient_lots_ensure_schema($link);
    $days = max(1, (int) $days);
    $limit = max(1, (int) $limit);
    $items = [];
    $res = mysqli_query(
        $link,
        "SELECT l.id, l.ingredient_id, l.qty_remaining, l.expiry_date, l.received_at,
                i.ingredient_name, i.unit,
                DATEDIFF(l.expiry_date, CURDATE()) AS days_left
         FROM ingredient_lots l
         INNER JOIN ingredients i ON i.id = l.ingredient_id
         WHERE l.status = 'active'
           AND l.qty_remaining > 0
           AND l.expiry_date IS NOT NULL
           AND l.expiry_date <= DATE_ADD(CURDATE(), INTERVAL $days DAY)
         ORDER BY l.expiry_date ASC, i.ingredient_name ASC
         LIMIT $limit"
    );
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $items[] = $row;
    }
    return $items;
}

/** Pastries below low-stock threshold. */
function pastry_get_low_stock_list($link, $limit = 20)
{
    require_once __DIR__ . '/pastry_inventory.php';
    pastry_inventory_ensure_schema($link);
    $limit = max(1, (int) $limit);
    $items = [];
    $res = mysqli_query($link, "SELECT * FROM pastries ORDER BY pastry_name ASC");
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $pieces = pastry_pieces_available($row);
        $threshold = floatval($row['low_stock_threshold_pieces']);
        if ($pieces <= $threshold) {
            $row['pieces_available'] = $pieces;
            $items[] = $row;
            if (count($items) >= $limit) {
                break;
            }
        }
    }
    return $items;
}
