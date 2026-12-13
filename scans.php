<?php
require_once __DIR__ . "/config/database.php";

// Search
$search = trim($_GET["search"] ?? "");

// Filters
$disease = trim($_GET["disease"] ?? "");
$leafStatus = $_GET["leaf_status"] ?? "";
$scanDate = $_GET["date"] ?? "";
$dateFilterError = "";
$scanDateLabel = "";

// Pagination
$recordsPerPage = 10;
$page = max(1, (int) ($_GET["page"] ?? 1));
$offset = ($page - 1) * $recordsPerPage;

// Build query conditions
$conditions = [];
$params = [];

if ($search !== "") {
    $conditions[] = "(scan_id LIKE :search OR predicted_disease LIKE :search)";
    $params["search"] = "%$search%";
}

if ($disease !== "") {
    $conditions[] = "predicted_disease = :disease";
    $params["disease"] = $disease;
}

if ($leafStatus === "banana") {
    $conditions[] = "is_banana_leaf = 1";
} elseif ($leafStatus === "not_banana") {
    $conditions[] = "is_banana_leaf = 0";
}

if ($scanDate !== "") {
    if (
        !is_string($scanDate)
        || !preg_match("/^\d{4}-\d{2}-\d{2}$/", $scanDate)
        || !checkdate((int) substr($scanDate, 5, 2), (int) substr($scanDate, 8, 2), (int) substr($scanDate, 0, 4))
    ) {
        $dateFilterError = "The selected scan date is invalid.";
        $conditions[] = "1 = 0";
        $scanDate = "";
    } else {
        $dateStart = DateTimeImmutable::createFromFormat("!Y-m-d", $scanDate);
        $dateEnd = $dateStart->modify("+1 day");
        $conditions[] = "scanned_at >= :date_start AND scanned_at < :date_end";
        $params["date_start"] = $dateStart->format("Y-m-d");
        $params["date_end"] = $dateEnd->format("Y-m-d");
        $scanDateLabel = $dateStart->format("F j, Y");
    }
}

$whereSQL = count($conditions) > 0
    ? "WHERE " . implode(" AND ", $conditions)
    : "";

// Summary counts
$totalScans = (int) $pdo->query("
    SELECT COUNT(*) FROM scans
")->fetchColumn();

$bananaScans = (int) $pdo->query("
    SELECT COUNT(*) FROM scans WHERE is_banana_leaf = 1
")->fetchColumn();

// Disease options
$diseaseOptions = $pdo->query("
    SELECT DISTINCT predicted_disease
    FROM scans
    WHERE predicted_disease IS NOT NULL
    ORDER BY predicted_disease
")->fetchAll(PDO::FETCH_COLUMN);

// Total filtered records
$countQuery = $pdo->prepare("
    SELECT COUNT(*) FROM scans $whereSQL
");
$countQuery->execute($params);
$totalRecords = (int) $countQuery->fetchColumn();

$totalPages = max(1, (int) ceil($totalRecords / $recordsPerPage));

// Prevent requesting a page beyond the available range
$page = min($page, $totalPages);
$offset = ($page - 1) * $recordsPerPage;

// Retrieve records
$sql = "
    SELECT
        scan_id,
        owner_id,
        session_id,
        image_path,
        predicted_disease,
        confidence_score,
        is_banana_leaf,
        scanned_at
    FROM scans
    $whereSQL
    ORDER BY scanned_at DESC
    LIMIT $recordsPerPage OFFSET $offset
";

$scanQuery = $pdo->prepare($sql);
$scanQuery->execute($params);
$scans = $scanQuery->fetchAll();

// Preserve filters when changing pages
$queryString = http_build_query([
    "search" => $search,
    "disease" => $disease,
    "leaf_status" => $leafStatus,
    "date" => $scanDate,
]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BananaQ BI | Scan Records</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
          rel="stylesheet">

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
                <h5>Scan Overview</h5>
                <p>Summary of recorded banana leaf scans.</p>
            </div>

            <!-- Summary Cards (2 columns) -->
            <div class="row g-3 mb-4">

                <div class="col-12 col-md-6">
                    <div class="summary-card">
                        <div class="summary-icon green">
                            <i class="bi bi-camera"></i>
                        </div>
                        <p>Total Scans</p>
                        <h3><?php echo number_format($totalScans); ?></h3>
                        <small>All recorded scans</small>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="summary-card">
                        <div class="summary-icon orange">
                            <i class="bi bi-leaf"></i>
                        </div>
                        <p>Banana Leaf Scans</p>
                        <h3><?php echo number_format($bananaScans); ?></h3>
                        <small>Recognized banana leaves</small>
                    </div>
                </div>

            </div>

            <!-- Scan Records -->
            <div class="content-card">

                <div class="card-heading">
                    <div>
                        <h5><?php echo $scanDateLabel !== "" ? "Scans on " . htmlspecialchars($scanDateLabel, ENT_QUOTES, "UTF-8") : "All Scan Records"; ?></h5>
                        <p>
                            Showing <?php echo number_format($totalRecords); ?>
                            matching records.
                        </p>
                    </div>
                </div>

                <?php if ($dateFilterError !== ""): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo htmlspecialchars($dateFilterError, ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endif; ?>

                <!-- Search and Filters -->
                <form method="GET" action="scans.php" class="row g-2 mb-4">
                    <?php if ($scanDate !== ""): ?>
                        <input type="hidden" name="date" value="<?php echo htmlspecialchars($scanDate, ENT_QUOTES, "UTF-8"); ?>">
                    <?php endif; ?>

                    <div class="col-12 col-lg-4">
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search scan ID or disease..."
                            value="<?php echo htmlspecialchars($search); ?>"
                        >
                    </div>

                    <div class="col-12 col-md-6 col-lg-3">
                        <select name="disease" class="form-select">
                            <option value="">All Diseases</option>

                            <?php foreach ($diseaseOptions as $option): ?>
                                <option
                                    value="<?php echo htmlspecialchars($option); ?>"
                                    <?php echo $disease === $option ? "selected" : ""; ?>
                                >
                                    <?php echo htmlspecialchars($option); ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-12 col-md-6 col-lg-3">
                        <select name="leaf_status" class="form-select">
                            <option value="">All Image Types</option>
                            <option value="banana"
                                <?php echo $leafStatus === "banana" ? "selected" : ""; ?>>
                                Banana Leaf
                            </option>
                            <option value="not_banana"
                                <?php echo $leafStatus === "not_banana" ? "selected" : ""; ?>>
                                Non-Banana Leaf
                            </option>
                        </select>
                    </div>

                    <div class="col-6 col-lg-1">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>

                    <div class="col-6 col-lg-1">
                        <a href="scans.php" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>

                </form>

                <!-- Records Table -->
                <div class="table-responsive">

                    <table class="table align-middle text-nowrap">

                        <thead>
                            <tr>
                                <th>Scan ID</th>
                                <th>Owner ID</th>
                                <th>Session ID</th>
                                <th>Image Path</th>
                                <th>Predicted Disease</th>
                                <th>Confidence Score</th>
                                <th>Is Banana Leaf</th>
                                <th>Scanned At</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($scans) > 0): ?>

                            <?php foreach ($scans as $scan): ?>

                                <tr>
                                    <td>
                                        <span class="text-muted">
                                            <?php echo htmlspecialchars($scan["scan_id"]); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($scan["owner_id"] ?? "N/A"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($scan["session_id"] ?? "N/A"); ?>
                                    </td>

                                    <td>
                                        <span class="d-inline-block text-truncate" style="max-width: 180px;" title="<?php echo htmlspecialchars($scan["image_path"] ?? ""); ?>">
                                            <?php echo htmlspecialchars($scan["image_path"] ?? "N/A"); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(
                                            $scan["predicted_disease"] ?? "Not classified"
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo $scan["confidence_score"] !== null
                                            ? number_format(
                                                $scan["confidence_score"] * 100,
                                                2
                                            ) . "%"
                                            : "N/A";
                                        ?>
                                    </td>

                                    <td>
                                        <?php if ($scan["is_banana_leaf"]): ?>
                                            <span class="badge bg-success-subtle text-success">
                                                Yes (Banana Leaf)
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary">
                                                No
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(
                                            date(
                                                "M d, Y h:i A",
                                                strtotime($scan["scanned_at"])
                                            )
                                        ); ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    No scan records found.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>
                    </table>

                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>

                    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-3">

                        <small class="text-muted">
                            Page <?php echo $page; ?> of <?php echo $totalPages; ?>
                        </small>

                        <nav aria-label="Scan records pagination">

                            <ul class="pagination pagination-sm mb-0">

                                <li class="page-item <?php echo $page <= 1 ? "disabled" : ""; ?>">
                                    <a class="page-link"
                                       href="?<?php echo htmlspecialchars($queryString); ?>&page=<?php echo $page - 1; ?>">
                                        Previous
                                    </a>
                                </li>

                                <li class="page-item <?php echo $page >= $totalPages ? "disabled" : ""; ?>">
                                    <a class="page-link"
                                       href="?<?php echo htmlspecialchars($queryString); ?>&page=<?php echo $page + 1; ?>">
                                        Next
                                    </a>
                                </li>

                            </ul>

                        </nav>

                    </div>

                <?php endif; ?>

            </div>

            <footer class="dashboard-footer">
            </footer>

        </section>

    </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

<script src="assets/js/script.js"></script>
</body>
</html>