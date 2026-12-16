<?php
require_once __DIR__ . '/conn.php';

/** Handles database and upload work for the GameSpark pages. */
class GameController
{
    private PDO $db;

    public const PLATFORMS = ['pc', 'playstation', 'xbox', 'nintendo'];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getGame(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM games WHERE id = :id');
        $statement->execute(['id' => $id]);
        $game = $statement->fetch();
        if (!$game) {
            return null;
        }

        $statement = $this->db->prepare('SELECT platform FROM game_platforms WHERE game_id = :id');
        $statement->execute(['id' => $id]);
        $game['platforms'] = $statement->fetchAll(PDO::FETCH_COLUMN);
        return $game;
    }

    public function saveGame(array $data, array $platforms, ?array $upload = null, ?int $id = null): ?string
    {
        $name = trim((string)($data['game_name'] ?? ''));
        $date = trim((string)($data['release_date'] ?? ''));
        $platforms = array_values(array_unique(array_intersect($platforms, self::PLATFORMS)));
        if ($name === '') return 'Vul de game naam in.';
        if (!$platforms) return 'Kies minimaal één platform.';
        if ($date === '') return 'Vul de releasedatum in.';

        $year = (int)date('Y', strtotime($date));
        $sql = 'SELECT COUNT(*) FROM games WHERE LOWER(game_name) = LOWER(:name) AND YEAR(release_date) = :year';
        $params = ['name' => $name, 'year' => $year];
        if ($id !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $id;
        }
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        if ($statement->fetchColumn() > 0) {
            return "Deze game bestaat al met releasejaar $year. Dezelfde naam met een ander jaar mag wel.";
        }

        $oldImage = null;
        if ($id !== null) {
            $oldImage = $this->getGame($id)['afbeelding'] ?? null;
        }
        $image = $this->storeImage($upload) ?? $oldImage;

        $this->db->beginTransaction();
        try {
            $values = [
                'game_name' => $name,
                'platform' => $platforms[0],
                'genre' => $data['genre'] ?? 'action',
                'release_date' => $date,
                'rating' => max(0, min(5, (int)($data['rating'] ?? 3))),
                'status' => $data['status'] ?? 'wishlist',
                'afbeelding' => $image,
                'notitie' => trim((string)($data['notitie'] ?? '')) ?: null,
            ];

            if ($id === null) {
                $statement = $this->db->prepare('INSERT INTO games (game_name, platform, genre, release_date, rating, status, afbeelding, notitie) VALUES (:game_name, :platform, :genre, :release_date, :rating, :status, :afbeelding, :notitie)');
                $statement->execute($values);
                $id = (int)$this->db->lastInsertId();
            } else {
                $values['id'] = $id;
                $statement = $this->db->prepare('UPDATE games SET game_name=:game_name, platform=:platform, genre=:genre, release_date=:release_date, rating=:rating, status=:status, afbeelding=:afbeelding, notitie=:notitie WHERE id=:id');
                $statement->execute($values);
                $statement = $this->db->prepare('DELETE FROM game_platforms WHERE game_id = :id');
                $statement->execute(['id' => $id]);
            }

            $statement = $this->db->prepare('INSERT INTO game_platforms (game_id, platform) VALUES (:game_id, :platform)');
            foreach ($platforms as $platform) {
                $statement->execute(['game_id' => $id, 'platform' => $platform]);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }

        if ($oldImage && $image !== $oldImage) {
            $this->removeImage($oldImage);
        }
        return null;
    }

    public function deleteGame(int $id): void
    {
        $game = $this->getGame($id);
        $statement = $this->db->prepare('DELETE FROM games WHERE id = :id');
        $statement->execute(['id' => $id]);
        if ($game && $game['afbeelding']) {
            $this->removeImage($game['afbeelding']);
        }
    }

    private function storeImage(?array $upload): ?string
    {
        if (!$upload || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) return null;
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = mime_content_type($upload['tmp_name']);
        if (!isset($types[$mime])) return null;
        $directory = dirname(__DIR__) . '/public_html/uploads';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) return null;
        $filename = bin2hex(random_bytes(12)) . '.' . $types[$mime];
        return move_uploaded_file($upload['tmp_name'], $directory . '/' . $filename) ? $filename : null;
    }

    private function removeImage(string $filename): void
    {
        $path = dirname(__DIR__) . '/public_html/uploads/' . basename($filename);
        if (is_file($path)) unlink($path);
    }
}

$controller = new GameController($conn);
