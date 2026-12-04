<?php
require __DIR__ . '/../app/conn.php';

$fout = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $naam = trim($_POST['game_name']);
    $datum = trim($_POST['release_date'] ?? '');

    if ($datum === '') {
        $fout = 'Vul de releasedatum in.';
    } else {
        $jaar = (int)date('Y', strtotime($datum));

        $stmt = $conn->prepare("SELECT COUNT(*) FROM games
                                WHERE LOWER(game_name) = LOWER(:naam)
                                AND YEAR(release_date) = :jaar");
        $stmt->execute(['naam' => $naam, 'jaar' => $jaar]);

        if ($stmt->fetchColumn() > 0) {
            $fout = "Deze game bestaat al met releasejaar $jaar. Dezelfde naam met een ander jaar mag wel.";
        } else {
            $afbeelding = null;

            if (!empty($_FILES['afbeelding']['name']) && $_FILES['afbeelding']['error'] === UPLOAD_ERR_OK) {
                $toegestaan = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $mime = mime_content_type($_FILES['afbeelding']['tmp_name']);
                if (isset($toegestaan[$mime])) {
                    $afbeelding = uniqid('game_') . '.' . $toegestaan[$mime];
                    move_uploaded_file($_FILES['afbeelding']['tmp_name'], __DIR__ . '/uploads/' . $afbeelding);
                }
            }

            $stmt = $conn->prepare("INSERT INTO games (game_name, platform, genre, release_date, rating, status, afbeelding, notitie)
                                    VALUES (:game_name, :platform, :genre, :release_date, :rating, :status, :afbeelding, :notitie)");
            $stmt->execute([
                'game_name'    => $naam,
                'platform'     => $_POST['platform'],
                'genre'        => $_POST['genre'],
                'release_date' => $datum,
                'rating'       => (int)$_POST['rating'],
                'status'       => $_POST['status'],
                'afbeelding'   => $afbeelding,
                'notitie'      => trim($_POST['notitie']) ?: null,
            ]);

            header('Location: index.php');
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nieuwe Game</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php include 'header.php';?>

    <main class="main">
        <form action="" method="post" enctype="multipart/form-data">

        <?php if ($fout): ?>
            <p class="fout"><?= htmlspecialchars($fout) ?></p>
        <?php endif; ?>

        <label for="game_name">Game Naam:</label>
        <input type="text" id="game_name" name="game_name" placeholder="Game Naam" required>

        <label for="platform">Platform:</label>
        <select id="platform" name="platform">
            <option value="pc">PC</option>
            <option value="playstation">PlayStation</option>
            <option value="xbox">Xbox</option>
            <option value="nintendo">Nintendo</option>
        </select>

        <label for="genre">Genre:</label>
        <select id="genre" name="genre">
            <option value="action">Action</option>
            <option value="adventure">Adventure</option>
            <option value="rpg">RPG</option>
            <option value="strategy">Strategy</option>
            <option value="sports">Sports</option>
        </select>

        <label for="release_date">Release Datum:</label>
        <input type="date" id="release_date" name="release_date" required>

        <label for="rating">Beoordeling:</label>
        <input type="range" id="rating" name="rating" min="0" max="5" step="1">

        <label for="status">Status:</label>
        <select id="status" name="status">
            <option value="wishlist">Wishlist</option>
            <option value="inbezit">In bezit</option>
            <option value="speeltnu">Speelt nu</option>
            <option value="uitgespeeld">Uitgespeeld</option>
        </select>

        <label for="afbeelding">Afbeelding:</label>
        <input type="file" id="afbeelding" name="afbeelding" accept="image/*">

        <label for="notitie">Notitie:</label>
        <textarea id="notitie" name="notitie" rows="3" maxlength="255"
                  placeholder="Korte notitie"></textarea>

        <input type="submit" value="Toevoegen">
        </form>
    </main>

    <?php include 'footer.php';?>
</body>
