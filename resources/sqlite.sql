-- #!sqlite
-- #{ init
CREATE TABLE IF NOT EXISTS homes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    player_name TEXT NOT NULL COLLATE NOCASE,
    home_name TEXT NOT NULL COLLATE NOCASE,
    x REAL NOT NULL,
    y REAL NOT NULL,
    z REAL NOT NULL,
    world TEXT NOT NULL,
    UNIQUE (player_name, home_name)
);
-- #}
-- #{ get_player_homes
-- # :player_name string
SELECT home_name, x, y, z, world
FROM homes
WHERE player_name = :player_name
ORDER BY home_name COLLATE NOCASE;
-- #}
-- #{ create_home
-- # :player_name string
-- # :home_name string
-- # :x float
-- # :y float
-- # :z float
-- # :world string
INSERT INTO homes (player_name, home_name, x, y, z, world)
VALUES (:player_name, :home_name, :x, :y, :z, :world);
-- #}
-- #{ delete_home
-- # :player_name string
-- # :home_name string
DELETE FROM homes
WHERE player_name = :player_name AND home_name = :home_name;
-- #}
-- #{ update_home
-- # :player_name string
-- # :home_name string
-- # :x float
-- # :y float
-- # :z float
-- # :world string
UPDATE homes
SET x = :x, y = :y, z = :z, world = :world
WHERE player_name = :player_name AND home_name = :home_name;
-- #}
