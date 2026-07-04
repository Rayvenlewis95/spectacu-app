<?php
// get_timeline.php
require_once 'config.php';

function get_timeline_posts() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT * FROM timeline_posts ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}