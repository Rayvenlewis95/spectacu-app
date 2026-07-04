<?php
// send_invitation.php
require_once 'config.php';

// Route guard: Only authenticated premium users can send invitations
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_premium']) || $_SESSION['is_premium'] !== 1) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guest_email'])) {
    $hostUserId = $_SESSION['user_id'];
    $guestEmail = filter_var(trim($_POST['guest_email']), FILTER_VALIDATE_EMAIL);

    if ($guestEmail) {
        try {
            // Check if this guest email has already been invited by this specific host
            $checkStmt = $pdo->prepare("SELECT id FROM archive_invitations WHERE host_user_id = ? AND guest_email = ?");
            $checkStmt->execute([$hostUserId, $guestEmail]);
            
            if (!$checkStmt->fetch()) {
                // Insert the new invitation record
                $insertStmt = $pdo->prepare("INSERT INTO archive_invitations (host_user_id, guest_email, status) VALUES (?, ?, 'pending')");
                $insertStmt->execute([$hostUserId, $guestEmail]);

                // Log the invitation event in your user_logs table
                log_activity($hostUserId, 'premium_sent_archive_invitation');
            }
            
            // Redirect back to premium dashboard with a clean success flag
            header("Location: premium.php?invite=success");
            exit;
            
        } catch (PDOException $e) {
            // Handle database errors gracefully during testing
            die("Database error processing invitation: " . htmlspecialchars($e->getMessage()));
        }
    } else {
        // Redirect back with an invalid email flag if validation fails
        header("Location: premium.php?invite=invalid");
        exit;
    }
} else {
    // If someone accesses this file directly via URL, boot them back to premium
    header("Location: premium.php");
    exit;
}