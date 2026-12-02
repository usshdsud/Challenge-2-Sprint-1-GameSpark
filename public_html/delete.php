<?php
require __DIR__ . '/../app/conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = (int)$_POST['id'];

    $stmt = $conn->prepare("SELECT afbeelding FROM games WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $game = $stmt->fetch();

    $stmt = $conn->prepare("DELETE FROM games WHERE id = :id");
    $stmt->execute(['id' => $id]);

    if ($game && $game['afbeelding']) {
        @unlink(__DIR__ . '/uploads/' . basename($game['afbeelding']));
    }
}

header('Location: index.php');
exit;