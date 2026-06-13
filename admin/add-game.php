<?php
require_once '../config/db.php';
require_once '../includes/auth-check.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: /gamevault/index.php');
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
    $image_url    = 'default.jpg';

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
            $stmt = $pdo->prepare("INSERT INTO games (title, genre, description, developer, publisher, platform, tags, release_year, status, image_url, rating, plays, added_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $genre, $description, $developer, $publisher, $platform, $tags, $release_year, $status, $image_url, $rating, $plays, $_SESSION['user_id']]);
            $success = 'Game added successfully.';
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
            <li><a href="/gamevault/admin/manage-games.php"><i class="bi bi-controller me-2"></i>Manage Games</a></li>
            <li><a href="/gamevault/admin/add-game.php" class="active"><i class="bi bi-plus-circle me-2"></i>Add New Game</a></li>
            <li><a href="/gamevault/index.php"><i class="bi bi-globe me-2"></i>View Site</a></li>
            <li><a href="/gamevault/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
    </aside>

    <main class="admin-content">
        <h1 class="admin-page-title">Add New Game</h1>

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
                            <input type="text" name="title" class="form-control" placeholder="Enter game title" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-tag me-1"></i>Genre</label>
                            <select name="genre" class="form-control" required>
                                <option value="">Select genre</option>
                                <?php foreach (['Action', 'Racing', 'Sports', 'RPG', 'Shooter', 'Sandbox', 'Strategy', 'Puzzle', 'Adventure'] as $g): ?>
                                    <option value="<?php echo $g; ?>"><?php echo $g; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-group">
                            <label><i class="bi bi-card-text me-1"></i>Description</label>
                            <textarea name="description" class="form-control" rows="4" placeholder="Enter game description" required></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-person-badge me-1"></i>Developer</label>
                            <input type="text" name="developer" class="form-control" placeholder="e.g. Rockstar North">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-building me-1"></i>Publisher</label>
                            <input type="text" name="publisher" class="form-control" placeholder="e.g. Rockstar Games">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-display me-1"></i>Platforms</label>
                            <input type="text" name="platform" class="form-control" placeholder="e.g. PC, PS5, Xbox">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-calendar me-1"></i>Release Year</label>
                            <input type="number" name="release_year" class="form-control" placeholder="e.g. 2024" min="1970" max="2030">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-tags me-1"></i>Tags (comma separated)</label>
                            <input type="text" name="tags" class="form-control" placeholder="e.g. Action, Multiplayer">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-toggle-on me-1"></i>Status</label>
                            <select name="status" class="form-control">
                                <option value="available">Available</option>
                                <option value="coming_soon">Coming Soon</option>
                                <option value="offline">Offline</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-star me-1"></i>Rating (0.0 - 5.0)</label>
                            <input type="number" name="rating" class="form-control" step="0.1" min="0" max="5" placeholder="4.5" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><i class="bi bi-play me-1"></i>Initial Play Count</label>
                            <input type="number" name="plays" class="form-control" min="0" placeholder="0">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-group">
                            <label><i class="bi bi-image me-1"></i>Cover Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <small class="text-muted">Accepted: JPG, PNG, WEBP. Leave empty to use default.</small>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-danger fw-bold px-4 py-2" style="letter-spacing: 1px; text-transform: uppercase;">
                            <i class="bi bi-plus-circle me-2"></i>Add Game
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>