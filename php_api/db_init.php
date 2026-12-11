<?php

$db = require __DIR__ . '/db.php';
$schemaFile = __DIR__ . '/database/schema/' . $db->driver() . '.sql';
$schema = file_get_contents($schemaFile);

if ($schema === false) {
    throw new RuntimeException('Unable to read database schema: ' . $schemaFile);
}

foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
    $db->exec($statement);
}

echo "OK\n";