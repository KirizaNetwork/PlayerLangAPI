-- #! sqlite
-- #{ playerlang
-- #    { init
CREATE TABLE IF NOT EXISTS player_languages(
    uuid TEXT PRIMARY KEY,
    lang TEXT
);
-- #    }
-- #    { get
-- #      :uuid string
SELECT lang FROM player_languages WHERE uuid = :uuid;
-- #    }
-- #    { set
-- #      :uuid string
-- #      :lang string
INSERT OR REPLACE INTO player_languages(uuid, lang) VALUES(:uuid, :lang);
-- #    }
-- #    { delete
-- #      :uuid string
DELETE FROM player_languages WHERE uuid = :uuid;
-- #    }
-- #}
