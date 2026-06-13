<?php
require_once '../config/db.php';
require_once '../includes/auth-check.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: /gamevault/index.php');
    exit();
}

$games = $pdo->query("SELECT * FROM games ORDER BY created_at DESC")->fetchAll();

include '../includes/header.php';
?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <p class="sidebar-title">Admin Panel</p>
        <ul class="sidebar-nav">
            <li><a href="/gamevault/admin/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
            <li><a href="/gamevault/admin/manage-games.php" class="active"><i class="bi bi-controller me-2"></i>Manage Games</a></li>
            <li><a href="/gamevault/admin/add-game.php"><i class="bi bi-plus-circle me-2"></i>Add New Game</a></li>
            <li><a href="/gamevault/index.php"><i class="bi bi-globe me-2"></i>View Site</a></li>
            <li><a href="/gamevault/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
    </aside>

    <main class="admin-content">
        <h1 class="admin-page-title">Manage Games</h1>

        <div id="alertBox"></div>

        <a href="/gamevault/admin/add-game.php" class="btn btn-danger fw-bold mb-3" style="letter-spacing: 0.5px;">
            <i class="bi bi-plus-circle me-2"></i>Add New Game
        </a>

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
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="gamesTableBody">
                    <?php foreach ($games as $game): ?>
                        <tr id="row-<?php echo $game['id']; ?>">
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
                            <td>
                                <a href="/gamevault/admin/edit-game.php?id=<?php echo $game['id']; ?>" class="btn-edit">
                                    <i class="bi bi-pencil me-1"></i>Edit
                                </a>
                                <button class="btn-delete" onclick="deleteGame(<?php echo $game['id']; ?>, '<?php echo htmlspecialchars($game['title']); ?>')">
                                    <i class="bi bi-trash me-1"></i>Delete
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<script>
    function deleteGame(id, title) {
        if (!confirm('Are you sure you want to delete "' + title + '"? This cannot be undone.')) return;

        var xhr = new XMLHttpRequest();
        xhr.open('POST', '/gamevault/admin/delete-game.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4 && xhr.status === 200) {
                var data = JSON.parse(xhr.responseText);
                if (data.success) {
                    var row = document.getElementById('row-' + id);
                    row.style.transition = 'opacity 0.4s';
                    row.style.opacity = '0';
                    setTimeout(function() {
                        row.remove();
                    }, 400);
                    var alertBox = document.getElementById('alertBox');
                    alertBox.innerHTML = '<div class="alert alert-success d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill"></i> Game deleted successfully.</div>';
                    setTimeout(function() {
                        alertBox.innerHTML = '';
                    }, 3000);
                } else {
                    alert('Failed to delete. Please try again.');
                }
            }
        };
        xhr.send('id=' + id);
    }
</script>

<?php include '../includes/footer.php'; ?>