<?php
// view_archive.php
require_once 'config.php';

// Route guard: Must be logged in via Google to view shared archives
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// 1. Check whose archive we are trying to view from the URL parameter (e.g., view_archive.php?host=1)
if (!isset($_GET['host'])) {
    die("No archive selected.");
}
$hostUserId = (int)$_GET['host'];

// 2. PLACEMENT OF YOUR LOGIC: Check if this logged-in guest has a valid invitation from the host
$stmt = $pdo->prepare("SELECT id FROM archive_invitations WHERE host_user_id = ? AND guest_email = ?");
$stmt->execute([$hostUserId, $_SESSION['user_email']]);
$hasAccess = $stmt->fetch();

if (!$hasAccess) {
    // If their email isn't invited to this archive, kick them out
    die("Access Denied: You do not have an invitation to view this archive.");
}

// 3. Fetch the host's details to show their name
$hostStmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$hostStmt->execute([$hostUserId]);
$hostName = $hostStmt->fetchColumn();

// 4. Fetch only the timeline posts that the host has bookmarked
$postsStmt = $pdo->prepare("
    SELECT p.* FROM timeline_posts p 
    JOIN bookmarks b ON p.id = b.post_id 
    WHERE b.user_id = ? 
    ORDER BY b.bookmarked_at DESC
");
$postsStmt->execute([$hostUserId]);
$posts = $postsStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shared Archive - <?php echo htmlspecialchars($hostName); ?></title>
    <link rel="stylesheet" href="./css/style.css?v=1.0">
</head>
<body>

   <nav class="navbar">
        <img src="./assets/images/spectaculogo.png" alt="Spectacu Logo" class="nav-logo">
        

        <!-- Hamburger Menu Toggle Button -->
        <button class="menu-toggle" aria-label="Toggle navigation">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
        </button>

        <!-- Navigation Links Container -->
        <div class="nav-links">
            <div>
            <a href="dashboard.php" style="margin-left: 20px; color: var(--color-dark);">Back Home</a>
        </div>
        </div>
    </nav>

   

    <main class="container" style="max-width: 650px; padding-top: 40px;">

<h2 style="color: #fff; margin-bottom: 30px; text-align: center; text-decoration: underline; text-decoration-color: #98e2cd;">Curated Archive by<br> <?php echo htmlspecialchars($hostName); ?></h2>
        <div class="timeline-feed">
            <?php if (empty($posts)): ?>
                <div class="card" style="text-align: center;">
                    <p>This archive doesn't have any bookmarked items yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <article class="card" style="padding: 0; overflow: hidden; margin-bottom: 30px;">
                        <div class="timeline-media">
                            <?php if ($post['media_type'] === 'youtube'): ?>
                                <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">
                                    <iframe style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: none;" 
                                            src="https://www.youtube.com/embed/<?php echo htmlspecialchars($post['media_url']); ?>" 
                                            allowfullscreen>
                                    </iframe>
                                </div>
                            <?php else: ?>
                                <img src="<?php echo htmlspecialchars($post['media_url']); ?>" alt="Timeline Media" style="width: 100%; height: auto; display: block;">
                            <?php endif; ?>
                        </div>
                        <div style="padding: 20px;">
                            <h3 style="margin-bottom: 10px;"><?php echo htmlspecialchars($post['title']); ?></h3>
                            <p style="color: #555;"><?php echo htmlspecialchars($post['description']); ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
    <script src="./js/script.js?v=2.7"></script>

</body>
</html>