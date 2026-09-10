<?php
/**
 * PayPal Configuration
 * 
 * This file contains configuration settings for PayPal integration.
 * Update these values with your own PayPal API credentials.
 */

// PayPal Mode
// Set to 'sandbox' for testing, 'live' for production
define('PAYPAL_MODE', 'sandbox');

// PayPal API Credentials
if (PAYPAL_MODE === 'sandbox') {
    // Sandbox credentials - using PayPal's standard sandbox client ID
    define('PAYPAL_CLIENT_ID', 'sb');
    define('PAYPAL_SECRET', 'sb_secret_key');
} else {
    // Live credentials - replace with your actual production credentials
    define('PAYPAL_CLIENT_ID', 'YOUR_LIVE_CLIENT_ID');
    define('PAYPAL_SECRET', 'YOUR_LIVE_SECRET');
}

// Currency
define('PAYPAL_CURRENCY', 'PHP');

// PayPal Endpoints
define('PAYPAL_ENDPOINT', (PAYPAL_MODE === 'sandbox') 
    ? 'https://api-m.sandbox.paypal.com' 
    : 'https://api-m.paypal.com');

// Currency conversion rate (if needed)
// For demonstration, we're using a fixed conversion rate from PHP to USD
// In a real application, you would use a currency API to get the current rate
define('PHP_TO_USD_RATE', 0.02); // 1 PHP = 0.02 USD (example rate)

/**
 * Function to convert amount from PHP to USD
 * Used for demo purposes, as PayPal sandbox often requires USD
 */
function convertPHPtoUSD($amount) {
    return round($amount * PHP_TO_USD_RATE, 2);
}
?> 