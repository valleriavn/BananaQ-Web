<?php

define("BANANAQ_DB_TEST_MODE", true);

$currentPage = basename($_SERVER["PHP_SELF"]);
$connectionSucceeded = false;
$databaseName = "";
$errorMessage = "";

try {
    require_once __DIR__ . "/config/database.php";

    $result = $pdo->query(
        "SELECT DATABASE() AS database_name"
    )->fetch(PDO::FETCH_ASSOC);

    if (!$result || empty($result["database_name"])) {
        throw new RuntimeException("No MySQL database is selected.");
    }

    $databaseName = $result["database_name"];
    $connectionSucceeded = true;
} catch (Throwable $error) {
    error_log("BananaQ database test failed: " . $error->getMessage());
    http_response_code(500);
    $errorMessage = "Could not connect to MySQL. Check the server and database settings.";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MySQL Connection Test | BananaQ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="dashboard-wrapper">
    <?php include __DIR__ . "/includes/sidebar.php"; ?>
    <main class="main-content">
        <?php include __DIR__ . "/includes/topbar.php"; ?>
        <section class="dashboard-content">
            <div class="page-header reveal">
                <div>
                    <h1 class="page-title">MySQL Connection Test</h1>
                    <p class="page-subtitle">Check the dashboard’s connection to its MySQL database.</p>
                </div>
                <a href="test_connection.php" class="btn-refresh text-decoration-none">
                    <i class="bi bi-arrow-clockwise"></i>
                    <span>Run test again</span>
                </a>
            </div>

            <div class="sync-status-card <?php echo $connectionSucceeded ? "sync-status-success" : "sync-status-failed"; ?>">
                <div class="sync-status-icon" aria-hidden="true">
                    <i class="bi <?php echo $connectionSucceeded ? "bi-check-lg" : "bi-exclamation-lg"; ?>"></i>
                </div>
                <div class="sync-status-copy">
                    <p>MySQL connection</p>
                    <h2><?php echo $connectionSucceeded ? "Database connection successful" : "Could not connect to the database"; ?></h2>
                    <span>
                        <?php
                        echo $connectionSucceeded
                            ? "The application can connect and run a test query."
                            : htmlspecialchars($errorMessage, ENT_QUOTES, "UTF-8");
                        ?>
                    </span>
                </div>
                <div class="sync-status-badge">
                    <i class="bi <?php echo $connectionSucceeded ? "bi-check-circle" : "bi-x-circle"; ?>"></i>
                    <?php echo $connectionSucceeded ? "Connected" : "Failed"; ?>
                </div>
            </div>

            <?php if ($connectionSucceeded): ?>
                <div class="content-card">
                    <div class="card-heading">
                        <div>
                            <h5>Connection details</h5>
                            <p>Verified using a read-only database query.</p>
                        </div>
                    </div>
                    <div class="sync-table-name">
                        <i class="bi bi-database"></i>
                        <span>Connected database: <?php echo htmlspecialchars($databaseName, ENT_QUOTES, "UTF-8"); ?></span>
                    </div>
                </div>
            <?php else: ?>
                <div class="sync-error-details" role="alert">
                    <i class="bi bi-info-circle"></i>
                    <span>Confirm MySQL is running and the connection settings in config/database.php are correct.</span>
                </div>
            <?php endif; ?>

            <footer class="dashboard-footer">
                BananaQ system checks · MySQL
            </footer>
        </section>
    </main>
</div>
<script src="assets/js/script.js"></script>
</body>
</html>
