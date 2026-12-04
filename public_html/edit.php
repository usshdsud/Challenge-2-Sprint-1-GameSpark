<?php
require __DIR__ . '/../app/conn.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM games WHERE id = :id");
$stmt->execute(['id' => $id]);
$game = $stmt->fetch();

if (!$game) {
    header('Location: index.php');
    exit;
}

$fout = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datum = trim($_POST['release_date'] ?? '');

    if ($datum === '') {
        $fout = 'Vul de releasedatum in.';
    } else {
        $afbeelding = $game['afbeelding'];

        if (!empty($_FILES['afbeelding']['name']) && $_FILES['afbeelding']['error'] === UPLOAD_ERR_OK) {
            $toegestaan = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = mime_content_type($_FILES['afbeelding']['tmp_name']);

            if (isset($toegestaan[$mime])) {
                $nieuw = uniqid('game_') . '.' . $toegestaan[$mime];
                move_uploaded_file($_FILES['afbeelding']['tmp_name'], __DIR__ . '/uploads/' . $nieuw);

                if ($afbeelding) {
                    @unlink(__DIR__ . '/uploads/' . basename($afbeelding));
                }
                $afbeelding = $nieuw;
            }
        }

        $stmt = $conn->prepare("UPDATE games SET
                                    game_name = :game_name,
                                    platform = :platform,
                                    genre = :genre,
                                    release_date = :release_date,
                                    rating = :rating,
                                    status = :status,
                                    afbeelding = :afbeelding,
                                    notitie = :notitie
                                WHERE id = :id");
        $stmt->execute([
            'game_name'    => trim($_POST['game_name']),
            'platform'     => $_POST['platform'],
            'genre'        => $_POST['genre'],
            'release_date' => $datum,
            'rating'       => (int)$_POST['rating'],
            'status'       => $_POST['status'],
            'afbeelding'   => $afbeelding,
            'notitie'      => trim($_POST['notitie']) ?: null,
            'id'           => $id,
        ]);

        header('Location: index.php');
        exit;
    }
}

$platforms = ['pc' => 'PC', 'playstation' => 'PlayStation', 'xbox' => 'Xbox', 'nintendo' => 'Nintendo'];
$genres    = ['action' => 'Action', 'adventure' => 'Adventure', 'rpg' => 'RPG', 'strategy' => 'Strategy', 'sports' => 'Sports'];
$statussen = ['wishlist' => 'Wishlist', 'inbezit' => 'In bezit', 'speeltnu' => 'Speelt nu', 'uitgespeeld' => 'Uitgespeeld'];
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game bewerken</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php include 'header.php';?>

    <main class="main">
        <form action="" method="post" enctype="multipart/form-data">

        <label for="game_name">Game Naam:</label>
        <input type="text" id="game_name" name="game_name" required
               value="<?= htmlspecialchars($game['game_name']) ?>">

        <label for="platform">Platform:</label>
        <select id="platform" name="platform">
            <?php foreach ($platforms as $waarde => $naam): ?>
                <option value="<?= $waarde ?>" <?= $game['platform'] === $waarde ? 'selected' : '' ?>><?= $naam ?></option>
            <?php endforeach; ?>
        </select>

        <label for="genre">Genre:</label>
        <select id="genre" name="genre">
            <?php foreach ($genres as $waarde => $naam): ?>
                <option value="<?= $waarde ?>" <?= $game['genre'] === $waarde ? 'selected' : '' ?>><?= $naam ?></option>
            <?php endforeach; ?>
        </select>

        <label for="release_date">Release Datum:</label>
        <?php if ($fout): ?>
            <p class="fout"><?= htmlspecialchars($fout) ?></p>
        <?php endif; ?>
        <input type="date" id="release_date" name="release_date"
               value="<?= htmlspecialchars($game['release_date'] ?? '') ?>" required>

        <label for="rating">Beoordeling:</label>
        <input type="range" id="rating" name="rating" min="0" max="5" step="1"
               value="<?= (int)$game['rating'] ?>">

        <label for="status">Status:</label>
        <select id="status" name="status">
            <?php foreach ($statussen as $waarde => $naam): ?>
                <option value="<?= $waarde ?>" <?= $game['status'] === $waarde ? 'selected' : '' ?>><?= $naam ?></option>
            <?php endforeach; ?>
        </select>

        <label for="afbeelding">Nieuwe afbeelding (optioneel):</label>
        <input type="file" id="afbeelding" name="afbeelding" accept="image/*">

        <label for="notitie">Notitie / review:</label>
        <textarea id="notitie" name="notitie" rows="3" maxlength="255"
                  placeholder="Korte notitie"><?= htmlspecialchars($game['notitie'] ?? '') ?></textarea>

        <input type="submit" value="Opslaan">
        </form>
    </main>

    <?php include 'footer.php';?>
</body>
</html>
