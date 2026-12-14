
<?php

$host = "127.0.0.1";
$port = "3306";
$dbname = "bananaq_bi";
$username = "bananaq_bi_app";
$password = "BananaQ0201.";

try {

    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {

    if (defined("BANANAQ_DB_TEST_MODE") && BANANAQ_DB_TEST_MODE) {
        throw $e;
    }

    error_log($e->getMessage());
    http_response_code(500);
    exit("Database connection failed.");

}
