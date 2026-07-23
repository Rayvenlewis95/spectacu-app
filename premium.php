<?php
// premium.php
require_once 'config.php';
require_once 'get_timeline.php';

// Route guard: must be authenticated and marked premium
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_premium']) || $_SESSION['is_premium'] !== 1) {
    header("Location: dashboard.php");
    exit;
}

log_activity($_SESSION['user_id'], 'viewed_premium_dashboard');
$posts = get_timeline_posts();

// Fetch this specific user's bookmarked post IDs so we can style the buttons as "Saved"
$bookmarkStmt = $pdo->prepare("SELECT post_id FROM bookmarks WHERE user_id = ?");
$bookmarkStmt->execute([$_SESSION['user_id']]);
$savedBookmarks = $bookmarkStmt->fetchAll(PDO::FETCH_COLUMN, 0);

// Look up PENDING archive invitations for the logged-in email
$pendingCheck = $pdo->prepare("SELECT ai.id, ai.host_user_id, u.name FROM archive_invitations ai JOIN users u ON ai.host_user_id = u.id WHERE ai.guest_email = ? AND ai.status = 'pending'");
$pendingCheck->execute([$_SESSION['user_email']]);
$pendingInvitations = $pendingCheck->fetchAll(PDO::FETCH_ASSOC);

// Look up ACCEPTED archive invitations for the logged-in email
$acceptedCheck = $pdo->prepare("SELECT ai.host_user_id, u.name FROM archive_invitations ai JOIN users u ON ai.host_user_id = u.id WHERE ai.guest_email = ? AND ai.status = 'accepted'");
$acceptedCheck->execute([$_SESSION['user_email']]);
$activeArchives = $acceptedCheck->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spectacu - Premium Pro Timeline</title>
    <link rel="stylesheet" href="./css/style.css?v=1.3">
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
            <span class="nav-status-tag">★ Pro Member</span>
            <a href="my_archive.php" class="nav-link-item archive-link">📁 My Archive & Friends</a>
            <a href="logout.php" class="nav-link-item signout-link">Sign Out</a>
        </div>
    </nav>

    <!-- Updated layout styles to mirror standard dashboard grid structure -->
    <main class="container dashboard-layout">
        <span class="welcome-message" style="color: #fff";>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>

        <!-- FULL-WIDTH NOTIFICATION BANNERS TOP CONTAINER -->
        <div style="grid-column: 1 / -1; width: 100%;">
            <!-- Stripe Success Flash Message Banner -->
            <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
                <div class="box" style="background-color: var(--color-puzzle-yellow); border-color: var(--color-dark); margin-bottom: 20px; text-align: center;">
                    <h2>Upgrade Successful!</h2>
                    <p>Welcome to Premium Pro. Your personal archive and sharing features are fully unlocked.</p>
                </div>
            <?php endif; ?>

            <!-- Action Feedback Flash Alert Banner for Accepting Invitations -->
            <?php if (isset($_GET['accept']) && $_GET['accept'] === 'success'): ?>
                <div class="box" style="background-color: #d4edda; color: #155724; border: 2px solid #c3e6cb; margin-bottom: 20px; text-align: center; padding: 12px; border-radius: 6px;">
                     <strong>Access Granted!</strong> The shared timeline collection has been successfully added to your active list.
                </div>
            <?php endif; ?>

            <!-- send_invitation.php URL Query Feedback Processing Alerts -->
            <?php if (isset($_GET['invite']) && $_GET['invite'] === 'success'): ?>
                <div class="box" style="background-color: #d4edda; color: #155724; border: 2px solid #c3e6cb; margin-bottom: 20px; text-align: center; padding: 15px; border-radius: 6px;">
                     <strong>Invitation sent successfully!</strong> Your custom archive is now shared with that user.
                </div>
            <?php elseif (isset($_GET['invite']) && $_GET['invite'] === 'invalid'): ?>
                <div class="box" style="background-color: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; margin-bottom: 20px; text-align: center; padding: 15px; border-radius: 6px;">
                    ⚠️ <strong>Invalid Input:</strong> Please enter a valid Gmail address format.
                </div>
            <?php endif; ?>
        </div>

        <!-- COLUMN 1: Premium Tools Sidebar Controls & Connections -->
        <div class="dashboard-sidebar">
            
            <!-- Shared Collaboration Management Tool Component Area Panel -->
            <div class="box" style="margin-bottom: 25px; border-color: var(--color-dark); background-color: #fff;">
                <h3>Share Your Archive Layout</h3>
                <p style="font-size: 0.9rem; color: #666; margin-bottom: 15px;">Invite other users by email to view your personal saved bookmark collections layout.</p>
                <form action="send_invitation.php" method="POST" style="display: flex; flex-direction: column; gap: 10px;">
                    <input type="email" name="guest_email" placeholder="Enter friend's Gmail address" required 
                           style="width: 100%; padding: 10px; border: 2px solid var(--color-dark); border-radius: 6px;">
                    <button type="submit" class="btn-google" style="margin: 0; box-shadow: 2px 2px 0px var(--color-dark); cursor: pointer; justify-content: center;">Send Invite</button>
                </form>
            </div>

            <!-- SECTION A: Pending Invitations Approval Panel -->
            <?php if (!empty($pendingInvitations)): ?>
                <div class="box" style="background-color: var(--color-puzzle-yellow); border-color: var(--color-dark); margin-bottom: 25px;">
                    <h3 style="margin-top: 0; margin-bottom: 5px;">New Shared Archive Invitation Received!</h3>
                    <p style="font-size: 0.9rem; color: #555; margin-bottom: 15px;">The following creators have invited you to view their curated media timelines:</p>
                    <ul style="padding: 0; list-style-type: none;">
                        <?php foreach ($pendingInvitations as $invite): ?>
                            <li style="display: flex; justify-content: space-between; align-items: center; padding: 10px; background: rgba(255,255,255,0.6); border: 2px solid var(--color-dark); border-radius: 6px; margin-bottom: 10px; box-shadow: 2px 2px 0px var(--color-dark);">
                                <span style="font-weight: bold; color: var(--color-dark);">From: <?php echo htmlspecialchars($invite['name']); ?></span>
                                <form action="accept_invitation.php" method="POST" style="margin: 0;">
                                    <input type="hidden" name="invitation_id" value="<?php echo $invite['id']; ?>">
                                    <button type="submit" class="btn-google" style="margin: 0; padding: 5px 15px; font-size: 0.8rem; background-color: #fff; cursor: pointer; border-radius: 4px; box-shadow: 1px 1px 0px var(--color-dark);">
                                        Accept Invite
                                    </button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- SECTION B: Active Approved Shared Archives Connections Hub -->
            <?php if (!empty($activeArchives)): ?>
                <div class="box" style="background-color: #ffffff; border-color: var(--color-dark); margin-bottom: 30px; box-shadow: 4px 4px 0px var(--color-dark);">
                    <h3 style="margin-top: 0; margin-bottom: 10px;">Connected Shared Archives</h3>
                    <p style="font-size: 0.9rem; color: #666; margin-bottom: 15px;">Click a user to review their curated timeline items:</p>
                    <ul style="padding-left: 20px; list-style-type: square; margin-bottom: 0;">
                        <?php foreach ($activeArchives as $archive): ?>
                            <li style="margin-bottom: 8px;">
                                <a href="view_archive.php?host=<?php echo $archive['host_user_id']; ?>" style="color: var(--color-dark); font-weight: bold; text-decoration: underline;">
                                    Open <?php echo htmlspecialchars($archive['name']); ?>'s Collection Stream
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- SECTION C: Figure-8 Game Launcher -->
            <div class="box" style="background-color: var(--color-lens-blue); border-color: var(--color-dark); margin-bottom: 30px; box-shadow: 4px 4px 0px var(--color-dark); text-align: center;">
                <h3 style="margin-top: 0; margin-bottom: 10px;">Figure 8 Endless Challenge</h3>
                <p style="font-size: 0.9rem; color: #333; margin-bottom: 15px;">Match pairs that equal 8 and climb the Google user leaderboard.</p>
                <a href="./figure-8/index.php" style="display: block; text-decoration: none;">
                    <img src="./figure-8/images/figure8thumb.jpg" alt="Play Figure 8" style="width: 100%; max-width: 200px; height: auto; margin: 0 auto 15px auto; border-radius: 6px; border: 2px solid var(--color-dark);">
                    <br>
                    <span class="btn-google" style="display: inline-block; width: 100%; justify-content: center;">Play Figure 8 Game</span>
                </a>
            </div>

        </div>

        <!-- COLUMN 2: Timeline Stream Feed -->
        <div class="timeline-feed">
            <?php if (empty($posts)): ?>
                <div class="box" style="text-align: center;">
                    <p>The timeline is empty.</p>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <?php $isBookmarked = in_array($post['id'], $savedBookmarks); ?>
                    <article class="box" style="padding: 0; overflow: hidden; margin-bottom: 30px;" id="post-<?php echo $post['id']; ?>">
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
                            <p style="color: #555; margin-bottom: 20px;"><?php echo htmlspecialchars($post['description']); ?></p>
                            <button class="btn-bookmark btn-google" 
                                    data-id="<?php echo $post['id']; ?>" 
                                    style="font-size: 0.85rem; padding: 6px 12px; cursor: pointer; background-color: <?php echo $isBookmarked ? 'var(--color-lens-blue)' : '#fff'; ?>;">
                                <?php echo $isBookmarked ? '★ Bookmarked' : '☆ Save to Archive'; ?>
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </main>

    <script src="./js/script.js?v=1.2"></script>
</body>
</html>