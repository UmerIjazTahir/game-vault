<?php
require_once '../config/db.php';
require_once '../includes/auth-check.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: /gamevault/index.php');
    exit();
}

$totalGames  = $pdo->query("SELECT COUNT(*) FROM games")->fetchColumn();
$totalUsers  = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalPlays  = $pdo->query("SELECT SUM(plays) FROM games")->fetchColumn();
$totalReviews = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$recentGames = $pdo->query("SELECT * FROM games ORDER BY created_at DESC LIMIT 6")->fetchAll();

include '../includes/header.php';
?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <p class="sidebar-title">Admin Panel</p>
        <ul class="sidebar-nav">
            <li><a href="/gamevault/admin/dashboard.php" class="active"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
            <li><a href="/gamevault/admin/manage-games.php"><i class="bi bi-controller me-2"></i>Manage Games</a></li>
            <li><a href="/gamevault/admin/add-game.php"><i class="bi bi-plus-circle me-2"></i>Add New Game</a></li>
            <li><a href="/gamevault/index.php"><i class="bi bi-globe me-2"></i>View Site</a></li>
            <li><a href="/gamevault/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
    </aside>

    <main class="admin-content">
        <h1 class="admin-page-title">Dashboard</h1>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="stat-label">Total Games</p>
                            <p class="stat-value"><?php echo $totalGames; ?></p>
                        </div>
                        <i class="bi bi-controller" style="font-size: 2rem; color: var(--primary); opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="stat-label">Total Users</p>
                            <p class="stat-value"><?php echo $totalUsers; ?></p>
                        </div>
                        <i class="bi bi-people" style="font-size: 2rem; color: var(--primary); opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="stat-label">Total Plays</p>
                            <p class="stat-value"><?php echo number_format($totalPlays); ?></p>
                        </div>
                        <i class="bi bi-play-circle" style="font-size: 2rem; color: var(--primary); opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="stat-label">Total Reviews</p>
                            <p class="stat-value"><?php echo $totalReviews; ?></p>
                        </div>
                        <i class="bi bi-star" style="font-size: 2rem; color: var(--primary); opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>

        <h2 class="section-title mb-3">Recently Added Games</h2>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Cover</th>
                        <th>Title</th>
                        <th>Genre</th>
                        <th>Rating</th>
                        <th>Plays</th>
                        <th>Status</th>
                        <th>Added</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentGames as $game): ?>
                        <tr>
                            <td>
                                <img src="/gamevault/assets/images/games/<?php echo htmlspecialchars($game['image_url']); ?>"
                                    alt="<?php echo htmlspecialchars($game['title']); ?>"
                                    onerror="this.style.display='none'">
                            </td>
                            <td class="fw-semibold text-white"><?php echo htmlspecialchars($game['title']); ?></td>
                            <td><span class="game-genre"><?php echo htmlspecialchars($game['genre']); ?></span></td>
                            <td style="color: var(--rating);"><i class="bi bi-star-fill me-1"></i><?php echo $game['rating']; ?></td>
                            <td><?php echo number_format($game['plays']); ?></td>
                            <td>
                                <span class="badge <?php echo $game['status'] === 'available' ? 'bg-success' : ($game['status'] === 'coming_soon' ? 'bg-warning text-dark' : 'bg-secondary'); ?>">
                                    <?php echo str_replace('_', ' ', ucfirst($game['status'])); ?>
                                </span>
                            </td>
                            <td style="color: var(--text-muted);"><?php echo date('M d, Y', strtotime($game['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>