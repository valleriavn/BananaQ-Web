<?php

define("BANANAQ_APP", true);
require_once __DIR__ . "/config/supabase.php";

$currentPage = basename($_SERVER["PHP_SELF"]);
$tables = [
    "user_sessions",
    "scans",
    "feedback"
];
$results = [];

foreach ($tables as $table) {
    $result = [
        "table" => $table,
        "success" => false,
        "record_count" => 0,
        "error" => ""
    ];

    try {
        if (!function_exists("curl_init")) {
            throw new RuntimeException("The PHP cURL extension is not enabled.");
        }

        if (SUPABASE_URL === "" || SUPABASE_KEY === "") {
            throw new RuntimeException(
                "Supabase URL or API key is not configured."
            );
        }

        $url = SUPABASE_REST_URL . "/" . rawurlencode($table);
        $curl = curl_init($url);

        if ($curl === false) {
            throw new RuntimeException("Could not initialize the Supabase request.");
        }

        $contentRange = "";
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_NOBODY => true,
            CURLOPT_HTTPHEADER => [
                "apikey: " . SUPABASE_KEY,
                "Authorization: Bearer " . SUPABASE_KEY,
                "Accept: application/json",
                "Prefer: count=exact"
            ],
            CURLOPT_HEADERFUNCTION => static function ($curl, $headerLine) use (&$contentRange) {
                if (stripos($headerLine, "Content-Range:") === 0) {
                    $contentRange = trim(
                        substr($headerLine, strlen("Content-Range:"))
                    );
                }

                return strlen($headerLine);
            },
            CURLOPT_TIMEOUT => 20
        ]);

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);

        if ($response === false) {
            throw new RuntimeException(
                "Supabase request failed: " . $curlError
            );
        }

        if ($httpCode !== 200) {
            throw new RuntimeException(
                "Supabase returned HTTP " . $httpCode . "."
            );
        }

        if (!preg_match('/\/(\d+)\s*$/', $contentRange, $matches)) {
            throw new RuntimeException(
                "Supabase did not return an exact row count."
            );
        }

        $result["success"] = true;
        $result["record_count"] = (int) $matches[1];
    } catch (Throwable $error) {
        error_log(
            "BananaQ Supabase test failed for $table: "
            . $error->getMessage()
        );
        $result["error"] = $error->getMessage();
    }

    $results[] = $result;
}

$failedChecks = count(array_filter(
    $results,
    static fn($result) => !$result["success"]
));
$allChecksSucceeded = $failedChecks === 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supabase Connection Test | BananaQ</title>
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
                    <h1 class="page-title">Supabase Connection Test</h1>
                    <p class="page-subtitle">Verify API access and count rows visible to the Supabase API key.</p>
                </div>
                <a href="test_supabase.php" class="btn-refresh text-decoration-none">
                    <i class="bi bi-arrow-clockwise"></i>
                    <span>Run tests again</span>
                </a>
            </div>

            <div class="sync-status-card <?php echo $allChecksSucceeded ? "sync-status-success" : "sync-status-failed"; ?>">
                <div class="sync-status-icon" aria-hidden="true">
                    <i class="bi <?php echo $allChecksSucceeded ? "bi-check-lg" : "bi-exclamation-lg"; ?>"></i>
                </div>
                <div class="sync-status-copy">
                    <p>Supabase API</p>
                    <h2><?php echo $allChecksSucceeded ? "All table checks passed" : "Some table checks failed"; ?></h2>
                    <span>
                        <?php
                        echo $allChecksSucceeded
                            ? "The API returned exact row counts for all three tables."
                            : $failedChecks . " of " . count($results) . " table checks need attention.";
                        ?>
                    </span>
                </div>
                <div class="sync-status-badge">
                    <i class="bi <?php echo $allChecksSucceeded ? "bi-check-circle" : "bi-x-circle"; ?>"></i>
                    <?php echo $allChecksSucceeded ? "Connected" : "Check failed"; ?>
                </div>
            </div>

            <div class="content-card sync-results-card">
                <div class="card-heading">
                    <div>
                        <h5>Table row counts</h5>
                        <p>Counts reflect rows visible to the configured Supabase API key.</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle sync-results-table">
                        <thead>
                            <tr>
                                <th>Supabase table</th>
                                <th>Total records</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $result): ?>
                                <tr>
                                    <td>
                                        <div class="sync-table-name">
                                            <i class="bi bi-table"></i>
                                            <span><?php echo htmlspecialchars($result["table"], ENT_QUOTES, "UTF-8"); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($result["success"]): ?>
                                            <span class="sync-row-status success">
                                                <?php echo number_format($result["record_count"]); ?> records
                                            </span>
                                        <?php else: ?>
                                            <span class="sync-row-status failed">
                                                <?php echo htmlspecialchars($result["error"], ENT_QUOTES, "UTF-8"); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <footer class="dashboard-footer">
                BananaQ system checks · Supabase
            </footer>
        </section>
    </main>
</div>
<script src="assets/js/script.js"></script>
</body>
</html>
