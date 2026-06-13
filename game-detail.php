<?php
require_once 'config/db.php';
include 'includes/header.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: /gamevault/index.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM games WHERE id = ?");
$stmt->execute([$_GET['id']]);
$game = $stmt->fetch();

if (!$game) {
    header('Location: /gamevault/index.php');
    exit();
}

$tags        = array_map('trim', explode(',', $game['tags']));
$statusLabel = str_replace('_', ' ', ucfirst($game['status']));

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $rating      = floatval($_POST['rating']);
    $review_text = trim($_POST['review_text']);

    if ($rating < 1 || $rating > 5) {
        $error = 'Please select a rating between 1 and 5.';
    } elseif (empty($review_text)) {
        $error = 'Review text cannot be empty.';
    } else {
        $existing = $pdo->prepare("SELECT id FROM reviews WHERE game_id = ? AND user_id = ?");
        $existing->execute([$game['id'], $_SESSION['user_id']]);

        if ($existing->rowCount() > 0) {
            $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, review_text = ? WHERE game_id = ? AND user_id = ?");
            $stmt->execute([$rating, $review_text, $game['id'], $_SESSION['user_id']]);
            $success = 'Your review has been updated.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO reviews (game_id, user_id, rating, review_text) VALUES (?, ?, ?, ?)");
            $stmt->execute([$game['id'], $_SESSION['user_id'], $rating, $review_text]);
            $success = 'Your review has been submitted.';
        }

        $avgStmt = $pdo->prepare("SELECT AVG(rating) FROM reviews WHERE game_id = ?");
        $avgStmt->execute([$game['id']]);
        $newAvg = round($avgStmt->fetchColumn(), 1);
        $pdo->prepare("UPDATE games SET rating = ? WHERE id = ?")->execute([$newAvg, $game['id']]);
        $game['rating'] = $newAvg;
    }
}

$reviewsStmt = $pdo->prepare("
    SELECT r.*, u.username
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.game_id = ?
    ORDER BY r.created_at DESC
");
$reviewsStmt->execute([$game['id']]);
$reviews = $reviewsStmt->fetchAll();

$userReview = null;
if (isset($_SESSION['user_id'])) {
    $urStmt = $pdo->prepare("SELECT * FROM reviews WHERE game_id = ? AND user_id = ?");
    $urStmt->execute([$game['id'], $_SESSION['user_id']]);
    $userReview = $urStmt->fetch();
}
?>

<div class="game-detail-page">
    <div class="game-detail-grid">
        <div>
            <div class="game-detail-image-wrapper">
                <img
                    src="/gamevault/assets/images/games/<?php echo htmlspecialchars($game['image_url']); ?>"
                    alt="<?php echo htmlspecialchars($game['title']); ?>"
                    class="game-detail-image"
                    onerror="this.style.display='none'">
            </div>

            <table class="game-info-table" style="margin-top: 1.5rem;">
                <tr>
                    <td>Developer</td>
                    <td><?php echo htmlspecialchars($game['developer']); ?></td>
                </tr>
                <tr>
                    <td>Publisher</td>
                    <td><?php echo htmlspecialchars($game['publisher']); ?></td>
                </tr>
                <tr>
                    <td>Platforms</td>
                    <td><?php echo htmlspecialchars($game['platform']); ?></td>
                </tr>
                <tr>
                    <td>Release Year</td>
                    <td><?php echo $game['release_year']; ?></td>
                </tr>
                <tr>
                    <td>Genre</td>
                    <td><?php echo htmlspecialchars($game['genre']); ?></td>
                </tr>
                <tr>
                    <td>Total Plays</td>
                    <td><?php echo number_format($game['plays']); ?></td>
                </tr>
                <tr>
                    <td>Status</td>
                    <td><span class="game-card-status status-<?php echo $game['status']; ?>"><?php echo $statusLabel; ?></span></td>
                </tr>
                <tr>
                    <td>Reviews</td>
                    <td><?php echo count($reviews); ?> review<?php echo count($reviews) !== 1 ? 's' : ''; ?></td>
                </tr>
            </table>
        </div>

        <div class="game-detail-info">
            <h1><?php echo htmlspecialchars($game['title']); ?></h1>

            <div class="game-detail-meta">
                <span class="game-genre"><?php echo htmlspecialchars($game['genre']); ?></span>
                <div class="game-rating">&#9733; <?php echo number_format($game['rating'], 1); ?> / 5.0</div>
            </div>

            <p class="game-detail-desc"><?php echo htmlspecialchars($game['description']); ?></p>

            <p style="color: var(--text-muted); font-size: 0.75rem; margin-bottom: 0.8rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 700;">Tags</p>
            <div class="game-detail-tags">
                <?php foreach ($tags as $tag): ?>
                    <span class="game-detail-tag"><?php echo htmlspecialchars($tag); ?></span>
                <?php endforeach; ?>
            </div>

            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="#" class="btn-primary" onclick="alert('Game launching soon. This feature is coming.'); return false;">Play Now</a>
            <?php else: ?>
                <a href="/gamevault/login.php" class="btn-primary">Login to Play</a>
            <?php endif; ?>

            <div style="margin-top: 1.5rem;">
                <a href="/gamevault/index.php" style="color: var(--text-secondary); text-decoration: none; font-size: 0.88rem;">&larr; Back to all games</a>
            </div>

            <!-- REVIEWS SECTION -->
            <div class="reviews-section">
                <h3 class="reviews-title">Player Reviews</h3>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="review-form-card">
                        <h4 class="review-form-title"><?php echo $userReview ? 'Update Your Review' : 'Write a Review'; ?></h4>

                        <?php if ($error): ?>
                            <div class="alert alert-error"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="form-group">
                                <label>Your Rating</label>
                                <div class="star-rating" id="starRating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span class="star <?php echo ($userReview && $userReview['rating'] >= $i) ? 'active' : ''; ?>" data-value="<?php echo $i; ?>">&#9733;</span>
                                    <?php endfor; ?>
                                </div>
                                <input type="hidden" name="rating" id="ratingInput" value="<?php echo $userReview ? $userReview['rating'] : '0'; ?>">
                            </div>
                            <div class="form-group">
                                <label>Your Review</label>
                                <textarea name="review_text" class="form-control" rows="4" placeholder="Share your experience with this game..."><?php echo $userReview ? htmlspecialchars($userReview['review_text']) : ''; ?></textarea>
                            </div>
                            <button type="submit" class="btn-primary"><?php echo $userReview ? 'Update Review' : 'Submit Review'; ?></button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="review-login-prompt">
                        <a href="/gamevault/login.php">Login</a> to write a review for this game.
                    </div>
                <?php endif; ?>

                <?php if (count($reviews) === 0): ?>
                    <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 1.5rem;">No reviews yet. Be the first to review this game.</p>
                <?php else: ?>
                    <div class="reviews-list">
                        <?php foreach ($reviews as $review): ?>
                            <div class="review-card">
                                <div class="review-header">
                                    <div class="review-avatar"><?php echo strtoupper(substr($review['username'], 0, 1)); ?></div>
                                    <div class="review-user-info">
                                        <span class="review-username"><?php echo htmlspecialchars($review['username']); ?></span>
                                        <div class="review-stars">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <span style="color: <?php echo $i <= $review['rating'] ? 'var(--rating)' : 'var(--dark-border2)'; ?>; font-size: 0.9rem;">&#9733;</span>
                                            <?php endfor; ?>
                                            <span style="color: var(--text-muted); font-size: 0.78rem; margin-left: 0.3rem;"><?php echo number_format($review['rating'], 1); ?></span>
                                        </div>
                                    </div>
                                    <span class="review-date"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                                </div>
                                <p class="review-text"><?php echo htmlspecialchars($review['review_text']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    var stars = document.querySelectorAll('.star');
    var ratingInput = document.getElementById('ratingInput');

    if (stars.length > 0) {
        stars.forEach(function(star) {
            star.addEventListener('mouseover', function() {
                var val = parseInt(this.getAttribute('data-value'));
                stars.forEach(function(s, idx) {
                    s.style.color = idx < val ? 'var(--rating)' : 'var(--text-muted)';
                });
            });

            star.addEventListener('mouseout', function() {
                var current = parseInt(ratingInput.value);
                stars.forEach(function(s, idx) {
                    s.style.color = idx < current ? 'var(--rating)' : 'var(--text-muted)';
                });
            });

            star.addEventListener('click', function() {
                var val = parseInt(this.getAttribute('data-value'));
                ratingInput.value = val;
                stars.forEach(function(s, idx) {
                    s.classList.toggle('active', idx < val);
                    s.style.color = idx < val ? 'var(--rating)' : 'var(--text-muted)';
                });
            });
        });
    }
</script>

<?php include 'includes/footer.php'; ?>