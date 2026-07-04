<?php
// oauth_callback.php
require_once 'config.php';

// 1. Check if Google returned an authorization code
if (!isset($_GET['code'])) {
    // If someone accesses this file directly without logging in, boot them back home
    header("Location: index.php");
    exit;
}

// 2. Define your Google App credentials
$clientId = '';
$clientSecret = '';
$redirectUri = 'https://www.spectacu.com/oauth_callback.php';

// 3. Exchange the temporary code from Google for an access token
$tokenUrl = 'https://oauth2.googleapis.com/token';
$postData = [
    'code'          => $_GET['code'],
    'client_id'     => $clientId,
    'client_secret' => $clientSecret,
    'redirect_uri'  => $redirectUri,
    'grant_type'    => 'authorization_code'
];

$ch = curl_init($tokenUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
$response = curl_exec($ch);
curl_close($ch);

$tokenData = json_decode($response, true);

if (!isset($tokenData['access_token'])) {
    die("Authentication failed: Could not retrieve access token from Google.");
}

// 4. Use the access token to request the user's Google account info
$userInfoUrl = 'https://www.googleapis.com/oauth2/v3/userinfo?access_token=' . $tokenData['access_token'];
$userInfoJson = file_get_contents($userInfoUrl);
$googleUser = json_decode($userInfoJson, true);

if (!$googleUser || !isset($googleUser['sub'])) {
    die("Authentication failed: Failed to fetch user data profiles.");
}

$googleId = $googleUser['sub'];
$name     = $googleUser['name'];
$email    = $googleUser['email'];

// 5. Look up the user in your 'jwarrlp8_spectacu' database
$stmt = $pdo->prepare("SELECT * FROM users WHERE google_id = ?");
$stmt->execute([$googleId]);
$user = $stmt->fetch();

if (!$user) {
    // Brand new user! Insert them into your database as a standard Free account (not admin)
    $insert = $pdo->prepare("INSERT INTO users (google_id, name, email, is_premium, is_admin) VALUES (?, ?, ?, 0, 0)");
    $insert->execute([$googleId, $name, $email]);
    
    $userId = $pdo->lastInsertId();
    $isPremium = 0;
    $isAdmin = 0; 
} else {
    // Existing user found - pull BOTH premium and admin flags from their database row
    $userId = $user['id'];
    $isPremium = (int)$user['is_premium'];
    $isAdmin = (int)$user['is_admin']; // <-- REVEALS ADMIN FLAG FROM SQL
}

// 6. Save data into the session so the dashboard pages recognize them
$_SESSION['user_id']    = $userId;
$_SESSION['user_name']  = $name;
$_SESSION['user_email'] = $email;
$_SESSION['is_premium'] = $isPremium;
$_SESSION['is_admin']   = ($isAdmin === 1); // <-- SAVES THE TRUE ADMIN STATE TO YOUR BROWSING SESSION

// Log the sign in action into your hidden analytics tracker automatically!
log_activity($userId, 'user_logged_in_via_google');

// 7. Route them to their dashboard tier experience
if ($isPremium === 1) {
    header("Location: premium.php");
} else {
    header("Location: dashboard.php");
}
exit;