<?php
require_once 'config/db.php';
require_once 'includes/auth-check.php';

$error = '';
$success = '';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];

    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name']);
        $bio       = trim($_POST['bio']);
        $email     = trim($_POST['email']);

        if (empty($email)) {
            $error = 'Email is required.';
        } else {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check->execute([$email, $_SESSION['user_id']]);
            if ($check->rowCount() > 0) {
                $error = 'That email is already used by another account.';
            } else {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, bio = ?, email = ? WHERE id = ?");
                $stmt->execute([$full_name, $bio, $email, $_SESSION['user_id']]);
                $success = 'Profile updated successfully.';

                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch();
            }
        }
    }

    if ($action === 'change_password') {
        $current  = $_POST['current_password'];
        $new      = $_POST['new_password'];
        $confirm  = $_POST['confirm_password'];

        if (empty($current) || empty($new) || empty($confirm)) {
            $error = 'All password fields are required.';
        } elseif (!password_verify($current, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt   = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $_SESSION['user_id']]);
            $success = 'Password changed successfully.';
        }
    }
}

$reviewStmt = $pdo->prepare("
    SELECT r.*, g.title as game_title, g.image_url, g.id as game_id
    FROM reviews r
    JOIN games g ON r.game_id = g.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$reviewStmt->execute([$_SESSION['user_id']]);
$userReviews = $reviewStmt->fetchAll();

include 'includes/header.php';
?>

<div class="profile-page">
    <div class="profile-container">

        <div class="profile-sidebar">
            <div class="profile-avatar-section">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                </div>
                <h2 class="profile-username"><?php echo htmlspecialchars($user['username']); ?></h2>
                <span class="profile-role"><?php echo ucfirst($user['role']); ?></span>
                <?php if ($user['bio']): ?>
                    <p class="profile-bio"><?php echo htmlspecialchars($user['bio']); ?></p>
                <?php endif; ?>
                <div class="profile-joined">Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></div>
            </div>

            <div class="profile-stats">
                <div class="profile-stat">
                    <span class="profile-stat-value"><?php echo count($userReviews); ?></span>
                    <span class="profile-stat-label">Reviews</span>
                </div>
                <div class="profile-stat-divider"></div>
                <div class="profile-stat">
                    <span class="profile-stat-value">
                        <?php
                        if (count($userReviews) > 0) {
                            $avg = array_sum(array_column($userReviews, 'rating')) / count($userReviews);
                            echo number_format($avg, 1);
                        } else {
                            echo '0.0';
                        }
                        ?>
                    </span>
                    <span class="profile-stat-label">Avg Rating</span>
                </div>
            </div>
        </div>

        <div class="profile-main">
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="profile-card">
                <h3 class="profile-card-title">Edit Profile</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" class="form-control" placeholder="Your full name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Bio</label>
                        <textarea name="bio" class="form-control" rows="3" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" class="btn-primary">Save Profile</button>
                </form>
            </div>

            <div class="profile-card">
                <h3 class="profile-card-title">Change Password</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" class="form-control" placeholder="Enter current password" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Minimum 6 characters" required>
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">Change Password</button>
                </form>
            </div>

            <?php if (count($userReviews) > 0): ?>
                <div class="profile-card">
                    <h3 class="profile-card-title">My Reviews</h3>
                    <div class="user-reviews-list">
                        <?php foreach ($userReviews as $review): ?>
                            <div class="user-review-item">
                                <div class="user-review-img-wrap">
                                    <img src="/gamevault/assets/images/games/<?php echo htmlspecialchars($review['image_url']); ?>" alt="" onerror="this.style.display='none'">
                                </div>
                                <div class="user-review-info">
                                    <a href="/gamevault/game-detail.php?id=<?php echo $review['game_id']; ?>" class="user-review-game"><?php echo htmlspecialchars($review['game_title']); ?></a>
                                    <div class="user-review-rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <span style="color: <?php echo $i <= $review['rating'] ? 'var(--rating)' : 'var(--dark-border2)'; ?>">&#9733;</span>
                                        <?php endfor; ?>
                                        <span style="color: var(--text-muted); font-size: 0.8rem; margin-left: 0.3rem;"><?php echo number_format($review['rating'], 1); ?></span>
                                    </div>
                                    <p class="user-review-text"><?php echo htmlspecialchars($review['review_text']); ?></p>
                                    <span class="user-review-date"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>