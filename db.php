<?php
require_once __DIR__ . '/config.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('sqlite:' . __DIR__ . '/leads.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("CREATE TABLE IF NOT EXISTS leads (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        type TEXT DEFAULT '',
        phone TEXT DEFAULT '',
        address TEXT DEFAULT '',
        website_status TEXT DEFAULT '',
        status TEXT DEFAULT 'new',
        notes TEXT DEFAULT '',
        pitch TEXT DEFAULT '',
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(name, phone)
    )");
    // Purane database ko naye columns ke saath upgrade karo
    $have = array_column($pdo->query("PRAGMA table_info(leads)")->fetchAll(), 'name');
    foreach (['source_id' => "TEXT", 'rating' => "REAL", 'reviews' => "INTEGER DEFAULT 0", 'maps_url' => "TEXT DEFAULT ''"] as $col => $def) {
        if (!in_array($col, $have, true)) $pdo->exec("ALTER TABLE leads ADD COLUMN $col $def");
    }
    $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_leads_source ON leads(source_id)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS meta (k TEXT PRIMARY KEY, v TEXT)");
    return $pdo;
}

function meta_get(string $k): string {
    $s = db()->prepare("SELECT v FROM meta WHERE k = ?");
    $s->execute([$k]);
    return (string)($s->fetchColumn() ?: '');
}

function meta_set(string $k, string $v): void {
    db()->prepare("INSERT INTO meta (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v")->execute([$k, $v]);
}
