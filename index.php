<?php
require_once 'config/db.php';
include 'includes/header.php';

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$genre  = isset($_GET['genre']) ? trim($_GET['genre']) : '';

// Featured game - highest rated
$featured = $pdo->query("SELECT * FROM games ORDER BY rating DESC LIMIT 1")->fetch();

// Most played games
$mostPlayed = $pdo->query("SELECT * FROM games ORDER BY plays DESC LIMIT 4")->fetchAll();

// All games with search and filter
$query  = "SELECT * FROM games WHERE 1=1";
$params = [];

if ($search !== '') {
    $query   .= " AND (title LIKE ? OR developer LIKE ? OR tags LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($genre !== '') {
    $query   .= " AND genre = ?";
    $params[] = $genre;
}

$query .= " ORDER BY created_at DESC";
$stmt   = $pdo->prepare($query);
$stmt->execute($params);
$games  = $stmt->fetchAll();

$genreStmt = $pdo->query("SELECT DISTINCT genre FROM games ORDER BY genre");
$genres    = $genreStmt->fetchAll();

// All games for background posters
$allPosters = $pdo->query("SELECT image_url, title FROM games")->fetchAll();
?>

<!-- HERO -->
<div class="hero">
    <div class="hero-posters">
        <?php foreach ($allPosters as $p): ?>
            <div class="hero-poster-item" style="background-image: url('/gamevault/assets/images/games/<?php echo htmlspecialchars($p['image_url']); ?>')"></div>
        <?php endforeach; ?>
    </div>
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <div class="hero-tag">The Ultimate Game Library</div>
        <h1>DISCOVER YOUR<br><span>NEXT GAME</span></h1>
        <p>Browse top rated games across every genre. Find ratings, platforms, developers and more.</p>
        <div class="search-bar">
            <input type="text" id="searchInput" placeholder="Search by title, developer or tag..." value="<?php echo htmlspecialchars($search); ?>">
            <button onclick="searchGames()">Search</button>
        </div>
        <div class="hero-stats">
            <div class="hero-stat">
                <span class="hero-stat-value"><?php echo $pdo->query("SELECT COUNT(*) FROM games")->fetchColumn(); ?>+</span>
                <span class="hero-stat-label">Games</span>
            </div>
            <div class="hero-stat-divider"></div>
            <div class="hero-stat">
                <span class="hero-stat-value"><?php echo $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(); ?>+</span>
                <span class="hero-stat-label">Users</span>
            </div>
            <div class="hero-stat-divider"></div>
            <div class="hero-stat">
                <span class="hero-stat-value"><?php echo number_format($pdo->query("SELECT SUM(plays) FROM games")->fetchColumn()); ?>+</span>
                <span class="hero-stat-label">Total Plays</span>
            </div>
        </div>
    </div>
</div>

<!-- FEATURED GAME -->
<?php if ($featured): ?>
    <div class="featured-section">
        <div class="featured-inner">
            <div class="featured-bg" style="background-image: url('/gamevault/assets/images/games/<?php echo htmlspecialchars($featured['image_url']); ?>')"></div>
            <div class="featured-overlay"></div>
            <div class="featured-content">
                <span class="featured-badge">Featured Game</span>
                <h2 class="featured-title"><?php echo htmlspecialchars($featured['title']); ?></h2>
                <div class="featured-meta">
                    <span class="game-genre"><?php echo htmlspecialchars($featured['genre']); ?></span>
                    <span class="featured-rating">&#9733; <?php echo number_format($featured['rating'], 1); ?> / 5.0</span>
                    <span class="featured-plays"><?php echo number_format($featured['plays']); ?> plays</span>
                </div>
                <p class="featured-desc"><?php echo htmlspecialchars($featured['description']); ?></p>
                <div class="featured-info">
                    <div class="featured-info-item">
                        <span class="featured-info-label">Developer</span>
                        <span class="featured-info-value"><?php echo htmlspecialchars($featured['developer']); ?></span>
                    </div>
                    <div class="featured-info-item">
                        <span class="featured-info-label">Platform</span>
                        <span class="featured-info-value"><?php echo htmlspecialchars($featured['platform']); ?></span>
                    </div>
                    <div class="featured-info-item">
                        <span class="featured-info-label">Released</span>
                        <span class="featured-info-value"><?php echo $featured['release_year']; ?></span>
                    </div>
                </div>
                <a href="/gamevault/game-detail.php?id=<?php echo $featured['id']; ?>" class="btn-primary">View Game</a>
            </div>
            <div class="featured-image-wrap">
                <img src="/gamevault/assets/images/games/<?php echo htmlspecialchars($featured['image_url']); ?>" alt="<?php echo htmlspecialchars($featured['title']); ?>" class="featured-image" onerror="this.style.display='none'">
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- MOST PLAYED -->
<div class="most-played-section">
    <div class="most-played-inner">
        <div class="section-header">
            <h2 class="section-title">Most Played</h2>
        </div>
        <div class="most-played-grid">
            <?php foreach ($mostPlayed as $index => $mp):
                $tags = array_map('trim', explode(',', $mp['tags']));
            ?>
                <a href="/gamevault/game-detail.php?id=<?php echo $mp['id']; ?>" class="most-played-card">
                    <div class="most-played-rank"><?php echo str_pad($index + 1, 2, '0', STR_PAD_LEFT); ?></div>
                    <div class="most-played-img-wrap">
                        <img src="/gamevault/assets/images/games/<?php echo htmlspecialchars($mp['image_url']); ?>" alt="<?php echo htmlspecialchars($mp['title']); ?>" onerror="this.style.display='none'">
                    </div>
                    <div class="most-played-info">
                        <h3 class="most-played-title"><?php echo htmlspecialchars($mp['title']); ?></h3>
                        <span class="game-genre"><?php echo htmlspecialchars($mp['genre']); ?></span>
                        <div class="most-played-bottom">
                            <span class="most-played-plays"><?php echo number_format($mp['plays']); ?> plays</span>
                            <span class="most-played-rating">&#9733; <?php echo number_format($mp['rating'], 1); ?></span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ALL GAMES -->
<div class="games-section">
    <div class="section-header">
        <h2 class="section-title">All Games</h2>
        <div class="genre-filters">
            <button class="filter-btn active" onclick="filterGenre('', this)">All</button>
            <?php foreach ($genres as $g): ?>
                <button class="filter-btn" onclick="filterGenre('<?php echo htmlspecialchars($g['genre']); ?>', this)">
                    <?php echo htmlspecialchars($g['genre']); ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="games-grid" id="gamesContainer">
        <?php if (count($games) === 0): ?>
            <div class="no-results">
                <h3>No Games Found</h3>
                <p>Try searching for something else.</p>
            </div>
        <?php else: ?>
            <?php foreach ($games as $game):
                $tags        = array_map('trim', explode(',', $game['tags']));
                $statusLabel = str_replace('_', ' ', ucfirst($game['status']));
            ?>
                <div class="game-card">
                    <div class="game-card-image-wrapper">
                        <img
                            src="/gamevault/assets/images/games/<?php echo htmlspecialchars($game['image_url']); ?>"
                            alt="<?php echo htmlspecialchars($game['title']); ?>"
                            class="game-card-image"
                            onerror="this.style.display='none'">
                        <div class="game-card-gradient"></div>
                        <span class="game-card-status status-<?php echo $game['status']; ?>"><?php echo $statusLabel; ?></span>
                        <span class="game-card-rating-badge">&#9733; <?php echo number_format($game['rating'], 1); ?></span>
                        <div class="game-card-bottom">
                            <h3 class="game-card-title"><?php echo htmlspecialchars($game['title']); ?></h3>
                            <span class="game-genre"><?php echo htmlspecialchars($game['genre']); ?></span>
                        </div>
                    </div>
                    <div class="game-card-body">
                        <p class="game-desc"><?php echo htmlspecialchars($game['description']); ?></p>
                        <div class="game-card-meta">
                            <div class="game-meta-row">
                                <span class="game-meta-label">Developer</span>
                                <span class="game-meta-value"><?php echo htmlspecialchars($game['developer']); ?></span>
                            </div>
                            <div class="game-meta-row">
                                <span class="game-meta-label">Publisher</span>
                                <span class="game-meta-value"><?php echo htmlspecialchars($game['publisher']); ?></span>
                            </div>
                            <div class="game-meta-row">
                                <span class="game-meta-label">Platform</span>
                                <span class="game-meta-value"><?php echo htmlspecialchars($game['platform']); ?></span>
                            </div>
                            <div class="game-meta-row">
                                <span class="game-meta-label">Released</span>
                                <span class="game-meta-value"><?php echo $game['release_year']; ?></span>
                            </div>
                            <div class="game-meta-row">
                                <span class="game-meta-label">Plays</span>
                                <span class="game-meta-value"><?php echo number_format($game['plays']); ?></span>
                            </div>
                        </div>
                        <div class="game-tags">
                            <?php foreach (array_slice($tags, 0, 3) as $tag): ?>
                                <span class="game-tag"><?php echo htmlspecialchars($tag); ?></span>
                            <?php endforeach; ?>
                        </div>
                        <a href="/gamevault/game-detail.php?id=<?php echo $game['id']; ?>" class="btn-play">View Details</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script src="/gamevault/assets/js/main.js"></script>
<?php include 'includes/footer.php'; ?>