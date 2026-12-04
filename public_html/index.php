<?php
require __DIR__ . '/../app/conn.php';

$games = $conn->query("SELECT * FROM games ORDER BY created_at DESC")->fetchAll();

$platforms = ['pc' => 'PC', 'playstation' => 'PlayStation', 'xbox' => 'Xbox', 'nintendo' => 'Nintendo'];
$genres   = ['action' => 'Action', 'adventure' => 'Adventure', 'rpg' => 'RPG', 'strategy' => 'Strategy', 'sports' => 'Sports'];
$statussen = ['wishlist' => 'Wishlist', 'inbezit' => 'In bezit', 'speeltnu' => 'Speelt nu', 'uitgespeeld' => 'Uitgespeeld'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameSpark</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'header.php';?>

    <main class="main main-lijst">
        <h1>Welkom bij mijn games</h1>
        <p>Hier zijn de games die ik heb gespeeld of nog wil spelen.</p>

        <div class="grid">
            <?php foreach ($games as $game): ?>
            <article class="card">
                <?php if ($game['afbeelding']): ?>
                    <img src="uploads/<?= htmlspecialchars($game['afbeelding']); ?>"
                         alt="<?= htmlspecialchars($game['game_name']) ?>">
                <?php endif; ?>

                <div class="card-body">
                    <h2><?= htmlspecialchars($game['game_name']); ?></h2>

                    <p class="meta">
                        <?= htmlspecialchars($platforms[$game['platform']] ?? $game['platform']) ?>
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
                <p>Er zijn nog geen games toegevoegd. <a class="knop" href="create.php">Voeg er een toe!</a></p>
            <?php endif; ?>
        </div>
    </main>
    <?php include 'footer.php';?>

</body>
</html>
