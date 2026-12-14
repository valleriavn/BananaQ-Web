
<?php

define("BANANAQ_APP", true);

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/supabase.php";

session_start();

set_time_limit(0);
date_default_timezone_set("UTC");

$runSync = ($_SERVER["REQUEST_METHOD"] ?? "") === "POST"
    && ($_POST["action"] ?? "") === "sync";

if (empty($_SESSION["sync_csrf_token"])) {
    $_SESSION["sync_csrf_token"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["sync_csrf_token"];

if ($runSync) {
    $allowedAddresses = ["127.0.0.1", "::1"];

    if (
        !isset($_SERVER["REMOTE_ADDR"]) ||
        !in_array($_SERVER["REMOTE_ADDR"], $allowedAddresses, true)
    ) {
        http_response_code(403);
        exit("Access denied.");
    }

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($csrfToken, $_POST["csrf_token"])
    ) {
        http_response_code(403);
        exit("Invalid synchronization request.");
    }
}

$batchSize = 500;

function convertTimestamp($value)
{
    if ($value === null || $value === "") {
        return null;
    }

    $date = new DateTimeImmutable($value);

    return $date
        ->setTimezone(new DateTimeZone("UTC"))
        ->format("Y-m-d H:i:s.u");
}

function convertBoolean($value)
{
    if (is_bool($value)) {
        return $value ? 1 : 0;
    }

    return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
}

function fetchSupabaseBatch($table, $primaryKey, $offset, $limit)
{
    $query = http_build_query([
        "select" => "*",
        "order" => $primaryKey . ".asc",
        "limit" => $limit,
        "offset" => $offset
    ]);

    $url = SUPABASE_REST_URL . "/" . $table . "?" . $query;

    $curl = curl_init($url);

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "apikey: " . SUPABASE_KEY,
            "Authorization: Bearer " . SUPABASE_KEY,
            "Accept: application/json"
        ],
        CURLOPT_TIMEOUT => 60
    ]);

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);

    if ($response === false) {
        throw new Exception(
            "Supabase connection failed for $table: " . $error
        );
    }

    if ($httpCode !== 200) {
        throw new Exception(
            "Supabase returned HTTP $httpCode for $table: " . $response
        );
    }

    $records = json_decode($response, true);

    if (!is_array($records)) {
        throw new Exception("Invalid response received from $table.");
    }

    return $records;
}

function prepareRecord($table, $record)
{
    $timestampColumns = [
        "started_at",
        "last_active_at",
        "ended_at",
        "scanned_at",
        "submitted_at"
    ];

    foreach ($timestampColumns as $column) {
        if (array_key_exists($column, $record)) {
            $record[$column] = convertTimestamp($record[$column]);
        }
    }

    if ($table === "user_sessions") {
        $record["is_active"] = convertBoolean(
            $record["is_active"]
        );
    }

    if ($table === "scans") {
        $record["is_banana_leaf"] = convertBoolean(
            $record["is_banana_leaf"]
        );

        if ($record["confidence_score"] !== null) {
            $record["confidence_score"] =
                (float) $record["confidence_score"];
        }
    }

    return $record;
}

function upsertBatch($pdo, $table, $columns, $records)
{
    if (empty($records)) {
        return 0;
    }

    $columnNames = implode(
        ", ",
        array_map(fn($column) => "`$column`", $columns)
    );

    $placeholders = implode(
        ", ",
        array_fill(0, count($columns), "?")
    );

    $primaryKeys = [
        "user_sessions" => "session_id",
        "scans" => "scan_id",
        "feedback" => "feedback_id"
    ];

    $primaryKey = $primaryKeys[$table];

    $updates = [];

    foreach ($columns as $column) {
        if ($column !== $primaryKey) {
            $updates[] = "`$column` = incoming.`$column`";
        }
    }

    $sql = "INSERT INTO `$table` ($columnNames)
            VALUES ($placeholders) AS incoming
            ON DUPLICATE KEY UPDATE "
            . implode(", ", $updates);

    $stmt = $pdo->prepare($sql);

    foreach ($records as $record) {
        $record = prepareRecord($table, $record);

        $values = [];

        foreach ($columns as $column) {
            if (!array_key_exists($column, $record)) {
                throw new Exception(
                    "Missing column $column in $table record."
                );
            }

            $values[] = $record[$column];
        }

        $stmt->execute($values);
    }

    return count($records);
}

function synchronizeTable(
    $pdo,
    $table,
    $primaryKey,
    $columns,
    $batchSize
) {
    $offset = 0;
    $processed = 0;

    while (true) {
        $records = fetchSupabaseBatch(
            $table,
            $primaryKey,
            $offset,
            $batchSize
        );

        $batchCount = count($records);

        if ($batchCount === 0) {
            break;
        }

        $processed += upsertBatch(
            $pdo,
            $table,
            $columns,
            $records
        );

        $offset += $batchCount;

        if ($batchCount < $batchSize) {
            break;
        }
    }

    return $processed;
}

$tables = [
    "user_sessions" => [
        "primary_key" => "session_id",
        "columns" => [
            "session_id",
            "owner_id",
            "started_at",
            "last_active_at",
            "ended_at",
            "is_active"
        ]
    ],

    "scans" => [
        "primary_key" => "scan_id",
        "columns" => [
            "scan_id",
            "owner_id",
            "session_id",
            "image_path",
            "predicted_disease",
            "confidence_score",
            "is_banana_leaf",
            "scanned_at"
        ]
    ],

    "feedback" => [
        "primary_key" => "feedback_id",
        "columns" => [
            "feedback_id",
            "owner_id",
            "scan_id",
            "accuracy_rating",
            "comments",
            "submitted_at"
        ]
    ]
];

$startedAt = gmdate("Y-m-d H:i:s.u");

$results = [
    "user_sessions" => 0,
    "scans" => 0,
    "feedback" => 0
];

$syncId = null;
$syncStatus = $runSync ? "Failed" : "Ready";
$syncError = "";

if ($runSync) {
    try {

        $historyStmt = $pdo->prepare(
            "INSERT INTO sync_history
             (started_at, sync_status)
             VALUES (?, 'Running')"
        );

        $historyStmt->execute([$startedAt]);

        $syncId = $pdo->lastInsertId();

        $pdo->beginTransaction();

        foreach ($tables as $table => $settings) {

            $results[$table] = synchronizeTable(
                $pdo,
                $table,
                $settings["primary_key"],
                $settings["columns"],
                $batchSize
            );
        }

        $pdo->commit();

        $historyUpdate = $pdo->prepare(
            "UPDATE sync_history
             SET completed_at = ?,
                 sessions_processed = ?,
                 scans_processed = ?,
                 feedback_processed = ?,
                 sync_status = 'Success',
                 error_message = NULL
             WHERE sync_id = ?"
        );

        $historyUpdate->execute([
            gmdate("Y-m-d H:i:s.u"),
            $results["user_sessions"],
            $results["scans"],
            $results["feedback"],
            $syncId
        ]);
        $syncStatus = "Success";

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log("BananaQ Sync Error: " . $e->getMessage());

        if ($syncId !== null) {
            try {
                $failedUpdate = $pdo->prepare(
                    "UPDATE sync_history
                     SET completed_at = ?,
                         sessions_processed = ?,
                         scans_processed = ?,
                         feedback_processed = ?,
                         sync_status = 'Failed',
                         error_message = ?
                     WHERE sync_id = ?"
                );

                $failedUpdate->execute([
                    gmdate("Y-m-d H:i:s.u"),
                    $results["user_sessions"],
                    $results["scans"],
                    $results["feedback"],
                    substr($e->getMessage(), 0, 5000),
                    $syncId
                ]);

            } catch (Throwable $historyError) {
                error_log(
                    "Sync history update failed: "
                    . $historyError->getMessage()
                );
            }
        }

        http_response_code(500);
        $syncStatus = "Failed";
        $syncError = $e->getMessage();
    }
}

if ($runSync) {
    $_SESSION["sync_result"] = [
        "status" => $syncStatus,
        "error" => $syncError,
        "sync_id" => $syncId,
        "results" => $results
    ];
    header("Location: sync.php", true, 303);
    exit;
}

$lastSyncResult = null;
if (isset($_SESSION["sync_result"])) {
    $lastSyncResult = $_SESSION["sync_result"];
    unset($_SESSION["sync_result"]);
}

$syncAttempted = $lastSyncResult !== null;
if ($syncAttempted) {
    $syncStatus = $lastSyncResult["status"];
    $syncError = $lastSyncResult["error"];
    $syncId = $lastSyncResult["sync_id"];
    $results = $lastSyncResult["results"];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Synchronization | BananaQ</title>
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
                    <h1 class="page-title">Data Sync</h1>
                    <p class="page-subtitle">Manually sync Supabase records to the MySQL dashboard.</p>
                </div>
                <form method="post" onsubmit="const button = this.querySelector('button[type=submit]'); button.disabled = true; button.querySelector('span').textContent = 'Syncing...';">
                    <input type="hidden" name="action" value="sync">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
                    <button type="submit" class="btn-refresh">
                        <i class="bi bi-arrow-repeat"></i>
                        <span><?php echo $syncAttempted ? "Run sync again" : "Start sync"; ?></span>
                    </button>
                </form>
            </div>

            <div class="sync-status-card sync-status-<?php echo strtolower($syncStatus); ?>">
                <div class="sync-status-icon" aria-hidden="true">
                    <i class="bi <?php echo $syncStatus === "Success" ? "bi-check-lg" : ($syncStatus === "Ready" ? "bi-arrow-repeat" : "bi-exclamation-lg"); ?>"></i>
                </div>
                <div class="sync-status-copy">
                    <p><?php echo $syncStatus === "Ready" ? "Manual synchronization" : "Synchronization " . strtolower($syncStatus); ?></p>
                    <h2><?php echo $syncStatus === "Success" ? "BananaQ data is up to date" : ($syncStatus === "Ready" ? "Ready when you are" : "The sync could not be completed"); ?></h2>
                    <?php if ($syncStatus === "Success"): ?>
                        <span>All available records were processed successfully.</span>
                    <?php elseif ($syncStatus === "Ready"): ?>
                        <span>Sync only runs when you select “Start sync”. Opening this page does not change any data.</span>
                    <?php else: ?>
                        <span>No changes were committed. Check the PHP error log for details.</span>
                    <?php endif; ?>
                </div>
                <div class="sync-status-badge">
                    <i class="bi <?php echo $syncStatus === "Success" ? "bi-check-circle" : ($syncStatus === "Ready" ? "bi-hourglass-split" : "bi-x-circle"); ?>"></i>
                    <?php echo htmlspecialchars($syncStatus); ?>
                </div>
            </div>

            <?php if ($syncAttempted): ?>
            <div class="content-card sync-results-card">
                <div class="card-heading">
                    <div>
                        <h5>Synchronization results</h5>
                        <p>Records processed during synchronization ID <?php echo htmlspecialchars((string) $syncId); ?>.</p>
                    </div>
                    <span class="sync-run-id">Run #<?php echo htmlspecialchars((string) $syncId); ?></span>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle sync-results-table">
                        <thead>
                            <tr>
                                <th>Data source</th>
                                <th>Records processed</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $tableLabels = [
                                "user_sessions" => "User sessions",
                                "scans" => "Scan records",
                                "feedback" => "Feedback"
                            ];
                            foreach ($results as $table => $count):
                            ?>
                                <tr>
                                    <td>
                                        <div class="sync-table-name">
                                            <i class="bi <?php echo $table === "user_sessions" ? "bi-people" : ($table === "scans" ? "bi-qr-code-scan" : "bi-chat-left-text"); ?>"></i>
                                            <span><?php echo htmlspecialchars($tableLabels[$table]); ?></span>
                                        </div>
                                    </td>
                                    <td><strong><?php echo number_format($count); ?></strong></td>
                                    <td>
                                        <span class="sync-row-status <?php echo $syncStatus === "Success" ? "success" : "failed"; ?>">
                                            <?php echo $syncStatus === "Success" ? "Synced" : "Incomplete"; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($syncStatus === "Failed" && $syncError !== ""): ?>
                <div class="sync-error-details" role="alert">
                    <i class="bi bi-info-circle"></i>
                    <span>Synchronization error: <?php echo htmlspecialchars(substr($syncError, 0, 500), ENT_QUOTES, "UTF-8"); ?></span>
                </div>
            <?php endif; ?>
            <?php endif; ?>

            <footer class="dashboard-footer">
                BananaQ synchronization service · Local database backup
            </footer>
        </section>
    </main>
</div>
<script src="assets/js/script.js"></script>
</body>
</html>
