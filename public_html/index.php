<?php
require __DIR__ . '/../app/conn.php';

$platforms = ['pc' => 'PC', 'playstation' => 'PlayStation', 'xbox' => 'Xbox', 'nintendo' => 'Nintendo'];
$genres = ['action' => 'Action', 'adventure' => 'Adventure', 'rpg' => 'RPG', 'strategy' => 'Strategy', 'sports' => 'Sports'];
$statussen = ['wishlist' => 'Wishlist', 'inbezit' => 'In bezit', 'speeltnu' => 'Speelt nu', 'uitgespeeld' => 'Uitgespeeld'];
$sortOptions = [
    'name_asc' => 'Naam: A–Z',
    'name_desc' => 'Naam: Z–A',
    'year_asc' => 'Releasejaar: oplopend',
    'year_desc' => 'Releasejaar: aflopend',
    'rating_desc' => 'Rating: hoog–laag',
    'rating_asc' => 'Rating: laag–hoog',
];
$sort = isset($_GET['reset_sort']) ? '' : ($_GET['sort'] ?? '');
if (!is_string($sort) || !array_key_exists($sort, $sortOptions)) {
    $sort = '';
}

$filters = [
    'name' => $_GET['name'] ?? '',
    'release_year' => $_GET['release_year'] ?? '',
    'platform' => $_GET['platform'] ?? '',
    'genre' => $_GET['genre'] ?? '',
    'status' => $_GET['status'] ?? '',
    'rating_min' => $_GET['rating_min'] ?? '',
    'rating_max' => $_GET['rating_max'] ?? '',
];

foreach (['name', 'release_year'] as $filter) {
    if (!is_string($filters[$filter])) {
        $filters[$filter] = '';
    } else {
        $filters[$filter] = trim($filters[$filter]);
    }
}
if ($filters['release_year'] !== '' && !preg_match('/^\d{4}$/', $filters['release_year'])) {
    $filters['release_year'] = '';
}

foreach (['platform' => $platforms, 'genre' => $genres, 'status' => $statussen] as $filter => $options) {
    if (!array_key_exists($filters[$filter], $options)) {
        $filters[$filter] = '';
    }
}

foreach (['rating_min', 'rating_max'] as $filter) {
    if ($filters[$filter] !== '' && (!ctype_digit((string)$filters[$filter]) || (int)$filters[$filter] > 5)) {
        $filters[$filter] = '';
    }
}

$conditions = [];
$parameters = [];
if ($filters['name'] !== '') {
    $conditions[] = 'game_name LIKE :name_search';
    $parameters['name_search'] = '%' . $filters['name'] . '%';
}
if ($filters['release_year'] !== '') {
    $conditions[] = 'YEAR(release_date) = :release_year';
    $parameters['release_year'] = (int)$filters['release_year'];
}
foreach (['genre', 'status'] as $filter) {
    if ($filters[$filter] !== '') {
        $conditions[] = "$filter = :$filter";
        $parameters[$filter] = $filters[$filter];
    }
}
if ($filters['platform'] !== '') {
    $conditions[] = 'EXISTS (SELECT 1 FROM game_platforms gp WHERE gp.game_id = games.id AND gp.platform = :platform)';
    $parameters['platform'] = $filters['platform'];
}
if ($filters['rating_min'] !== '') {
    $conditions[] = 'rating >= :rating_min';
    $parameters['rating_min'] = (int)$filters['rating_min'];
}
if ($filters['rating_max'] !== '') {
    $conditions[] = 'rating <= :rating_max';
    $parameters['rating_max'] = (int)$filters['rating_max'];
}

$query = 'SELECT * FROM games';
if ($conditions) {
    $query .= ' WHERE ' . implode(' AND ', $conditions);
}
$orderBy = [
    'name_asc' => 'game_name ASC',
    'name_desc' => 'game_name DESC',
    'year_asc' => 'YEAR(release_date) ASC, game_name ASC',
    'year_desc' => 'YEAR(release_date) DESC, game_name ASC',
    'rating_desc' => 'rating DESC, game_name ASC',
    'rating_asc' => 'rating ASC, game_name ASC',
];
$query .= ' ORDER BY ' . ($orderBy[$sort] ?? 'created_at DESC');
$stmt = $conn->prepare($query);
$stmt->execute($parameters);
$games = $stmt->fetchAll();
$gamePlatforms = [];
if ($games) {
    $gameIds = array_map('intval', array_column($games, 'id'));
    $placeholders = implode(', ', array_fill(0, count($gameIds), '?'));
    $stmt = $conn->prepare("SELECT game_id, platform FROM game_platforms WHERE game_id IN ($placeholders) ORDER BY game_id");
    $stmt->execute($gameIds);
    foreach ($stmt->fetchAll() as $gamePlatform) {
        $gamePlatforms[$gamePlatform['game_id']][] = $gamePlatform['platform'];
    }
}
$hasFilters = count(array_filter($filters, static fn($value) => $value !== '')) > 0;
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameSpark</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'header.php';?>

    <main class="main main-lijst">
        <section class="filter-panel" aria-labelledby="filter-kop">
            <h1 id="filter-kop">Games zoeken en filteren</h1>
            <form class="filters" method="get" action="index.php">
                <div class="filter-field">
                    <label for="search-name">Naam:</label>
                    <input type="text" id="search-name" name="name" value="<?= htmlspecialchars($filters['name']) ?>" placeholder="Zoek op gamenaam">
                </div>

                <div class="filter-field">
                    <label for="search-year">Releasejaar:</label>
                    <input type="number" id="search-year" name="release_year" min="1000" max="9999" step="1" value="<?= htmlspecialchars($filters['release_year']) ?>" placeholder="Bijv. 2024">
                </div>

                <div class="filter-field">
                    <label for="filter-platform">Platform:</label>
                    <select id="filter-platform" name="platform">
                        <option value="">Alle platformen</option>
                        <?php foreach ($platforms as $value => $label): ?>
                            <option value="<?= htmlspecialchars($value) ?>" <?= $filters['platform'] === $value ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="filter-genre">Genre:</label>
                    <select id="filter-genre" name="genre">
                        <option value="">Alle genres</option>
                        <?php foreach ($genres as $value => $label): ?>
                            <option value="<?= htmlspecialchars($value) ?>" <?= $filters['genre'] === $value ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="filter-status">Status:</label>
                    <select id="filter-status" name="status">
                        <option value="">Alle statussen</option>
                        <?php foreach ($statussen as $value => $label): ?>
                            <option value="<?= htmlspecialchars($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="rating-min">Min. sterren:</label>
                    <select id="rating-min" name="rating_min">
                        <option value="">Geen minimum</option>
                        <?php for ($rating = 0; $rating <= 5; $rating++): ?>
                            <option value="<?= $rating ?>" <?= (string)$rating === (string)$filters['rating_min'] ? 'selected' : '' ?>><?= $rating ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="rating-max">Max. sterren:</label>
                    <select id="rating-max" name="rating_max">
                        <option value="">Geen maximum</option>
                        <?php for ($rating = 0; $rating <= 5; $rating++): ?>
                            <option value="<?= $rating ?>" <?= (string)$rating === (string)$filters['rating_max'] ? 'selected' : '' ?>><?= $rating ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="game-sort">Sorteren op:</label>
                    <select id="game-sort" name="sort">
                        <option value="">Standaardvolgorde</option>
                        <?php foreach ($sortOptions as $value => $label): ?>
                            <option value="<?= htmlspecialchars($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-acties">
                    <button class="knop" type="submit">Filteren</button>
                    <button class="knop knop-reset" type="submit" name="reset_sort" value="1">Standaard sortering</button>
                    <a class="knop knop-reset" href="index.php">Filters wissen</a>
                </div>
            </form>
        </section>

        <div class="grid">
            <?php foreach ($games as $game): ?>
            <article class="card">
                <?php if ($game['afbeelding'] && is_file(__DIR__ . '/uploads/' . basename($game['afbeelding']))): ?>
                    <img src="uploads/<?= htmlspecialchars($game['afbeelding']); ?>"
                         alt="<?= htmlspecialchars($game['game_name']) ?>">
                <?php elseif ($game['afbeelding']): ?>
                    <div class="card-no-image">Afbeelding niet beschikbaar</div>
                <?php endif; ?>

                <div class="card-body">
                    <h2><?= htmlspecialchars($game['game_name']); ?></h2>

                    <p class="meta">
                        <?= htmlspecialchars(implode(', ', array_map(
                            static fn($platform) => $platforms[$platform] ?? $platform,
                            $gamePlatforms[$game['id']] ?? [$game['platform']]
                        ))) ?>
                        |
                        <?= htmlspecialchars($genres[$game['genre']] ?? $game['genre']) ?>
                    </p>

                    <p class="stars"><?= str_repeat('★', $game['rating']) . str_repeat('☆', 5 - $game['rating']); ?></p>

                    <p><span class="badge"><?= htmlspecialchars($statussen[$game['status']] ?? $game['status']) ?></span></p>

                    <?php if (!empty($game['release_date'])): ?>
                        <p class="meta">Release: <?= date('d-m-Y', strtotime($game['release_date'])) ?></p>
                    <?php endif; ?>

                    <?php if ($game['notitie']): ?>
                        <p><?= htmlspecialchars($game['notitie']) ?></p>
                    <?php endif; ?>

                    <div class="acties">
                        <a class="knop" href="edit.php?id=<?= (int)$game['id'] ?>">Bewerken</a>

                        <form class="delete-form" action="delete.php" method="post"
                              onsubmit="return confirm('Weet je zeker dat je deze game wilt verwijderen?');">
                            <input type="hidden" name="id" value="<?= (int)$game['id'] ?>">
                            <button class="knop knop-gevaar" type="submit">Verwijderen</button>
                        </form>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>

            <?php if (empty($games)): ?>
                <p class="empty-state">
                    <?= $hasFilters ? 'Geen games gevonden met deze filters.' : 'Er zijn nog geen games toegevoegd.' ?>
                    <?php if (!$hasFilters): ?> <a class="knop" href="create.php">Voeg er een toe!</a><?php endif; ?>
                </p>
            <?php endif; ?>
        </div>
    </main>
    <?php include 'footer.php';?>

</body>
</html>
