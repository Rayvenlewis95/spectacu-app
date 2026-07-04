<?php
// my_archive.php
require_once 'config.php';

// Route guard: Must be authenticated and a Premium member to hold an archive
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_premium']) || $_SESSION['is_premium'] !== 1) {
    header("Location: dashboard.php");
    exit;
}

$userId = $_SESSION['user_id'];

// 1. Fetch only the timeline posts that THIS user has bookmarked
$postsStmt = $pdo->prepare("
    SELECT p.* FROM timeline_posts p 
    JOIN bookmarks b ON p.id = b.post_id 
    WHERE b.user_id = ? 
    ORDER BY b.bookmarked_at DESC
");
$postsStmt->execute([$userId]);
$savedPosts = $postsStmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Fetch the list of friend emails invited by this user
$friendsStmt = $pdo->prepare("SELECT guest_email, status, invited_at FROM archive_invitations WHERE host_user_id = ? ORDER BY invited_at DESC");
$friendsStmt->execute([$userId]);
$invitedFriends = $friendsStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spectacu - My Personal Archive</title>
    <link rel="stylesheet" href="./css/style.css?v=1.3">
</head>
<body style="background-color: #4e5754;">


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
            <a href="premium.php" style="color: var(--color-dark); font-weight: bold; margin-right: 20px;">← Back to Main Feed</a>
            <a href="logout.php" style="color: var(--color-dark);">Sign Out</a>
        </div>
    </nav>

    <!-- Swapped out old inline styles to use our centralized CSS responsive grid system -->
    <main class="container dashboard-layout" style="padding-top: 40px;">

        <!-- LEFT SIDEBAR: Friend List / Collaboration Status Panel -->
        <div class="dashboard-sidebar">

            <div class="card" style="background: white; border: 2px solid var(--color-dark); box-shadow: 4px 4px 0px var(--color-dark); border-radius: 12px;">
                <span class="welcome-message" style="color: #000; margin-bottom: 32px;">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <h3 style="margin-top: 0; margin-top: 30px;">Shared Viewers List</h3>
                <p style="font-size: 0.85rem; color: #666; margin-bottom: 20px;">Gmail accounts granted viewing access to your archive stream loop.</p>
                
                <?php if (empty($invitedFriends)): ?>
                    <p style="font-size: 0.9rem; color: #888; font-style: italic;">You haven't shared your archive with anyone yet.</p>
                <?php else: ?>
                    <ul style="padding: 0; list-style: none; margin: 0;">
                        <?php foreach ($invitedFriends as $friend): ?>
                            <li style="padding: 10px 0; border-bottom: 1px solid #eee; display: flex; flex-direction: column; gap: 4px;">
                                <strong style="font-size: 0.9rem; word-break: break-all; color: var(--color-dark);">
                                    <?php echo htmlspecialchars($friend['guest_email']); ?>
                                </strong>
                                <span style="font-size: 0.75rem; font-weight: bold; text-transform: uppercase; 
                                             color: <?php echo $friend['status'] === 'accepted' ? '#28a745' : '#ffc107'; ?>;">
                                    ● <?php echo htmlspecialchars($friend['status']); ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT SIDE: Curated Timeline Media Post Stream -->
        <div class="timeline-feed">
            <h2 style="color: #fff; margin-top: 0; margin-bottom: 10px;">My Personal Curated Archive</h2>
            <p style="color: #98e2cd; margin-bottom: 30px;">Only posts you bookmark will populate here for your invited guests to see.</p>

            <div id="archive-container">
                <?php if (empty($savedPosts)): ?>
                    <div class="card" style="text-align: center; background: white;">
                        <p>Your archive is currently empty.</p>
                        <a href="premium.php" style="font-weight: bold; color: #000;">Go bookmark some posts!</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($savedPosts as $post): ?>
                        <article class="card" style="padding: 0; overflow: hidden; margin-bottom: 30px; background: white; transition: opacity 0.3s ease, transform 0.3s ease;" id="archive-post-<?php echo $post['id']; ?>">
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
                                <p style="color: #555; margin-bottom: 15px;"><?php echo htmlspecialchars($post['description']); ?></p>
                                
                                <!-- Added Unbookmark Button -->
                                <button class="unbookmark-btn" data-post-id="<?php echo $post['id']; ?>" style="background: none; border: 1px solid #ff4d4d; color: #ff4d4d; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 0.85rem;">
                                    Remove from Archive
                                </button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </main>

    <!-- AJAX handler script to unbookmark seamlessly -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const container = document.getElementById('archive-container');

        container.addEventListener('click', function(e) {
            if (e.target && e.target.classList.contains('unbookmark-btn')) {
                const button = e.target;
                const postId = button.getAttribute('data-post-id');
                const postArticle = document.getElementById(`archive-post-${postId}`);

                // Disable button so they don't double click
                button.disabled = true;
                button.innerText = 'Removing...';

                // Hit your PHP handler file
                fetch('unbookmark.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `post_id=${postId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Smoothly fade out and remove card visually
                        postArticle.style.opacity = '0';
                        postArticle.style.transform = 'scale(0.95)';
                        
                        setTimeout(() => {
                            postArticle.remove();
                            
                            // If it was the last card, show the empty message
                            if (container.querySelectorAll('article.card').length === 0) {
                                container.innerHTML = `
                                    <div class="card" style="text-align: center; background: white; padding: 20px;">
                                        <p>Your archive is currently empty.</p>
                                        <a href="premium.php" style="font-weight: bold; color: var(--color-puzzle-pink);">Go bookmark some posts!</a>
                                    </div>`;
                            }
                        }, 300);
                    } else {
                        button.disabled = false;
                        button.innerText = 'Remove from Archive';
                        alert(data.message || 'Error processing request.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    button.disabled = false;
                    button.innerText = 'Remove from Archive';
                });
            }
        });
    });
    </script>
    <script src="./js/script.js?v=2.9"></script>

</body>
</html>