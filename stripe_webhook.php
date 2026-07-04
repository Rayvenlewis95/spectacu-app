<?php
// stripe_webhook.php
require_once 'config.php';

if (isset($_GET['session_id']) && $_GET['status'] === 'success') {
    $sessionId = $_GET['session_id'];
    $stripeSecretKey = ''; // Use your same secret key here

    // Verify session data validation integrity directly with Stripe API
    $ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . $sessionId);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $stripeSecretKey . ':');
    $response = curl_exec($ch);
    curl_close($ch);

    $sessionData = json_decode($response, true);

    // If payment is fully confirmed paid
    if ($sessionData && $sessionData['payment_status'] === 'paid') {
        $userId = $sessionData['metadata']['user_id'];

        // 1. Permanently update user tier structure record status inside database
        $stmt = $pdo->prepare("UPDATE users SET is_premium = 1 WHERE id = ?");
        $stmt->execute([$userId]);

        // 2. Instantly update live user session variables
        if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $userId) {
            $_SESSION['is_premium'] = 1;
        }

        // 3. Log structural database events parameter analytics tracker
        log_activity($userId, 'completed_premium_payment_success_2.99');

        // Route them seamlessly directly into their premium ecosystem
        header("Location: premium.php");
        exit;
    }
}

// Fallback handling layer if security fails
header("Location: dashboard.php?error=verification_failed");
exit;