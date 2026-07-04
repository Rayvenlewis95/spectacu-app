<?php
// toggle_bookmark.php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_POST['post_id'])) {
    echo json_encode(['status' => 'unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$postId = (int)$_POST['post_id'];

// Check if the record already exists
$stmt = $pdo->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND post_id = ?");
$stmt->execute([$userId, $postId]);
$bookmark = $stmt->fetch();

if ($bookmark) {
    // Already bookmarked, so remove it
    $delete = $pdo->prepare("DELETE FROM bookmarks WHERE user_id = ? AND post_id = ?");
    $delete->execute([$userId, $postId]);
    echo json_encode(['status' => 'unmarked']);
} else {
    // Not bookmarked yet, so save it
    $insert = $pdo->prepare("INSERT INTO bookmarks (user_id, post_id) VALUES (?, ?)");
    $insert->execute([$userId, $postId]);
    echo json_encode(['status' => 'bookmarked']);
}
exit;