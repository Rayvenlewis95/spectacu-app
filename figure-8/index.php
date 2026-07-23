<?php
// figure-8/index.php
require_once '../config.php';

// Route guard: verify authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

// Fetch Top 10 High Scores
$leaderboardStmt = $pdo->query("
    SELECT g.score, u.name, u.email 
    FROM game_high_scores g 
    JOIN users u ON g.user_id = u.id 
    ORDER BY g.score DESC 
    LIMIT 10
");
$leaderboard = $leaderboardStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch logged-in user's high score
$userRecordStmt = $pdo->prepare("SELECT score FROM game_high_scores WHERE user_id = ?");
$userRecordStmt->execute([$_SESSION['user_id']]);
$userHighScore = $userRecordStmt->fetchColumn() ?: 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Figure 8 | Matching Game | Spectacu</title>

  <meta name="description"
    content="Play Figure 8 Universe—the fast-paced, endless number matching game! Match pairs, rack up time bonuses, and beat your high score before time runs out.">
  <meta name="keywords"
    content="matching game, number puzzle, high score game, endless puzzle, time attack, fast paced game, brain trainer, math puzzle, quick games, online matching, web game, casual puzzle game">

  <link href="css/main.css?v=5" rel="stylesheet" type="text/css" />
  <link rel="stylesheet" href="../css/style.css?v=5">

  <script src="./js/script.js?v=5" defer></script>
</head>

<body style="background-color: #000000;">

  <header class="main-header">
    <a href="../dashboard.php" class="logo"><img src="./images/spectaculogo.png" alt="Spectacu Logo"></a>
    <!-- <a href="../dashboard.php" class="btn-google" style="margin-left: auto; text-decoration: none;">← Back to Dashboard</a> -->
  </header>

  <main style="display: flex; justify-content: center; padding: 20px;">
      
    <!-- GAME CONTAINER -->
    <div class="container" style="margin: 0; width: 100%; max-width: 650px;">
      <h1 class="game-title">Spectacu presents:<br> <span
        style="color: var(--color-text-light); font-size: 3rem; line-height: 1.2;">Figure
        &infin;</span></h1>
      <p class="game-subtitle">
        Match cards that are the same or <strong>=</strong> to <strong>8</strong>.
      </p>

      <div class="status-bar">
        <div class="button-group">
          <button id="resetButton" class="action-button reset-button">
            Restart
          </button>
          
        </div>

        <div class="stats-group">
          <div id="matchesStatBox" class="stat-box">
            <span class="stat-label">Matches</span>
            <span class="stat-value"><span id="score">0</span></span>
          </div>
          <div id="timerStatBox" class="stat-box">
            <span class="stat-label">Time</span>
            <span id="timerDisplay" class="stat-value">01:00</span>
          </div>
        </div>
      </div>

      <div id="message" class="game-message">
        Select your first card!
      </div>

      <div id="cardGrid" class="card-grid"></div>

       <div class="finish-bar">
  <button id="finishButton" class="action-button finish-button">
    Finished
  </button>

  <!-- Container for match emojis -->
  <div id="emojiContainer"></div>

  <!-- LEADERBOARD TRIGGER BUTTON -->
  <button id="leaderboardButton" class="action-button leaderboard-button" onclick="openLeaderboard()">
    Scores
  </button>
</div>

      <!-- GAME OVER MODAL -->
      <div id="winModal" class="modal-overlay">
        <div class="modal-content">
          <h2 class="modal-title">Game Over!</h2>
          <p class="modal-text">You scored:</p>
          <p class="modal-time"><span id="finalTimeDisplay">0 Pairs</span></p>
          <p id="highScoreNotice" style="color: #34d399; font-weight: bold; display: none;">New High Score!</p>
          <div style="display: flex; gap: 10px; justify-content: center; margin-top: 15px;">
            <button onclick="newGame()" class="modal-button">Play Again</button>
            <button onclick="openLeaderboard()" class="modal-button" style="background-color: var(--color-highlight);">🏆 View Leaderboard</button>
          </div>
        </div>
      </div>

      <!-- LEADERBOARD OVERLAY MODAL -->
      <div id="leaderboardModal" class="modal-overlay">
        <div class="modal-content" style="max-width: 400px; text-align: left; background-color: var(--color-primary); position: relative;">
          <button onclick="closeLeaderboard()" class="modal-close" style="position: absolute; top: 15px; right: 20px; background: none; border: none; font-size: 1.5rem; color: #fff; cursor: pointer;">&times;</button>
          
          <h2 style="color: var(--color-match-bg); margin-top: 0; margin-bottom: 5px; text-align: center;">🏆 Leaderboard</h2>
          <p style="text-align: center; font-size: 0.9rem; color: #a1b8af; margin-bottom: 20px;">
            Your Record: <strong style="color: #fff; font-size: 1.1rem;"><?php echo $userHighScore; ?> Pairs</strong>
          </p>

          <ol style="padding-left: 20px; line-height: 2; max-height: 300px; overflow-y: auto;">
            <?php if (empty($leaderboard)): ?>
              <p style="text-align: center; color: #ccc;">No scores submitted yet. Be the first!</p>
            <?php else: ?>
              <?php foreach ($leaderboard as $entry): ?>
                <li style="margin-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 4px;">
                  <strong style="color: #fff;"><?php echo htmlspecialchars($entry['name']); ?></strong> 
                  <span style="float: right; color: var(--color-match-bg); font-weight: 800;"><?php echo $entry['score']; ?> pts</span>
                </li>
              <?php endforeach; ?>
            <?php endif; ?>
          </ol>

          <div style="text-align: center; margin-top: 20px;">
            <button onclick="closeLeaderboard()" class="modal-button">Back to Game</button>
          </div>
        </div>
      </div>

    </div>
  </main>

</body>
</html>