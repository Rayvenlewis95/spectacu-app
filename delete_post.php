<?php
// delete_post.php
require_once 'config.php';

// Route guard: Only authenticated administrators can delete content
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("HTTP/1.1 404 Not Found");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_id'])) {
    $postId = (int)$_POST['post_id'];

    try {
        // Delete the post row. Foreign keys with ON DELETE CASCADE will handle removing associated bookmarks automatically.
        $stmt = $pdo->prepare("DELETE FROM timeline_posts WHERE id = ?");
        $stmt->execute([$postId]);

        // Log this administrative action
        log_activity($_SESSION['user_id'], 'admin_deleted_timeline_post');

        // Redirect back to analytics with a clean success message flag
        header("Location: analytics.php?delete=success");
        exit;
    } catch (PDOException $e) {
        die("Database error executing deletion: " . htmlspecialchars($e->getMessage()));
    }
} else {
    header("Location: analytics.php");
    exit;
}