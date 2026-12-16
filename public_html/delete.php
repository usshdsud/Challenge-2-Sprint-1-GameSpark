<?php
require __DIR__ . '/../app/controller.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $controller->deleteGame((int)$_POST['id']);
}

header('Location: index.php');
exit;