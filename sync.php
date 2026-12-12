
<?php

define("BANANAQ_APP", true);

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/supabase.php";

set_time_limit(0);
date_default_timezone_set("UTC");

// Allow synchronization only from the local computer.
$allowedAddresses = ["127.0.0.1", "::1"];

if (
    !isset($_SERVER["REMOTE_ADDR"]) ||
    !in_array($_SERVER["REMOTE_ADDR"], $allowedAddresses, true)
) {
    http_response_code(403);
    exit("Access denied.");
}

$batchSize = 500;

// Convert Supabase timestamps to UTC for MySQL DATETIME(6).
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

// Convert PostgreSQL Boolean values to MySQL 1 or 0.
function convertBoolean($value)
{
    if (is_bool($value)) {
        return $value ? 1 : 0;
    }

    return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
}

// Retrieve one batch of records from Supabase.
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

// Convert values before inserting them into MySQL.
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

// Insert new records or update existing records.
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

// Synchronize one complete table in batches.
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

// Define the tables and their synchronization order.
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

try {

    // Create synchronization history before starting the transaction.
    $historyStmt = $pdo->prepare(
        "INSERT INTO sync_history
         (started_at, sync_status)
         VALUES (?, 'Running')"
    );

    $historyStmt->execute([$startedAt]);

    $syncId = $pdo->lastInsertId();

    // Start transaction for all three data tables.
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

    // Save all synchronized records together.
    $pdo->commit();

    // Update synchronization history.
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

    echo "<h2>BananaQ Synchronization Successful!</h2>";

    echo "<p>All available records were processed.</p>";

    echo "<table border='1' cellpadding='8'>";
    echo "<tr><th>Table</th><th>Records Processed</th></tr>";

    foreach ($results as $table => $count) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($table) . "</td>";
        echo "<td>" . $count . "</td>";
        echo "</tr>";
    }

    echo "</table>";

    echo "<p>Synchronization ID: "
        . htmlspecialchars((string) $syncId)
        . "</p>";

    echo "<p>Status: Success</p>";

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("BananaQ Sync Error: " . $e->getMessage());

    // Save the failed synchronization in the history table.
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

    echo "<h2>Synchronization Failed</h2>";
    echo "<p>An error occurred. Check the PHP error log for details.</p>";
}

?>
