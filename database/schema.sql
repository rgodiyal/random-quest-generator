CREATE TABLE IF NOT EXISTS quest_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    player_id TEXT NOT NULL,
    quest_signature TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE (player_id, quest_signature)
);

CREATE TABLE IF NOT EXISTS player_quests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    player_id TEXT NOT NULL,
    quest_signature TEXT NOT NULL,

    action TEXT NOT NULL,
    target TEXT NOT NULL,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    location TEXT NOT NULL,
    destination TEXT NOT NULL,

    reward_type TEXT NOT NULL,
    reward_amount INTEGER NOT NULL CHECK (reward_amount > 0),

    status TEXT NOT NULL CHECK (
        status IN ('new', 'active', 'completed', 'dropped')
    ),

    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE (player_id, quest_signature)
);

CREATE INDEX IF NOT EXISTS idx_player_quests_player_status
ON player_quests (player_id, status);