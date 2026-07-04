<?php
// create_checkout_session.php
require_once 'config.php';

// Route guard: They must be logged in to buy a subscription
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Your Stripe Secret API Keys (Get these from dashboard.stripe.com/apikeys)

$stripeUrl = 'https://api.stripe.com/v1/checkout/sessions';

// Prepare data for the $2.99 charge
$postData = [
    'success_url' => 'https://www.spectacu.com/stripe_webhook.php?session_id={CHECKOUT_SESSION_ID}&status=success',
    'cancel_url'  => 'https://www.spectacu.com/dashboard.php?status=cancelled',
    'mode'        => 'payment',
    'line_items[0][price_data][currency]'     => 'usd',
    'line_items[0][price_data][unit_amount]'   => 299, // Stripe calculates in cents ($2.99 = 299)
    'line_items[0][price_data][product_data][name]'        => 'Spectacu Premium Pro Access',
    'line_items[0][price_data][product_data][description]' => 'One-time upgrade for premium features',
    'line_items[0][quantity]'                 => 1,
    // Pass our local user identity down so Stripe can remember who bought this
    'metadata[user_id]'                       => $_SESSION['user_id'],
    'customer_email'                          => $_SESSION['user_email']
];

$ch = curl_init($stripeUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, $stripeSecretKey . ':');
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
$response = curl_exec($ch);
curl_close($ch);

$session = json_decode($response, true);

if (isset($session['url'])) {
    // Log intent tracking data inside your custom control panel
    log_activity($_SESSION['user_id'], 'initiated_stripe_checkout_payment');
    
    // Smoothly redirect the customer over to Stripe's hosted secure checkout panel page
    header("Location: " . $session['url']);
    exit;
} else {
    die("Stripe Configuration Error: Could not initialize secure payment gateway session.");
}