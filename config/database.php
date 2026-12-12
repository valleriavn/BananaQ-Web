
<?php

$host = "172.20.10.12";
$port = "3306";
$dbname = "bananaq_bi";
$username = "bananaq_app";
$password = "BananaQ04.";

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

    error_log($e->getMessage());
    http_response_code(500);
    exit("Database connection failed.");

}
