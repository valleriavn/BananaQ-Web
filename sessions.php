<?php
require_once __DIR__ . "/config/database.php";

// Search and filter
$search = trim($_GET["search"] ?? "");
$status = $_GET["status"] ?? "";

// Pagination
$recordsPerPage = 10;
$page = max(1, (int) ($_GET["page"] ?? 1));

// Build conditions
$conditions = [];
$params = [];

if ($search !== "") {
    $conditions[] = "(
        us.session_id LIKE :search
        OR us.owner_id LIKE :search
    )";

    $params["search"] = "%$search%";
}

if ($status === "active") {
    $conditions[] = "us.is_active = 1";
} elseif ($status === "ended") {
    $conditions[] = "us.is_active = 0";
}

$whereSQL = count($conditions) > 0
    ? "WHERE " . implode(" AND ", $conditions)
    : "";

// Summary counts (independent of search and filters)
$totalSessions = (int) $pdo->query("
    SELECT COUNT(*) FROM user_sessions
")->fetchColumn();

$activeSessions = (int) $pdo->query("
    SELECT COUNT(*) FROM user_sessions WHERE is_active = 1
")->fetchColumn();

$endedSessions = $totalSessions - $activeSessions;

// Count filtered records
$countQuery = $pdo->prepare("
    SELECT COUNT(*)
    FROM user_sessions us
    $whereSQL
");

$countQuery->execute($params);
$totalRecords = (int) $countQuery->fetchColumn();

$totalPages = max(1, (int) ceil($totalRecords / $recordsPerPage));

$page = min($page, $totalPages);
$offset = ($page - 1) * $recordsPerPage;

// Fetch session records with associated scan counts
$sql = "
    SELECT
        us.session_id,
        us.owner_id,
        us.started_at,
        us.last_active_at,
        us.ended_at,
        us.is_active,
        (
            SELECT COUNT(*)
            FROM scans s
            WHERE TRIM(s.session_id) = TRIM(us.session_id)
               OR (
                   (s.session_id IS NULL OR TRIM(s.session_id) = '')
                   AND us.owner_id IS NOT NULL
                   AND TRIM(us.owner_id) <> ''
                   AND TRIM(s.owner_id) = TRIM(us.owner_id)
               )
        ) AS total_scans
    FROM user_sessions us
    $whereSQL
    ORDER BY us.started_at DESC
    LIMIT $recordsPerPage OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sessions = $stmt->fetchAll();

// Preserve filters when navigating pages
$queryString = http_build_query([
    "search" => $search,
    "status" => $status
]);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BananaQ BI | User Sessions</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link rel="icon" type="image/png" href="assets/img/logo.png"><link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="dashboard-wrapper">

    <!-- Sidebar -->
    <?php include __DIR__ . "/includes/sidebar.php"; ?>

    <!-- Main Content -->
    <main class="main-content">

        <?php include __DIR__ . "/includes/topbar.php"; ?>

        <section class="dashboard-content">

            <div class="section-heading">
                <h5>Session Overview</h5>
                <p>Summary of recorded BananaQ application sessions.</p>
            </div>

            <!-- Summary Cards -->
            <div class="row g-3 mb-4">

                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="summary-card">
                        <div class="summary-icon green">
                            <i class="bi bi-people"></i>
                        </div>
                        <p>Total Sessions</p>
                        <h3><?php echo number_format($totalSessions); ?></h3>
                        <small>All recorded sessions</small>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="summary-card">
                        <div class="summary-icon blue">
                            <i class="bi bi-activity"></i>
                        </div>
                        <p>Active Sessions</p>
                        <h3><?php echo number_format($activeSessions); ?></h3>
                        <small>Sessions marked active</small>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="summary-card">
                        <div class="summary-icon orange">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <p>Ended Sessions</p>
                        <h3><?php echo number_format($endedSessions); ?></h3>
                        <small>Sessions marked inactive</small>
                    </div>
                </div>

            </div>

            <!-- Session Records -->
            <div class="content-card">

                <div class="card-heading">
                    <div>
                        <h5>Session Records</h5>
                        <p>
                            Showing <?php echo number_format($totalRecords); ?>
                            matching sessions.
                        </p>
                    </div>
                </div>

                <!-- Search and Filters -->
                <form method="GET" action="sessions.php" class="row g-2 mb-4">

                    <div class="col-12 col-lg-5">
                        <input
                            type="search"
                            name="search"
                            class="form-control"
                            placeholder="Search session ID or owner ID..."
                            value="<?php echo htmlspecialchars($search); ?>"
                        >
                    </div>

                    <div class="col-12 col-md-6 col-lg-4">
                        <select name="status" class="form-select">
                            <option value="">All Session Statuses</option>

                            <option value="active"
                                <?php echo $status === "active" ? "selected" : ""; ?>>
                                Active
                            </option>

                            <option value="ended"
                                <?php echo $status === "ended" ? "selected" : ""; ?>>
                                Ended
                            </option>
                        </select>
                    </div>

                    <div class="col-6 col-lg-1">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>

                    <div class="col-6 col-lg-2">
                        <a href="sessions.php" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>
                            Reset
                        </a>
                    </div>

                </form>

                <!-- Records Table -->
                <div class="table-responsive">

                    <table class="table align-middle text-nowrap">

                        <thead>
                            <tr>
                                <th>Session ID</th>
                                <th>Owner ID</th>
                                <th>Started At</th>
                                <th>Last Active</th>
                                <th>Ended At</th>
                                <th>Total Scans</th>
                                <th>Is Active</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($sessions) > 0): ?>

                            <?php foreach ($sessions as $session): ?>

                                <tr>

                                    <td>
                                        <span class="text-muted">
                                            <?php echo htmlspecialchars(
                                                substr($session["session_id"], 0, 8)
                                            ); ?>...
                                        </span>
                                    </td>

                                    <td>
                                        <?php
                                        echo $session["owner_id"]
                                            ? htmlspecialchars(substr($session["owner_id"], 0, 8)) . "..."
                                            : "Anonymous";
                                        ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(
                                            date(
                                                "M d, Y h:i A",
                                                strtotime($session["started_at"])
                                            )
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(
                                            date(
                                                "M d, Y h:i A",
                                                strtotime($session["last_active_at"])
                                            )
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php echo $session["ended_at"]
                                            ? htmlspecialchars(
                                                date(
                                                    "M d, Y h:i A",
                                                    strtotime($session["ended_at"])
                                                )
                                            )
                                            : "—"; ?>
                                    </td>

                                    <td>
                                        <?php echo number_format(
                                            (int) $session["total_scans"]
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php if ($session["is_active"]): ?>
                                            <span class="badge bg-success-subtle text-success">
                                                Yes (1)
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary">
                                                No (0)
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($session["is_active"]): ?>
                                            <span class="badge bg-success-subtle text-success">
                                                Active
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary">
                                                Ended
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    No user sessions found.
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

                        <nav aria-label="Session records pagination">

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
                BananaQ Business Intelligence &copy; <?php echo date("Y"); ?>
            </footer>

        </section>

    </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

<script src="assets/js/script.js"></script>
</body>
</html>