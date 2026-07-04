<?php
// unbookmark.php
require_once 'config.php';

header('Content-Type: application/json');

// Route guard check
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit;
}

$userId = $_SESSION['user_id'];
$postId = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);

if (!$postId) {
    echo json_encode(['success' => false, 'message' => 'Invalid Post ID.']);
    exit;
}

try {
    // Delete target bookmark for this user
    $stmt = $pdo->prepare("DELETE FROM bookmarks WHERE user_id = ? AND post_id = ?");
    $stmt->execute([$userId, $postId]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error occurred.']);
}
exit;