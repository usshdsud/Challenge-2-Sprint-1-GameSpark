USE gamespark;

CREATE TABLE IF NOT EXISTS game_platforms (
    game_id INT UNSIGNED NOT NULL,
    platform ENUM('pc','playstation','xbox','nintendo') NOT NULL,
    PRIMARY KEY (game_id, platform),
    CONSTRAINT fk_game_platforms_game FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE
);

INSERT IGNORE INTO game_platforms (game_id, platform)
SELECT id, platform FROM games;
