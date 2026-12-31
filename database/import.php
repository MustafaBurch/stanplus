<?php
// Imports stanplus.sql into an empty database. The Dockerfile runs it before every server start,
// so the first deployment creates the tables; later ones find them and change nothing.

if (php_sapi_name() !== 'cli') {
    exit("Run this file from the terminal.\n");   // never from the browser
}

require_once __DIR__ . '/../backend/dao/BaseDao.php';

$db = BaseDao::connection();

// stanplus.sql starts with DROP TABLE, so it must never run on a database that already has tables
$tables = $db->query("SHOW TABLES")->fetchAll();
if (count($tables) > 0) {
    echo "The database already has tables, nothing to import.\n";
    exit(0);
}

$db->exec(file_get_contents(__DIR__ . '/stanplus.sql'));

// exec() only reports an error in the first statement, so check that the last table has its rows
$favorites = $db->query("SELECT COUNT(*) AS total FROM favorites")->fetch()["total"];
if ($favorites == 0) {
    echo "The import of stanplus.sql is not complete.\n";
    exit(1);
}
echo "stanplus.sql imported.\n";
