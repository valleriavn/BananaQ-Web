<?php

define("BANANAQ_APP", true);

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/supabase.php";

$tables = [
    "scans" => ["label" => "Scan records", "id" => "scan_id"],
    "feedback" => ["label" => "Feedback", "id" => "feedback_id"],
    "user_sessions" => ["label" => "User sessions", "id" => "session_id"]
];

$type = $_GET["type"] ?? "scans";
if (!isset($tables[$type])) {
    $type = "scans";
}

$idColumn = $tables[$type]["id"];
$notice = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $id = $_POST["id"] ?? "";

    try {
        if ($action === "delete") {
            if (!is_string($id) || $id === "") {
                throw new Exception("A valid record ID is required.");
            }

            deleteSupabaseRecord($type, $idColumn, $id);

            try {
                $deleteStatement = $pdo->prepare(
                    "DELETE FROM `$type` WHERE `$idColumn` = ?"
                );
                $deleteStatement->execute([$id]);

                if ($deleteStatement->rowCount() === 0) {
                    throw new Exception("The MySQL record was not found.");
                }
            } catch (Throwable $mysqlError) {
                throw new Exception(
                    "The record was deleted from Supabase, but MySQL could "
                    . "not delete its copy: "
                    . $mysqlError->getMessage(),
                    0,
                    $mysqlError
                );
            }

            header(
                "Location: data.php?type=" . urlencode($type) . "&done=deleted"
            );
            exit;
        }

        if ($action === "save" && $type === "scans") {
            $disease = trim($_POST["predicted_disease"] ?? "");
            $isBanana = isset($_POST["is_banana_leaf"]) ? 1 : 0;
            $confidence = trim($_POST["confidence_score"] ?? "");

            if (
                $isBanana &&
                (
                    $disease === "" ||
                    $confidence === "" ||
                    !is_numeric($confidence) ||
                    $confidence < 0 ||
                    $confidence > 1
                )
            ) {
                throw new Exception(
                    "Banana leaf records need a disease and confidence from 0 to 1."
                );
            }

            if (!$isBanana) {
                $disease = null;
                $confidence = null;
            }

            $statement = $pdo->prepare(
                "UPDATE scans
                 SET predicted_disease = ?,
                     confidence_score = ?,
                     is_banana_leaf = ?
                 WHERE scan_id = ?"
            );
            $statement->execute([
                $disease,
                $confidence === "" ? null : $confidence,
                $isBanana,
                $id
            ]);
        } elseif ($action === "save" && $type === "feedback") {
            $allowedRatings = [
                "Very Accurate",
                "Accurate",
                "Not Sure",
                "Inaccurate",
                "Very Inaccurate"
            ];
            $rating = $_POST["accuracy_rating"] ?? "";

            if (!in_array($rating, $allowedRatings, true)) {
                throw new Exception("Choose a valid accuracy rating.");
            }

            $statement = $pdo->prepare(
                "UPDATE feedback
                 SET accuracy_rating = ?, comments = ?
                 WHERE feedback_id = ?"
            );
            $statement->execute([
                $rating,
                substr(trim($_POST["comments"] ?? ""), 0, 2000),
                $id
            ]);
        } elseif ($action === "save" && $type === "user_sessions") {
            $active = isset($_POST["is_active"]) ? 1 : 0;
            $statement = $pdo->prepare(
                "UPDATE user_sessions SET is_active = ? WHERE session_id = ?"
            );
            $statement->execute([$active, $id]);
        } elseif ($action !== "save") {
            throw new Exception("Unsupported data management action.");
        }

        header(
            "Location: data.php?type=" . urlencode($type) . "&done=saved"
        );
        exit;
    } catch (Throwable $error) {
        $notice = $error->getMessage();
    }
}

$edit = null;
if (isset($_GET["edit"])) {
    $statement = $pdo->prepare(
        "SELECT * FROM `$type` WHERE `$idColumn` = ?"
    );
    $statement->execute([$_GET["edit"]]);
    $edit = $statement->fetch();
}

$columns = $type === "scans"
    ? "scan_id, predicted_disease, confidence_score, is_banana_leaf, scanned_at"
    : (
        $type === "feedback"
            ? "feedback_id, accuracy_rating, comments, submitted_at"
            : "session_id, owner_id, started_at, last_active_at, is_active"
    );

$orderColumn = $type === "scans"
    ? "scanned_at"
    : ($type === "feedback" ? "submitted_at" : "started_at");

$rows = $pdo->query(
    "SELECT $columns FROM `$type` ORDER BY `$orderColumn` DESC LIMIT 100"
)->fetchAll();

function deleteSupabaseRecord($table, $primaryKey, $id)
{
    $query = http_build_query([
        $primaryKey => "eq." . $id
    ]);
    $url = SUPABASE_REST_URL . "/" . rawurlencode($table) . "?" . $query;
    $curl = curl_init($url);

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => "DELETE",
        CURLOPT_HTTPHEADER => [
            "apikey: " . SUPABASE_KEY,
            "Authorization: Bearer " . SUPABASE_KEY,
            "Accept: application/json",
            "Prefer: return=representation"
        ],
        CURLOPT_TIMEOUT => 60
    ]);

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);

    if ($response === false) {
        throw new Exception(
            "Supabase delete request failed: " . $curlError
        );
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        $errorPayload = json_decode($response, true);
        $apiMessage = is_array($errorPayload)
            ? ($errorPayload["message"] ?? "")
            : "";
        $message = "Supabase rejected the delete request (HTTP $httpCode).";

        if (is_string($apiMessage) && $apiMessage !== "") {
            $message .= " " . $apiMessage;
        }

        throw new Exception($message);
    }

    $deletedRecords = json_decode($response, true);
    if (!is_array($deletedRecords) || count($deletedRecords) === 0) {
        throw new Exception(
            "Supabase did not confirm deletion. The record may not exist "
            . "or the API does not have permission to delete it."
        );
    }
}

?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Management | BananaQ</title>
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
            <div class="section-heading">
                <h5>Records</h5>
                <p>Deletes apply to Supabase and the local MySQL dashboard copy. Up to 100 latest records are shown.</p>
            </div>

            <?php if (isset($_GET["done"])): ?>
                <div class="alert alert-success rounded-4">
                    Record <?php echo htmlspecialchars($_GET["done"]); ?> successfully.
                </div>
            <?php endif; ?>

            <?php if ($notice !== ""): ?>
                <div class="alert alert-danger rounded-4" role="alert">
                    <?php echo htmlspecialchars($notice, ENT_QUOTES, "UTF-8"); ?>
                </div>
            <?php endif; ?>

            <div class="content-card">
                <div class="data-tabs">
                    <?php foreach ($tables as $key => $meta): ?>
                        <a
                            class="<?php echo $key === $type ? "selected" : ""; ?>"
                            href="data.php?type=<?php echo urlencode($key); ?>"
                        >
                            <?php echo htmlspecialchars($meta["label"]); ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Record</th>
                                <?php if ($type === "scans"): ?>
                                    <th>Prediction</th>
                                    <th>Confidence</th>
                                    <th>Leaf</th>
                                    <th>Date</th>
                                <?php elseif ($type === "feedback"): ?>
                                    <th>Rating</th>
                                    <th>Comment</th>
                                    <th>Submitted</th>
                                <?php else: ?>
                                    <th>Owner</th>
                                    <th>Started</th>
                                    <th>Last active</th>
                                    <th>Status</th>
                                <?php endif; ?>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <td>
                                        <code><?php echo htmlspecialchars(substr($row[$idColumn], 0, 12)); ?>…</code>
                                    </td>
                                    <?php if ($type === "scans"): ?>
                                        <td><?php echo htmlspecialchars($row["predicted_disease"] ?? "Not classified"); ?></td>
                                        <td>
                                            <?php
                                            echo $row["confidence_score"] === null
                                                ? "—"
                                                : number_format($row["confidence_score"] * 100, 1) . "%";
                                            ?>
                                        </td>
                                        <td><?php echo $row["is_banana_leaf"] ? "Banana" : "Other"; ?></td>
                                        <td><?php echo htmlspecialchars($row["scanned_at"]); ?></td>
                                    <?php elseif ($type === "feedback"): ?>
                                        <td><?php echo htmlspecialchars($row["accuracy_rating"]); ?></td>
                                        <td class="comment-cell">
                                            <?php echo htmlspecialchars($row["comments"] ?: "No comment"); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row["submitted_at"]); ?></td>
                                    <?php else: ?>
                                        <td><?php echo htmlspecialchars($row["owner_id"] ?? "—"); ?></td>
                                        <td><?php echo htmlspecialchars($row["started_at"]); ?></td>
                                        <td><?php echo htmlspecialchars($row["last_active_at"]); ?></td>
                                        <td><?php echo $row["is_active"] ? "Active" : "Ended"; ?></td>
                                    <?php endif; ?>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <a
                                                class="btn btn-sm btn-outline-success"
                                                href="data.php?type=<?php echo urlencode($type); ?>&edit=<?php echo urlencode($row[$idColumn]); ?>#editor"
                                                aria-label="Edit record"
                                            >
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form
                                                method="post"
                                                onsubmit="return confirm('Delete this record? Related records may also be removed.');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?php echo htmlspecialchars($row[$idColumn], ENT_QUOTES, "UTF-8"); ?>"
                                                >
                                                <input type="hidden" name="action" value="delete">
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-outline-danger"
                                                    aria-label="Delete record"
                                                >
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (!$rows): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        No records yet.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($edit): ?>
                <div class="content-card mt-4" id="editor">
                    <div class="card-heading">
                        <div>
                            <h5>Edit <?php echo htmlspecialchars(rtrim($tables[$type]["label"], "s")); ?></h5>
                            <p>Record <?php echo htmlspecialchars(substr($edit[$idColumn], 0, 16)); ?>…</p>
                        </div>
                        <a href="data.php?type=<?php echo urlencode($type); ?>" class="btn btn-light">Close</a>
                    </div>

                    <form method="post">
                        <input
                            type="hidden"
                            name="id"
                            value="<?php echo htmlspecialchars($edit[$idColumn], ENT_QUOTES, "UTF-8"); ?>"
                        >
                        <input type="hidden" name="action" value="save">

                        <?php if ($type === "scans"): ?>
                            <label class="form-check mb-3">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="is_banana_leaf"
                                    <?php echo $edit["is_banana_leaf"] ? "checked" : ""; ?>
                                >
                                <span class="form-check-label">Recognized as banana leaf</span>
                            </label>
                            <label class="form-label">Predicted disease</label>
                            <input
                                class="form-control mb-3"
                                name="predicted_disease"
                                value="<?php echo htmlspecialchars($edit["predicted_disease"] ?? "", ENT_QUOTES, "UTF-8"); ?>"
                                placeholder="e.g. Black Sigatoka"
                            >
                            <label class="form-label">Confidence (0–1)</label>
                            <input
                                class="form-control mb-3"
                                type="number"
                                step="0.001"
                                min="0"
                                max="1"
                                name="confidence_score"
                                value="<?php echo htmlspecialchars($edit["confidence_score"] ?? "", ENT_QUOTES, "UTF-8"); ?>"
                            >
                        <?php elseif ($type === "feedback"): ?>
                            <label class="form-label">Accuracy rating</label>
                            <select class="form-select mb-3" name="accuracy_rating">
                                <?php foreach (["Very Accurate", "Accurate", "Not Sure", "Inaccurate", "Very Inaccurate"] as $rating): ?>
                                    <option <?php echo $edit["accuracy_rating"] === $rating ? "selected" : ""; ?>>
                                        <?php echo htmlspecialchars($rating); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label class="form-label">Comments</label>
                            <textarea
                                class="form-control mb-3"
                                rows="4"
                                maxlength="2000"
                                name="comments"
                            ><?php echo htmlspecialchars($edit["comments"], ENT_QUOTES, "UTF-8"); ?></textarea>
                        <?php else: ?>
                            <label class="form-check mb-3">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="is_active"
                                    <?php echo $edit["is_active"] ? "checked" : ""; ?>
                                >
                                <span class="form-check-label">Session is active</span>
                            </label>
                        <?php endif; ?>

                        <button class="btn btn-success px-4">Save changes</button>
                    </form>
                </div>
            <?php endif; ?>

            <footer class="dashboard-footer">
                Handle records with care. Deleting a session or scan may remove linked records.
            </footer>
        </section>
    </main>
</div>
<script src="assets/js/script.js"></script>
</body>
</html>
