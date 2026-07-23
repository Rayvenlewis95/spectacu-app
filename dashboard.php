<?php
// dashboard.php
require_once 'config.php';
require_once 'get_timeline.php';

// Route guard: verify user authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// If they have paid, route them directly to premium
if (isset($_SESSION['is_premium']) && $_SESSION['is_premium'] === 1) {
    header("Location: premium.php");
    exit;
}

log_activity($_SESSION['user_id'], 'viewed_free_dashboard');
$posts = get_timeline_posts();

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
    <title>Spectacu - Timeline</title>
    <!-- Incremented to v=2.9 to force browser cache reload for your new modal styles -->
    <link rel="stylesheet" href="./css/style.css?v=3">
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
            <a href="logout.php" class="nav-link-item signout-link">Sign Out</a>
        </div>
    </nav>

    <main class="container dashboard-layout">

        <!-- Full-width top alert if present -->
        <?php if (isset($_GET['accept']) && $_GET['accept'] === 'success'): ?>
            <div class="box flash-alert" style="background-color: #d4edda; color: #155724; border: 2px solid #c3e6cb; margin-bottom: 30px; text-align: center; padding: 12px; border-radius: 6px; width: 100%;">
                 <strong>Access Granted!</strong> The shared timeline collection has been successfully added to your active list.
            </div>
        <?php endif; ?>

        <!-- COLUMN 1: Sidebar Controls & Invites -->
        <div class="dashboard-sidebar">

            <!-- SECTION A: Pending Invitations Approval Panel -->
            <?php if (!empty($pendingInvitations)): ?>
                <div class="box" style="background-color: var(--color-puzzle-yellow); border-color: var(--color-dark); margin-bottom: 25px;">
                    <h3 style="margin-top: 0; margin-bottom: 5px;">New Shared Archive Invitation Received!</h3>
                    <p style="font-size: 0.9rem; color: #555; margin-bottom: 15px;">The following creators have invited you to view their curated media timelines portfolio:</p>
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
                <span class="welcome-message" style="color: #000; margin-bottom: 32px;">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <h3 style="margin-top: 0; margin-block: 10px;">📖 Connected Shared Archives</h3>
                    <p style="font-size: 0.9rem; color: #666; margin-bottom: 15px;">Click a user to review their curated timeline items:</p>
                    <ul style="padding-left: 20px; list-style-type: square; margin-bottom: 0;">
                        <?php foreach ($activeArchives as $archive): ?>
                            <li style="margin-bottom: 8px;">
                                <a href="view_archive.php?host=<?php echo $archive['host_user_id']; ?>" style="color: var(--color-dark); font-weight: bold; text-decoration: underline;">
                                    Open <?php echo htmlspecialchars($archive['name']); ?>'s Collection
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
            
            <!-- Premium CTA Promo Banner -->
            <div class="box" style="background-color: var(--color-lens-blue); margin-bottom: 40px; text-align: center;">
                <h2>Unlock Personal Archives</h2>
                <p style="margin: 10px 0 20px 0;">Upgrade to Premium Pro for $2.99 to bookmark your favorite moments and invite friends to view your custom collections.</p>
                <a href="create_checkout_session.php" class="btn-stripe">Upgrade to Pro</a>
            </div>

        </div>

        <!-- COLUMN 2: Vertical Timeline Feed -->
        <div class="timeline-feed">
            <?php if (empty($posts)): ?>
                <div class="box" style="text-align: center;">
                    <p>The timeline is currently empty. Check back soon!</p>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <article class="box" style="padding: 0; overflow: hidden; margin-bottom: 30px;">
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

                        <div style="padding: 20px; position: relative;">
                            <h3 style="margin-bottom: 10px;"><?php echo htmlspecialchars($post['title']); ?></h3>
                            <p style="color: #555; margin-bottom: 20px;"><?php echo htmlspecialchars($post['description']); ?></p>
                            <button class="btn-google btn-bookmark" style="font-size: 0.85rem; padding: 6px 12px; background-color: #eee; cursor: pointer;">
                                Bookmark to Archive
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </main>

    <!-- Custom Premium Upsell Modal Popup Structure -->
    <div id="premiumModal" class="modal-overlay">
        <div class="modal-content">
            <button class="modal-close" id="closeModal" aria-label="Close modal">&times;</button>
            <h2 style="margin-top: 0;">🔒 Unlock Personal Archives</h2>
            <p style="color: #444; line-height: 1.5; margin-top: 10px;">Upgrade to Premium Pro for just $2.99 to bookmark your favorite moments and invite friends to view your custom collections.</p>
            <div class="modal-actions">
                <a href="create_checkout_session.php" class="btn-stripe" style="display: inline-block; text-decoration: none;">Upgrade to Pro</a>
                <button class="btn-secondary" id="cancelModal">Maybe Later</button>
            </div>
        </div>
    </div>

    <!-- Incremented tag cache-buster to ensure your custom JS tweaks parse live -->
    <script src="./js/script.js?v=3"></script>
</body>
</html>