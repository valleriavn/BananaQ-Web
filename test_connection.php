
<?php

require_once __DIR__ . "/config/database.php";

try {

    $stmt = $pdo->query("SELECT DATABASE() AS database_name");

    $result = $stmt->fetch();

    echo "<h2>BananaQ BI Database Connection Successful!</h2>";

    echo "<p>Connected Database: "
        . htmlspecialchars($result['database_name'])
        . "</p>";

    echo "<p>Application User: bananaq_bi_app</p>";

} catch (PDOException $e) {

    echo "Database test failed.";

}
