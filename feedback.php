<?php
require_once __DIR__ . "/config/database.php";

// Search
$search = trim($_GET["search"] ?? "");

// Rating filter
$rating = trim($_GET["rating"] ?? "");
$feedbackDate = $_GET["date"] ?? "";
$dateFilterError = "";
$feedbackDateLabel = "";

$allowedRatings = [
    "Very Accurate",
    "Accurate",
    "Not Sure",
    "Inaccurate",
    "Very Inaccurate"
];

if (!in_array($rating, $allowedRatings, true)) {
    $rating = "";
}

// Pagination
$recordsPerPage = 10;
$page = max(1, (int) ($_GET["page"] ?? 1));

// Summary counts
$totalFeedback = (int) $pdo->query("
    SELECT COUNT(*) FROM feedback
")->fetchColumn();

$positiveFeedback = (int) $pdo->query("
    SELECT COUNT(*)
    FROM feedback
    WHERE accuracy_rating IN ('Very Accurate', 'Accurate')
")->fetchColumn();

$negativeFeedback = (int) $pdo->query("
    SELECT COUNT(*)
    FROM feedback
    WHERE accuracy_rating IN ('Inaccurate', 'Very Inaccurate')
")->fetchColumn();

// Build search and filter conditions
$conditions = [];
$params = [];

if ($search !== "") {
    $conditions[] = "(
        feedback_id LIKE :feedback_search
        OR scan_id LIKE :scan_search
    )";

    $params["feedback_search"] = "%$search%";
    $params["scan_search"] = "%$search%";
}

if ($rating !== "") {
    $conditions[] = "accuracy_rating = :rating";
    $params["rating"] = $rating;
}

if ($feedbackDate !== "") {
    if (
        !is_string($feedbackDate)
        || !preg_match("/^\d{4}-\d{2}-\d{2}$/", $feedbackDate)
        || !checkdate((int) substr($feedbackDate, 5, 2), (int) substr($feedbackDate, 8, 2), (int) substr($feedbackDate, 0, 4))
    ) {
        $dateFilterError = "The selected feedback date is invalid.";
        $conditions[] = "1 = 0";
        $feedbackDate = "";
    } else {
        $dateStart = DateTimeImmutable::createFromFormat("!Y-m-d", $feedbackDate);
        $dateEnd = $dateStart->modify("+1 day");
        $conditions[] = "submitted_at >= :date_start AND submitted_at < :date_end";
        $params["date_start"] = $dateStart->format("Y-m-d");
        $params["date_end"] = $dateEnd->format("Y-m-d");
        $feedbackDateLabel = $dateStart->format("F j, Y");
    }
}

$whereSQL = count($conditions) > 0
    ? "WHERE " . implode(" AND ", $conditions)
    : "";

// Count filtered records
$countQuery = $pdo->prepare("
    SELECT COUNT(*)
    FROM feedback
    $whereSQL
");

$countQuery->execute($params);
$totalRecords = (int) $countQuery->fetchColumn();

$totalPages = max(1, (int) ceil($totalRecords / $recordsPerPage));

$page = min($page, $totalPages);
$offset = ($page - 1) * $recordsPerPage;

// Retrieve feedback records
$sql = "
    SELECT
        feedback_id,
        scan_id,
        owner_id,
        accuracy_rating,
        comments,
        submitted_at
    FROM feedback
    $whereSQL
    ORDER BY submitted_at DESC
    LIMIT $recordsPerPage OFFSET $offset
";

$feedbackQuery = $pdo->prepare($sql);
$feedbackQuery->execute($params);
$feedbackRecords = $feedbackQuery->fetchAll();

// Preserve filters when navigating pages
$queryString = http_build_query([
    "search" => $search,
    "rating" => $rating,
    "date" => $feedbackDate,
]);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BananaQ BI | Feedback</title>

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
                <h5>Feedback Overview</h5>
                <p>Summary of user feedback and accuracy ratings.</p>
            </div>

            <!-- Summary Cards -->
            <div class="row g-3 mb-4">

                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="summary-card">
                        <div class="summary-icon green">
                            <i class="bi bi-chat-square-text"></i>
                        </div>
                        <p>Total Feedback</p>
                        <h3><?php echo number_format($totalFeedback); ?></h3>
                        <small>All submitted feedback</small>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="summary-card">
                        <div class="summary-icon blue">
                            <i class="bi bi-hand-thumbs-up"></i>
                        </div>
                        <p>Positive Ratings</p>
                        <h3><?php echo number_format($positiveFeedback); ?></h3>
                        <small>Accurate and very accurate</small>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="summary-card">
                        <div class="summary-icon orange">
                            <i class="bi bi-hand-thumbs-down"></i>
                        </div>
                        <p>Negative Ratings</p>
                        <h3><?php echo number_format($negativeFeedback); ?></h3>
                        <small>Inaccurate and very inaccurate</small>
                    </div>
                </div>

            </div>

            <!-- Feedback Records -->
            <div class="content-card">

                <div class="card-heading">
                    <div>
                        <h5><?php echo $feedbackDateLabel !== "" ? "Feedback on " . htmlspecialchars($feedbackDateLabel, ENT_QUOTES, "UTF-8") : "Feedback Records"; ?></h5>
                        <p>
                            Showing <?php echo number_format($totalRecords); ?>
                            matching feedback records.
                        </p>
                    </div>
                </div>

                <?php if ($dateFilterError !== ""): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo htmlspecialchars($dateFilterError, ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endif; ?>

                <!-- Search and Filters -->
                <form method="GET" action="feedback.php" class="row g-2 mb-4">
                    <?php if ($feedbackDate !== ""): ?>
                        <input type="hidden" name="date" value="<?php echo htmlspecialchars($feedbackDate, ENT_QUOTES, "UTF-8"); ?>">
                    <?php endif; ?>

                    <div class="col-12 col-lg-5">
                        <input
                            type="search"
                            name="search"
                            class="form-control"
                            placeholder="Search feedback ID or scan ID..."
                            value="<?php echo htmlspecialchars($search); ?>"
                        >
                    </div>

                    <div class="col-12 col-md-8 col-lg-4">
                        <select name="rating" class="form-select">

                            <option value="">All Accuracy Ratings</option>

                            <?php foreach ($allowedRatings as $option): ?>

                                <option
                                    value="<?php echo htmlspecialchars($option); ?>"
                                    <?php echo $rating === $option ? "selected" : ""; ?>
                                >
                                    <?php echo htmlspecialchars($option); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-6 col-md-2 col-lg-1">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>

                    <div class="col-6 col-md-2 col-lg-2">
                        <a href="feedback.php" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>
                            Reset
                        </a>
                    </div>

                </form>

                <!-- Feedback Table -->
                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead>
                            <tr>
                                <th>Feedback ID</th>
                                <th>Scan ID</th>
                                <th>Owner ID</th>
                                <th>Accuracy Rating</th>
                                <th>Comments</th>
                                <th>Submitted At</th>
                                <th>Manage</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($feedbackRecords) > 0): ?>

                            <?php foreach ($feedbackRecords as $feedback): ?>

                                <tr>

                                    <td>
                                        <span class="text-muted">
                                            <?php echo htmlspecialchars(
                                                substr($feedback["feedback_id"], 0, 8)
                                            ); ?>...
                                        </span>
                                    </td>

                                    <td>
                                        <span class="text-muted">
                                            <?php echo htmlspecialchars(
                                                substr($feedback["scan_id"], 0, 8)
                                            ); ?>...
                                        </span>
                                    </td>

                                    <td>
                                        <span class="text-muted">
                                            <?php echo htmlspecialchars(
                                                $feedback["owner_id"] ?? "N/A"
                                            ); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php
                                        $ratingValue = $feedback["accuracy_rating"];

                                        if (in_array(
                                            $ratingValue,
                                            ["Very Accurate", "Accurate"],
                                            true
                                        )) {
                                            $badgeClass = "bg-success-subtle text-success";
                                        } elseif (in_array(
                                            $ratingValue,
                                            ["Inaccurate", "Very Inaccurate"],
                                            true
                                        )) {
                                            $badgeClass = "bg-danger-subtle text-danger";
                                        } else {
                                            $badgeClass = "bg-secondary-subtle text-secondary";
                                        }
                                        ?>

                                        <span class="badge <?php echo $badgeClass; ?>">
                                            <?php echo htmlspecialchars($ratingValue); ?>
                                        </span>
                                    </td>

                                    <td style="min-width: 200px; max-width: 350px;">
                                        <?php
                                        echo $feedback["comments"] !== ""
                                            ? nl2br(htmlspecialchars($feedback["comments"]))
                                            : '<span class="text-muted">No comment</span>';
                                        ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(
                                            date(
                                                "M d, Y h:i A",
                                                strtotime($feedback["submitted_at"])
                                            )
                                        ); ?>
                                    </td>

                                    <td>
                                        <a class="btn btn-sm btn-outline-success" href="data.php?type=feedback&amp;edit=<?php echo urlencode($feedback["feedback_id"]); ?>#editor" aria-label="Edit feedback">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    No feedback records found.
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

                        <nav aria-label="Feedback pagination">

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