<?php
require_once '../config/db.php';

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$genre  = isset($_GET['genre']) ? trim($_GET['genre']) : '';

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

if (count($games) === 0) {
    echo '<div class="no-results"><h3>No Games Found</h3><p>Try a different search term or genre.</p></div>';
} else {
    foreach ($games as $game) {
        $tags        = array_map('trim', explode(',', $game['tags']));
        $statusLabel = str_replace('_', ' ', ucfirst($game['status']));
        $tagsHtml    = '';
        foreach (array_slice($tags, 0, 3) as $tag) {
            $tagsHtml .= '<span class="game-tag">' . htmlspecialchars($tag) . '</span>';
        }

        echo '
        <div class="game-card">
            <div class="game-card-image-wrapper">
                <img
                    src="/gamevault/assets/images/games/' . htmlspecialchars($game['image_url']) . '"
                    alt="' . htmlspecialchars($game['title']) . '"
                    class="game-card-image"
                    onerror="this.style.display=\'none\'"
                >
                <span class="game-card-status status-' . $game['status'] . '">' . $statusLabel . '</span>
                <span class="game-card-rating-badge">&#9733; ' . number_format($game['rating'], 1) . '</span>
            </div>
            <div class="game-card-body">
                <h3 class="game-card-title">' . htmlspecialchars($game['title']) . '</h3>
                <span class="game-genre">' . htmlspecialchars($game['genre']) . '</span>
                <p class="game-desc">' . htmlspecialchars($game['description']) . '</p>
                <div class="game-card-meta">
                    <div class="game-meta-row">
                        <span class="game-meta-label">Developer</span>
                        <span class="game-meta-value">' . htmlspecialchars($game['developer']) . '</span>
                    </div>
                    <div class="game-meta-row">
                        <span class="game-meta-label">Publisher</span>
                        <span class="game-meta-value">' . htmlspecialchars($game['publisher']) . '</span>
                    </div>
                    <div class="game-meta-row">
                        <span class="game-meta-label">Platform</span>
                        <span class="game-meta-value">' . htmlspecialchars($game['platform']) . '</span>
                    </div>
                    <div class="game-meta-row">
                        <span class="game-meta-label">Released</span>
                        <span class="game-meta-value">' . $game['release_year'] . '</span>
                    </div>
                    <div class="game-meta-row">
                        <span class="game-meta-label">Plays</span>
                        <span class="game-meta-value">' . number_format($game['plays']) . '</span>
                    </div>
                </div>
                <div class="game-tags">' . $tagsHtml . '</div>
                <a href="/gamevault/game-detail.php?id=' . $game['id'] . '" class="btn-play">View Details</a>
            </div>
        </div>';
    }
}
