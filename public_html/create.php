<?php
require __DIR__ . '/../app/controller.php';

$fout = '';
$platforms = ['pc' => 'PC', 'playstation' => 'PlayStation', 'xbox' => 'Xbox', 'nintendo' => 'Nintendo'];
$selectedPlatforms = $_POST['platforms'] ?? [];
if (!is_array($selectedPlatforms)) $selectedPlatforms = [];
$selectedPlatforms = array_values(array_unique(array_intersect($selectedPlatforms, array_keys($platforms))));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fout = $controller->saveGame($_POST, $selectedPlatforms, $_FILES['afbeelding'] ?? null);
    if ($fout === null) {
        header('Location: index.php');
        exit;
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

        <fieldset class="platform-options">
            <legend>Platformen (kies er één of meer):</legend>
            <?php foreach ($platforms as $waarde => $naam): ?>
                <label>
                    <input type="checkbox" name="platforms[]" value="<?= htmlspecialchars($waarde) ?>" <?= in_array($waarde, $selectedPlatforms, true) ? 'checked' : '' ?>>
                    <?= htmlspecialchars($naam) ?>
                </label>
            <?php endforeach; ?>
        </fieldset>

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
