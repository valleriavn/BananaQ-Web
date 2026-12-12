
<?php
require_once __DIR__ . "/config/database.php";

// Total scans
$totalScans = $pdo->query("
    SELECT COUNT(*) FROM scans
")->fetchColumn();

// Total sessions
$totalSessions = $pdo->query("
    SELECT COUNT(*) FROM user_sessions
")->fetchColumn();

// Total feedback
$totalFeedback = $pdo->query("
    SELECT COUNT(*) FROM feedback
")->fetchColumn();

// Average confidence
$averageConfidence = $pdo->query("
    SELECT AVG(confidence_score)
    FROM scans
    WHERE is_banana_leaf = TRUE
")->fetchColumn();

$averageConfidence = $averageConfidence !== null
    ? number_format($averageConfidence * 100, 2)
    : "0.00";

// Disease distribution
$diseaseQuery = $pdo->query("
    SELECT predicted_disease, COUNT(*) AS total
    FROM scans
    WHERE is_banana_leaf = TRUE
      AND predicted_disease IS NOT NULL
    GROUP BY predicted_disease
    ORDER BY total DESC
");

$diseaseData = $diseaseQuery->fetchAll();

$diseaseLabels = array_column($diseaseData, "predicted_disease");
$diseaseCounts = array_map("intval", array_column($diseaseData, "total"));

// Recent scans
$recentScans = $pdo->query("
    SELECT scan_id, predicted_disease, confidence_score, scanned_at
    FROM scans
    ORDER BY scanned_at DESC
    LIMIT 5
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BananaQ BI | Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="dashboard-wrapper">

    <!-- Sidebar -->
    <?php include __DIR__ . "/includes/sidebar.php"; ?>

    <!-- Main Content -->
    <main class="main-content">

        <header class="topbar">
            <div>
                <h4 class="mb-1">Dashboard</h4>
                <p class="text-muted mb-0">
                    Welcome to BananaQ Business Intelligence.
                </p>
            </div>

            <div class="topbar-date">
                <i class="bi bi-calendar3"></i>
                <?php echo date("F d, Y"); ?>
            </div>
        </header>

        <section class="dashboard-content">

            <div class="section-heading">
                <h5>Overview</h5>
                <p>Summary of BananaQ application records.</p>
            </div>

            <!-- Summary Cards -->
            <div class="row g-3 mb-4">

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="summary-card">
                        <div class="summary-icon green">
                            <i class="bi bi-camera"></i>
                        </div>
                        <p>Total Scans</p>
                        <h3><?php echo number_format($totalScans); ?></h3>
                        <small>Recorded leaf scans</small>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="summary-card">
                        <div class="summary-icon orange">
                            <i class="bi bi-people"></i>
                        </div>
                        <p>Total Sessions</p>
                        <h3><?php echo number_format($totalSessions); ?></h3>
                        <small>Application sessions</small>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="summary-card">
                        <div class="summary-icon blue">
                            <i class="bi bi-chat-square-text"></i>
                        </div>
                        <p>Total Feedback</p>
                        <h3><?php echo number_format($totalFeedback); ?></h3>
                        <small>Submitted feedback records</small>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="summary-card">
                        <div class="summary-icon purple">
                            <i class="bi bi-bullseye"></i>
                        </div>
                        <p>Average Confidence</p>
                        <h3><?php echo $averageConfidence; ?>%</h3>
                        <small>Across banana leaf predictions</small>
                    </div>
                </div>

            </div>

            <!-- Charts -->
            <div class="row g-3 mb-4">

                <div class="col-12 col-lg-7">
                    <div class="content-card h-100">
                        <div class="card-heading">
                            <div>
                                <h5>Disease Distribution</h5>
                                <p>Number of recorded predictions per disease.</p>
                            </div>
                        </div>

                        <div class="chart-container">
                            <canvas id="diseaseChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="content-card h-100">
                        <div class="card-heading">
                            <div>
                                <h5>Scan Summary</h5>
                                <p>Distribution of recorded scans.</p>
                            </div>
                        </div>

                        <div class="chart-container">
                            <canvas id="scanChart"></canvas>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Recent Scans -->
            <div class="content-card">

                <div class="card-heading">
                    <div>
                        <h5>Recent Scan Records</h5>
                        <p>Latest five recorded scans.</p>
                    </div>

                    <a href="scans.php" class="btn btn-outline-success btn-sm">
                        View All
                    </a>
                </div>

                <div class="table-responsive">

                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Scan ID</th>
                                <th>Predicted Disease</th>
                                <th>Confidence</th>
                                <th>Date Scanned</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if (count($recentScans) > 0): ?>

                            <?php foreach ($recentScans as $scan): ?>
                                <tr>
                                    <td>
                                        <span class="text-muted">
                                            <?php echo htmlspecialchars(
                                                substr($scan["scan_id"], 0, 8)
                                            ); ?>...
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
                                        <?php echo htmlspecialchars(
                                            date("M d, Y h:i A", strtotime($scan["scanned_at"]))
                                        ); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    No scan records available yet.
                                </td>
                            </tr>

                        <?php endif; ?>
                        </tbody>
                    </table>

                </div>
            </div>

            <footer class="dashboard-footer">
                BananaQ Business Intelligence &copy; <?php echo date("Y"); ?>
            </footer>

        </section>

    </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const diseaseLabels = <?php echo json_encode($diseaseLabels); ?>;
const diseaseCounts = <?php echo json_encode($diseaseCounts); ?>;

const totalScans = <?php echo (int) $totalScans; ?>;
const totalSessions = <?php echo (int) $totalSessions; ?>;
const totalFeedback = <?php echo (int) $totalFeedback; ?>;

new Chart(document.getElementById("diseaseChart"), {
    type: "bar",
    data: {
        labels: diseaseLabels,
        datasets: [{
            label: "Number of Scans",
            data: diseaseCounts,
            backgroundColor: "#78A978",
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { precision: 0 }
            }
        }
    }
});

new Chart(document.getElementById("scanChart"), {
    type: "doughnut",
    data: {
        labels: ["Scans", "Sessions", "Feedback"],
        datasets: [{
            data: [totalScans, totalSessions, totalFeedback],
            backgroundColor: ["#78A978", "#E9A45B", "#7A9FC5"],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: "bottom"
            }
        }
    }
});
</script>

</body>
</html>
