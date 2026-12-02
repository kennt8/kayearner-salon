<?php
// Database connection using PDO (XAMPP defaults: user "root", empty password)
$host    = 'localhost';
$dbname  = 'kayearner_salon';
$dbuser  = 'root';
$dbpass  = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // throw exceptions on SQL errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // rows come back as arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
];

try {
    $pdo = new PDO($dsn, $dbuser, $dbpass, $options);
} catch (PDOException $ex) {
    error_log('DB connection failed: ' . $ex->getMessage());
    exit('Cannot connect to the database. Is MySQL running in XAMPP?');
}

// Helper: run a query and return a single value (e.g. a COUNT)
function scalar(PDO $pdo, string $sql, array $params = [])
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}
