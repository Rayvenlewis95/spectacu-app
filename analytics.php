<?php
// analytics.php
require_once 'config.php';

// Basic admin session authentication check.
// In production, configure an 'is_admin' flag inside your user database table.
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    // Hidden page protection: respond with a 404 Not Found so bad actors don't know it exists
    header("HTTP/1.1 404 Not Found");
    echo "<h1>404 Not Found</h1>";
    exit;
}

$uploadMessage = "";

// Handle Form Submission for New Timeline Posts
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] === 'upload_post') {
    $title = trim($_POST['title']);
    $media_type = $_POST['media_type'];
    $media_url = trim($_POST['media_url']);
    $description = trim($_POST['description']);

    if (!empty($title) && !empty($media_url)) {
        try {
            $insertStmt = $pdo->prepare("INSERT INTO timeline_posts (title, media_type, media_url, description) VALUES (?, ?, ?, ?)");
            $insertStmt->execute([$title, $media_type, $media_url, $description]);
            
            // Log this administrative action into your data diary logs
            log_activity($_SESSION['user_id'], 'admin_uploaded_new_timeline_post');
            
            $uploadMessage = "
            <div class='card' style='background-color: #d4edda; color: #155724; border-color: #c3e6cb; margin-bottom: 30px; padding: 15px; border-radius: 6px; border: 2px solid;'>
                🎉 Post uploaded successfully to your live public feeds stream!
            </div>";
        } catch (PDOException $e) {
            $uploadMessage = "
            <div class='card' style='background-color: #f8d7da; color: #721c24; border-color: #f5c6cb; margin-bottom: 30px; padding: 15px; border-radius: 6px; border: 2px solid;'>
                ❌ Error processing timeline upload to database execution: " . htmlspecialchars($e->getMessage()) . "
            </div>";
        }
    } else {
        $uploadMessage = "
            <div class='card' style='background-color: #fff3cd; color: #856404; border-color: #ffeeba; margin-bottom: 30px; padding: 15px; border-radius: 6px; border: 2px solid;'>
                ⚠️ Title and Media Location URL inputs are explicitly required fields.
            </div>";
    }
}

// Fetch aggregate key metrics
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$premiumUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE is_premium = 1")->fetchColumn();

// Fetch the 50 most recent structural activity actions
$logStmt = $pdo->query("SELECT l.*, u.email FROM user_logs l JOIN users u ON l.user_id = u.id ORDER BY l.timestamp DESC LIMIT 50");
$logs = $logStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spectacu Control Center - Analytics</title>
    <link rel="stylesheet" href="./css/style.css?v=1.0">
</head>
<body style="background-color: #f0f4f8;">

    <div class="container">
        <h1 style="margin: 30px 0 10px 0;">Spectacu Operational Analytics</h1>
        <p style="margin-bottom: 30px; color: #666;">System Monitoring & Internal User Metrics</p>

        <!-- Display Success or Error Feedback Notifications -->
        <?php echo $uploadMessage; ?>

        <!-- Deletion Feedback Flash Alert Banner -->
        <?php if (isset($_GET['delete']) && $_GET['delete'] === 'success'): ?>
            <div class="card" style="background-color: #d4edda; color: #155724; border: 2px solid #c3e6cb; margin-bottom: 30px; padding: 15px; border-radius: 6px;">
                🗑️ <strong>Post Deleted Successfully:</strong> The item has been removed from all live user feeds and personal archives.
            </div>
        <?php endif; ?>

        <div class="dashboard-grid" style="margin-bottom: 40px;">
            <div class="card" style="background: white;">
                <h4>Total Registered Users</h4>
                <p style="font-size: 2rem; font-weight: bold; color: var(--color-dark);"><?php echo $totalUsers; ?></p>
            </div>
            <div class="card" style="background: white;">
                <h4>Premium Subscribers ($8.99)</h4>
                <p style="font-size: 2rem; font-weight: bold; color: var(--color-puzzle-pink);"><?php echo $premiumUsers; ?></p>
            </div>
        </div>

        <!-- Post Publisher Panel Component Interface Dashboard -->
        <div class="card" style="background: white; margin-bottom: 40px; padding: 30px; border: 2px solid var(--color-dark); box-shadow: 4px 4px 0px var(--color-dark); border-radius: 12px;">
            <h3 style="margin-top: 0; margin-bottom: 5px;">🚀 Publish New Timeline Post</h3>
            <p style="color: #666; font-size: 0.9rem; margin-bottom: 20px;">Instantly cast images or cinema elements out onto customer dashboards.</p>
            
            <form action="analytics.php" method="POST" style="display: flex; flex-direction: column; gap: 15px;">
                <input type="hidden" name="action_type" value="upload_post">
                
                <div style="display: flex; gap: 20px;">
                    <div style="flex: 2;">
                        <label style="display: block; font-weight: bold; margin-bottom: 5px; font-size: 0.9rem; color: var(--color-dark);">Post Title</label>
                        <input type="text" name="title" placeholder="e.g., Cinematic Drone Sequence" required
                                style="width: 100%; padding: 10px; border: 2px solid var(--color-dark); border-radius: 6px; box-sizing: border-box;">
                    </div>
                    
                    <div style="flex: 1;">
                        <label style="display: block; font-weight: bold; margin-bottom: 5px; font-size: 0.9rem; color: var(--color-dark);">Media Source Type</label>
                        <select name="media_type" required style="width: 100%; padding: 10px; border: 2px solid var(--color-dark); border-radius: 6px; height: 44px; background: white; font-family: inherit;">
                            <option value="image">Standard Image File</option>
                            <option value="youtube">YouTube Video Embed</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px; font-size: 0.9rem; color: var(--color-dark);">Media Resource Reference Location (URL / Video ID)</label>
                    <input type="text" name="media_url" placeholder="Image web link address path OR unique YouTube 11-character Video ID code" required
                            style="width: 100%; padding: 10px; border: 2px solid var(--color-dark); border-radius: 6px; box-sizing: border-box;">
                    <small style="color: #666; display: block; margin-top: 6px;">
                        💡 <strong>For YouTube:</strong> Paste only the trailing identification ID values (e.g., <code>dQw4w9WgXcQ</code> instead of the full link layout string URL).
                    </small>
                </div>

                <div>
                    <label style="display: block; font-weight: bold; margin-bottom: 5px; font-size: 0.9rem; color: var(--color-dark);">Description Caption Text</label>
                    <textarea name="description" rows="3" placeholder="Write context narratives or project design details here..."
                              style="width: 100%; padding: 10px; border: 2px solid var(--color-dark); border-radius: 6px; box-sizing: border-box; resize: vertical; font-family: inherit;"></textarea>
                </div>

                <div style="text-align: right; margin-top: 5px;">
                    <button type="submit" class="btn-google" style="margin: 0; padding: 12px 30px; box-shadow: 3px 3px 0px var(--color-dark); font-weight: bold; cursor: pointer;">
                        Broadcast to Timeline
                    </button>
                </div>
            </form>
        </div>

        <!-- Managed Stream Content Panel Section Component -->
        <div class="card" style="background: white; margin-bottom: 40px; padding: 30px; border: 2px solid var(--color-dark); box-shadow: 4px 4px 0px var(--color-dark); border-radius: 12px;">
            <h3 style="margin-top: 0; margin-bottom: 15px;">🗑️ Manage Live Timeline Posts</h3>
            
            <?php
            // Fetch all posts currently on the platform directly inside the management container
            $managePostsStmt = $pdo->query("SELECT id, title, media_type, created_at FROM timeline_posts ORDER BY created_at DESC");
            $allPosts = $managePostsStmt->fetchAll(PDO::FETCH_ASSOC);
            ?>

            <?php if (empty($allPosts)): ?>
                <p style="color: #666; font-style: italic; margin: 0;">No active posts found on the live stream.</p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="analytics-table" style="width: 100%; margin: 0;">
                        <thead>
                            <tr>
                                <th style="text-align: left;">Title</th>
                                <th style="text-align: left;">Type</th>
                                <th style="text-align: left;">Published Date</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allPosts as $p): ?>
                            <tr>
                                <td style="font-weight: bold; color: var(--color-dark);"><?php echo htmlspecialchars($p['title']); ?></td>
                                <td><code><?php echo htmlspecialchars($p['media_type']); ?></code></td>
                                <td><?php echo $p['created_at']; ?></td>
                                <td style="text-align: right;">
                                    <!-- Custom Modal Trigger Button -->
                                    <button type="button" class="btn-google" 
                                            onclick="openCustomDeleteModal(<?php echo $p['id']; ?>, '<?php echo addslashes(htmlspecialchars($p['title'])); ?>')"
                                            style="margin: 0; padding: 4px 12px; font-size: 0.8rem; background-color: var(--color-puzzle-pink); color: white; cursor: pointer; border-radius: 4px; box-shadow: 1px 1px 0px var(--color-dark);">
                                        Delete Permanent
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <h3>Recent Activity Logs</h3>
        <table class="analytics-table">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>User Email</th>
                    <th>Action Executed</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?php echo $log['timestamp']; ?></td>
                    <td><?php echo htmlspecialchars($log['email']); ?></td>
                    <td><code><?php echo htmlspecialchars($log['action']); ?></code></td>
                    <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- CUSTOM OVERLAY POPUP DIALOG COMPONENT -->
    <div id="customDeleteModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 9999; justify-content: center; align-items: center;">
        <div class="card" style="background: white; max-width: 450px; width: 90%; padding: 30px; border: 3px solid var(--color-dark); box-shadow: 8px 8px 0px var(--color-dark); border-radius: 12px; text-align: center;">
            <div style="font-size: 3rem; margin-bottom: 10px;">⚠️</div>
            <h3 style="margin-top: 0; margin-bottom: 10px; color: var(--color-dark);">Permanent Deletion</h3>
            <p style="color: #555; font-size: 0.95rem; margin-bottom: 20px; line-height: 1.5;">
                Are you completely sure you want to permanently delete <strong id="modalPostTitle" style="color: var(--color-puzzle-pink);">this post</strong>? This action will completely erase it from all public streams and premium archives.
            </p>
            
            <div style="display: flex; gap: 15px; justify-content: center;">
                <!-- Cancel Button -->
                <button type="button" class="btn-google" onclick="closeCustomDeleteModal()" 
                        style="margin: 0; background: #eee; color: var(--color-dark); box-shadow: 2px 2px 0px var(--color-dark); padding: 10px 20px; font-weight: bold; cursor: pointer;">
                    Cancel
                </button>
                
                <!-- Confirm Form Submission -->
                <form action="delete_post.php" method="POST" style="margin: 0;">
                    <input type="hidden" name="post_id" id="modalPostId" value="">
                    <button type="submit" class="btn-google" 
                            style="margin: 0; background: var(--color-puzzle-pink); color: white; box-shadow: 2px 2px 0px var(--color-dark); padding: 10px 20px; font-weight: bold; cursor: pointer;">
                        Confirm Delete
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL POPUP CONTROLLER SCRIPT -->
    <script>
    function openCustomDeleteModal(id, title) {
        document.getElementById('modalPostId').value = id;
        document.getElementById('modalPostTitle').innerText = '"' + title + '"';
        document.getElementById('customDeleteModal').style.display = 'flex';
    }

    function closeCustomDeleteModal() {
        document.getElementById('customDeleteModal').style.display = 'none';
    }

    // Close the interface safely if the background layer environment is clicked
    window.onclick = function(event) {
        const modal = document.getElementById('customDeleteModal');
        if (event.target === modal) {
            closeCustomDeleteModal();
        }
    }
    </script>

</body>
</html>