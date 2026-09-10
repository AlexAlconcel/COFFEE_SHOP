<?php
session_start();
include 'connections.php';
require_once __DIR__ . '/../includes/ingredient_lots.php';

header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo '<p class="text-danger">Unauthorized</p>';
    exit;
}

$ingredient_id = (int) ($_GET['ingredient_id'] ?? 0);
if ($ingredient_id <= 0) {
    echo '<p class="text-muted">Invalid ingredient.</p>';
    exit;
}

$ing = mysqli_fetch_assoc(mysqli_query($link, "SELECT ingredient_name, unit FROM ingredients WHERE id = $ingredient_id LIMIT 1"));
if (!$ing) {
    echo '<p class="text-muted">Ingredient not found.</p>';
    exit;
}

$lots = ingredient_get_active_lots($link, $ingredient_id);
$unit = htmlspecialchars($ing['unit']);
$name = htmlspecialchars($ing['ingredient_name']);

if (count($lots) === 0) {
    echo '<p class="text-muted">No active lots for <strong>' . $name . '</strong>. Use <em>Receive stock</em> to add a delivery.</p>';
    exit;
}

// Merge lots with the same expiry date
$merged_lots = [];
foreach ($lots as $lot) {
    $expiry = $lot['expiry_date'] ?? '';
    $key = $expiry ?: 'no_expiry'; // Use 'no_expiry' as key for lots without expiry date
    
    if (!isset($merged_lots[$key])) {
        $merged_lots[$key] = [
            'expiry_date' => $expiry,
            'qty_remaining' => 0,
            'received_dates' => [],
            'notes' => []
        ];
    }
    
    $merged_lots[$key]['qty_remaining'] += floatval($lot['qty_remaining']);
    $merged_lots[$key]['received_dates'][] = date('M j, Y', strtotime($lot['received_at']));
    if (!empty($lot['notes'])) {
        $merged_lots[$key]['notes'][] = $lot['notes'];
    }
}

// Sort by expiry date (FEFO - First Expired, First Out)
uasort($merged_lots, function($a, $b) {
    if (empty($a['expiry_date']) && empty($b['expiry_date'])) return 0;
    if (empty($a['expiry_date'])) return 1;
    if (empty($b['expiry_date'])) return -1;
    return strcmp($a['expiry_date'], $b['expiry_date']);
});
?>
<p class="mb-2"><strong><?php echo $name; ?></strong> — active lots (FEFO order)</p>
<div class="table-responsive">
    <table class="table table-sm table-bordered mb-0">
        <thead class="thead-light">
            <tr>
                <th>Received</th>
                <th>Remaining</th>
                <th>Expiry</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($merged_lots as $merged):
                $rem = floatval($merged['qty_remaining']);
                $expiry = $merged['expiry_date'];
                $expiry_label = $expiry ? date('M j, Y', strtotime($expiry)) : '—';
                $expiry_class = '';
                if ($expiry) {
                    $days = (int) floor((strtotime($expiry) - strtotime('today')) / 86400);
                    if ($days < 0) {
                        $expiry_class = 'text-danger font-weight-bold';
                    } elseif ($days <= 3) {
                        $expiry_class = 'text-warning font-weight-bold';
                    }
                }
                
                // Combine received dates (remove duplicates and join)
                $received_dates = array_unique($merged['received_dates']);
                $received_display = implode('; ', $received_dates);
                
                // Combine notes (remove empty and join)
                $notes_display = !empty($merged['notes']) ? implode('; ', $merged['notes']) : '';
            ?>
            <tr>
                <td><?php echo htmlspecialchars($received_display); ?></td>
                <td><?php echo number_format($rem, 2); ?> <?php echo $unit; ?></td>
                <td class="<?php echo $expiry_class; ?>"><?php echo htmlspecialchars($expiry_label); ?></td>
                <td><?php echo htmlspecialchars($notes_display); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
