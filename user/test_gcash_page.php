<!DOCTYPE html>
<html>
<head>
    <title>Test GCash Page Access</title>
</head>
<body>
    <h1>Testing GCash Payment Page</h1>
    <p>If you can see this, the file is accessible.</p>
    
    <h2>Test Links:</h2>
    <ul>
        <li><a href="gcash_payment.php?order_id=1">Test GCash Payment Page (Order ID: 1)</a></li>
        <li><a href="test_gcash_redirect.php">Test Redirect to GCash Page</a></li>
    </ul>
    
    <h2>File Checks:</h2>
    <?php
    $gcash_file = __DIR__ . '/gcash_payment.php';
    if (file_exists($gcash_file)) {
        echo "<p style='color: green;'>✓ gcash_payment.php EXISTS at: " . $gcash_file . "</p>";
        echo "<p>File size: " . filesize($gcash_file) . " bytes</p>";
        echo "<p>Readable: " . (is_readable($gcash_file) ? 'YES' : 'NO') . "</p>";
    } else {
        echo "<p style='color: red;'>✗ gcash_payment.php NOT FOUND at: " . $gcash_file . "</p>";
    }
    ?>
</body>
</html>
