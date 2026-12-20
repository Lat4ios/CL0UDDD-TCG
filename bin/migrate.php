<?php
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/Database.php';

use App\Database;

$db = Database::connection();
$db->exec("CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) PRIMARY KEY, applied_at TIMESTAMPTZ NOT NULL DEFAULT now())");
$version = '001_initial_schema';
$check = $db->prepare('SELECT 1 FROM schema_migrations WHERE version = ?');
$check->execute([$version]);
if (!$check->fetchColumn()) {
    $sql = file_get_contents(__DIR__ . '/../database/schema.sql');
    if ($sql === false) throw new RuntimeException('Could not read database/schema.sql');
    $db->beginTransaction();
    try {
        $db->exec($sql);
        $insert = $db->prepare('INSERT INTO schema_migrations(version) VALUES (?)');
        $insert->execute([$version]);
        $db->commit();
        echo "Applied migration: {$version}\n";
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
} else {
    echo "Database schema is up to date.\n";
}
