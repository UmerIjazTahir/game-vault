<?php
require_once '../config/db.php';
require_once '../includes/auth-check.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: /gamevault/index.php');
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: /gamevault/admin/manage-games.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM games WHERE id = ?");
$stmt->execute([$_GET['id']]);
$game = $stmt->fetch();

if (!$game) {
    header('Location: /gamevault/admin/manage-games.php');
    exit();
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = trim($_POST['title']);
    $genre        = trim($_POST['genre']);
    $description  = trim($_POST['description']);
    $developer    = trim($_POST['developer']);
    $publisher    = trim($_POST['publisher']);
    $platform     = trim($_POST['platform']);
    $tags         = trim($_POST['tags']);
    $release_year = intval($_POST['release_year']);
    $status       = $_POST['status'];
    $rating       = floatval($_POST['rating']);
    $plays        = intval($_POST['plays']);
    $image_url    = $game['image_url'];

    if (empty($title) || empty($genre) || empty($description)) {
        $error = 'Title, genre and description are required.';
    } elseif ($rating < 0 || $rating > 5) {
        $error = 'Rating must be between 0 and 5.';
    } else {
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $error = 'Only JPG, PNG and WEBP images are allowed.';
            } else {
                $filename    = strtolower(str_replace(' ', '-', $title)) . '-' . time() . '.' . $ext;
                $destination = '../assets/images/games/' . $filename;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                    $image_url = $filename;
                } else {
                    $error = 'Failed to upload image.';
                }
            }
        }

        if (empty($error)) {
            $stmt = $pdo->prepare("UPDATE games SET title=?, genre=?, description=?, developer=?, publisher=?, platform=?, tags=?, release_year=?, status=?, image_url=?, rating=?, plays=? WHERE id=?");
            $stmt->execute([$title, $genre, $description, $developer, $publisher, $platform, $tags, $release_year, $status, $image_url, $rating, $plays, $game['id']]);
            $success = 'Game updated successfully.';

            $stmt = $pdo->prepare("SELECT * FROM games WHERE id = ?");
            $stmt->execute([$game['id']]);
            $game = $stmt->fetch();
        }
    }
}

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
        <h1 class="admin-page-title">Edit Game</h1>

        <?php if ($error): ?>
            <div class="alert alert-danger d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill"></i><?php echo $error; ?>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill"></i><?php echo $success; ?>
            </div>
        <?php endif; ?>

        <div class="admin-form">
            <form method="POST" enctype="multipart/form-data">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-controller me-1"></i>Game Title</label>
                            <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($game['title']); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-tag me-1"></i>Genre</label>
                            <select name="genre" class="form-control" required>
                                <?php foreach (['Action', 'Racing', 'Sports', 'RPG', 'Shooter', 'Sandbox', 'Strategy', 'Puzzle', 'Adventure'] as $g): ?>
                                    <option value="<?php echo $g; ?>" <?php echo $game['genre'] === $g ? 'selected' : ''; ?>><?php echo $g; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-group">
                            <label><i class="bi bi-card-text me-1"></i>Description</label>
                            <textarea name="description" class="form-control" rows="4" required><?php echo htmlspecialchars($game['description']); ?></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-person-badge me-1"></i>Developer</label>
                            <input type="text" name="developer" class="form-control" value="<?php echo htmlspecialchars($game['developer']); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-building me-1"></i>Publisher</label>
                            <input type="text" name="publisher" class="form-control" value="<?php echo htmlspecialchars($game['publisher']); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-display me-1"></i>Platforms</label>
                            <input type="text" name="platform" class="form-control" value="<?php echo htmlspecialchars($game['platform']); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-calendar me-1"></i>Release Year</label>
                            <input type="number" name="release_year" class="form-control" value="<?php echo $game['release_year']; ?>" min="1970" max="2030">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-tags me-1"></i>Tags</label>
                            <input type="text" name="tags" class="form-control" value="<?php echo htmlspecialchars($game['tags']); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-toggle-on me-1"></i>Status</label>
                            <select name="status" class="form-control">
                                <option value="available" <?php echo $game['status'] === 'available' ? 'selected' : ''; ?>>Available</option>
                                <option value="coming_soon" <?php echo $game['status'] === 'coming_soon' ? 'selected' : ''; ?>>Coming Soon</option>
                                <option value="offline" <?php echo $game['status'] === 'offline' ? 'selected' : ''; ?>>Offline</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-star me-1"></i>Rating (0.0 - 5.0)</label>
                            <input type="number" name="rating" class="form-control" step="0.1" min="0" max="5" value="<?php echo $game['rating']; ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-play me-1"></i>Play Count</label>
                            <input type="number" name="plays" class="form-control" min="0" value="<?php echo $game['plays']; ?>">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-group">
                            <label>Current Cover Image</label>
                            <div class="mb-2">
                                <img src="/gamevault/assets/images/games/<?php echo htmlspecialchars($game['image_url']); ?>"
                                    style="width:120px; height:80px; object-fit:cover; object-position:center top; border-radius:6px; border:1px solid var(--dark-border);"
                                    onerror="this.style.display='none'">
                            </div>
                            <label><i class="bi bi-image me-1"></i>Replace Cover Image (optional)</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <small class="text-muted">Leave empty to keep the current image.</small>
                        </div>
                    </div>
                    <div class="col-12 d-flex align-items-center gap-3">
                        <button type="submit" class="btn btn-danger fw-bold px-4 py-2" style="letter-spacing: 1px; text-transform: uppercase;">
                            <i class="bi bi-save me-2"></i>Save Changes
                        </button>
                        <a href="/gamevault/admin/manage-games.php" class="text-muted text-decoration-none" style="font-size: 0.9rem;">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>