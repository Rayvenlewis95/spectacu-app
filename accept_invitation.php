<?php
// accept_invitation.php
require_once 'config.php';

// Route guard: Must be authenticated via Google to accept anything
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['invitation_id'])) {
    $invitationId = (int)$_POST['invitation_id'];
    $userEmail = $_SESSION['user_email'];

    try {
        // Verify this invitation actually belongs to the logged-in user before updating it
        $checkStmt = $pdo->prepare("SELECT id, host_user_id FROM archive_invitations WHERE id = ? AND guest_email = ?");
        $checkStmt->execute([$invitationId, $userEmail]);
        $invitation = $checkStmt->fetch();

        if ($invitation) {
            // Update the state flag row to accepted status
            $updateStmt = $pdo->prepare("UPDATE archive_invitations SET status = 'accepted' WHERE id = ?");
            $updateStmt->execute([$invitationId]);

            // Log the acceptance tracking item behavior record entry
            log_activity($_SESSION['user_id'], 'guest_accepted_archive_invitation');

            // Redirect back to dashboard with success status
            header("Location: dashboard.php?accept=success");
            exit;
        } else {
            die("Error: Invitation not found or unauthorized transaction.");
        }
    } catch (PDOException $e) {
        die("Database update confirmation error failure: " . htmlspecialchars($e->getMessage()));
    }
} else {
    header("Location: dashboard.php");
    exit;
}