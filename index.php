<?php
require_once __DIR__ . "/config/database.php";

// Total scans
$totalScans = (int) $pdo->query("
    SELECT COUNT(*) FROM scans
")->fetchColumn();

// Total sessions
$totalSessions = (int) $pdo->query("
    SELECT COUNT(*) FROM user_sessions
")->fetchColumn();

// Total feedback
$totalFeedback = (int) $pdo->query("
    SELECT COUNT(*) FROM feedback
")->fetchColumn();

// Average confidence
$avgConfRaw = $pdo->query("
    SELECT AVG(confidence_score)
    FROM scans
    WHERE is_banana_leaf = TRUE
")->fetchColumn();

$averageConfidence = $avgConfRaw !== null
    ? number_format((float) $avgConfRaw * 100, 1)
    : "0.0";

$firstActivityMonth = new DateTimeImmutable("2026-10-01");
$lastActivityMonth = new DateTimeImmutable("2026-12-01");
$defaultMonth = $firstActivityMonth->format("Y-m");
$normalizeMonth = static function ($value) use ($firstActivityMonth, $lastActivityMonth, $defaultMonth): string {
    if (!is_string($value) || !preg_match("/^\d{4}-(0[1-9]|1[0-2])$/", $value)) {
        return $defaultMonth;
    }
    $month = DateTimeImmutable::createFromFormat("!Y-m-d", "$value-01");
    return $month < $firstActivityMonth || $month > $lastActivityMonth
        ? $defaultMonth
        : $value;
};

$selectedScansMonth = $normalizeMonth($_GET["scans_month"] ?? $defaultMonth);
$selectedFeedbackMonth = $normalizeMonth($_GET["feedback_month"] ?? $defaultMonth);
$scansMonthStart = DateTimeImmutable::createFromFormat("!Y-m-d", "$selectedScansMonth-01");
$scansNextMonthStart = $scansMonthStart->modify("first day of next month");
$feedbackMonthStart = DateTimeImmutable::createFromFormat("!Y-m-d", "$selectedFeedbackMonth-01");
$feedbackNextMonthStart = $feedbackMonthStart->modify("first day of next month");
$scansMonthStartValue = $scansMonthStart->format("Y-m-d");
$scansNextMonthStartValue = $scansNextMonthStart->format("Y-m-d");
$feedbackMonthStartValue = $feedbackMonthStart->format("Y-m-d");
$feedbackNextMonthStartValue = $feedbackNextMonthStart->format("Y-m-d");

$monthOptions = [];
for ($optionDate = $firstActivityMonth; $optionDate <= $lastActivityMonth; $optionDate = $optionDate->modify("+1 month")) {
    $monthOptions[] = $optionDate;
}

$timelineQuery = $pdo->prepare("
    SELECT DATE(scanned_at) AS scan_date, COUNT(*) AS total
    FROM scans
    WHERE scanned_at >= :month_start AND scanned_at < :next_month_start
    GROUP BY DATE(scanned_at)
    ORDER BY scan_date ASC
");
$timelineQuery->execute([
    "month_start" => $scansMonthStartValue,
    "next_month_start" => $scansNextMonthStartValue,
]);
$scansTimeline = $timelineQuery->fetchAll(PDO::FETCH_ASSOC);

$scanCountsByDate = [];
foreach ($scansTimeline as $row) {
    $scanCountsByDate[$row["scan_date"]] = (int) $row["total"];
}

$feedbackQuery = $pdo->prepare("
    SELECT DATE(submitted_at) AS fb_date, COUNT(*) AS total
    FROM feedback
    WHERE submitted_at >= :month_start AND submitted_at < :next_month_start
    GROUP BY DATE(submitted_at)
    ORDER BY fb_date ASC
");
$feedbackQuery->execute([
    "month_start" => $feedbackMonthStartValue,
    "next_month_start" => $feedbackNextMonthStartValue,
]);
$feedbackTimeline = $feedbackQuery->fetchAll(PDO::FETCH_ASSOC);

$feedbackCountsByDate = [];
foreach ($feedbackTimeline as $row) {
    $feedbackCountsByDate[$row["fb_date"]] = (int) $row["total"];
}
$timelineLabels = [];
$timelineCounts = [];
$fbLabels = [];
$fbCounts = [];
$scanDate = $scansMonthStart;
while ($scanDate < $scansNextMonthStart) {
    $dateValue = $scanDate->format("Y-m-d");
    $timelineLabels[] = $dateValue;
    $timelineCounts[] = $scanCountsByDate[$dateValue] ?? 0;
    $scanDate = $scanDate->modify("+1 day");
}

$feedbackDate = $feedbackMonthStart;
while ($feedbackDate < $feedbackNextMonthStart) {
    $dateValue = $feedbackDate->format("Y-m-d");
    $fbLabels[] = $dateValue;
    $fbCounts[] = $feedbackCountsByDate[$dateValue] ?? 0;
    $feedbackDate = $feedbackDate->modify("+1 day");
}

$diseaseQuery = $pdo->prepare("
    SELECT predicted_disease, COUNT(*) AS total
    FROM scans
    WHERE scanned_at >= :month_start AND scanned_at < :next_month_start
      AND is_banana_leaf = TRUE
      AND predicted_disease IS NOT NULL
    GROUP BY predicted_disease
    ORDER BY total DESC
    LIMIT 8
");
$diseaseQuery->execute([
    "month_start" => $scansMonthStartValue,
    "next_month_start" => $scansNextMonthStartValue,
]);

$diseaseData = $diseaseQuery->fetchAll(PDO::FETCH_ASSOC);
$diseaseLabels = array_column($diseaseData, "predicted_disease");
$diseaseCounts = array_map("intval", array_column($diseaseData, "total"));

// Recent scans
$recentScans = $pdo->query("
    SELECT scan_id, predicted_disease, confidence_score, scanned_at
    FROM scans
    ORDER BY scanned_at DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BananaQ | Farm dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="dashboard-wrapper">

    <!-- Sidebar -->
    <?php include __DIR__ . "/includes/sidebar.php"; ?>

    <!-- Main Content -->
    <main class="main-content">

        <?php include __DIR__ . "/includes/topbar.php"; ?>

        <section class="dashboard-content">

            <div class="page-header reveal" style="--delay: 0ms;">
                <div>
                    <h1 class="page-title">Dashboard Overview</h1>
                </div>
                <button type="button" class="btn-refresh" id="refreshBtn">
                    <i class="bi bi-arrow-clockwise"></i>
                    <span>Refresh</span>
                </button>
            </div>

            <!-- Summary Cards -->
            <div class="row g-3 mb-4">

                <div class="col-12 col-sm-6 col-xl-3 reveal" style="--delay: 50ms;">
                    <div class="summary-card">
                        <div class="summary-icon">
                            <i class="bi bi-qr-code-scan"></i>
                        </div>
                        <div class="summary-meta">
                            <p>Total Scans</p>
                            <h3 class="kpi-counter" data-target="<?php echo $totalScans; ?>">
                                <?php echo number_format($totalScans); ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3 reveal" style="--delay: 100ms;">
                    <div class="summary-card">
                        <div class="summary-icon">
                            <i class="bi bi-people"></i>
                        </div>
                        <div class="summary-meta">
                            <p>Total Sessions</p>
                            <h3 class="kpi-counter" data-target="<?php echo $totalSessions; ?>">
                                <?php echo number_format($totalSessions); ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3 reveal" style="--delay: 150ms;">
                    <div class="summary-card">
                        <div class="summary-icon">
                            <i class="bi bi-chat-left-text"></i>
                        </div>
                        <div class="summary-meta">
                            <p>Total Feedback</p>
                            <h3 class="kpi-counter" data-target="<?php echo $totalFeedback; ?>">
                                <?php echo number_format($totalFeedback); ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3 reveal" style="--delay: 200ms;">
                    <div class="summary-card">
                        <div class="summary-icon">
                            <i class="bi bi-bullseye"></i>
                        </div>
                        <div class="summary-meta">
                            <p>Average Confidence</p>
                            <h3><?php echo $averageConfidence; ?>%</h3>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Time-Series Charts -->
            <div class="row g-3 mb-4">

                <div class="col-12 col-lg-6 reveal" style="--delay: 240ms;">
                    <div class="content-card h-100">
                        <div class="card-heading">
                            <div>
                                <h5>Scans over time</h5>
                                <p>Daily scan counts for <?= htmlspecialchars($scansMonthStart->format("F Y"), ENT_QUOTES, "UTF-8") ?>.</p>
                            </div>
                            <form method="get" class="chart-filter chart-filter-card">
                                <input type="hidden" name="feedback_month" value="<?= htmlspecialchars($selectedFeedbackMonth, ENT_QUOTES, "UTF-8") ?>">
                                <label for="scansMonth" class="form-label">Month</label>
                                <select class="form-select" id="scansMonth" name="scans_month" onchange="this.form.submit()">
                                    <?php foreach ($monthOptions as $monthOption): ?>
                                        <?php $monthValue = $monthOption->format("Y-m"); ?>
                                        <option value="<?= htmlspecialchars($monthValue, ENT_QUOTES, "UTF-8") ?>" <?= $monthValue === $selectedScansMonth ? "selected" : "" ?>><?= htmlspecialchars($monthOption->format("F Y"), ENT_QUOTES, "UTF-8") ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </div>
                        <div class="chart-container">
                            <canvas id="scansTimelineChart"></canvas>
                        </div>
                        <a href="scans.php" class="chart-data-link">
                            <i class="bi bi-caret-right-fill"></i> View chart data
                        </a>
                    </div>
                </div>

                <div class="col-12 col-lg-6 reveal" style="--delay: 280ms;">
                    <div class="content-card h-100">
                        <div class="card-heading">
                            <div>
                                <h5>Feedback over time</h5>
                                <p>Daily feedback counts for <?= htmlspecialchars($feedbackMonthStart->format("F Y"), ENT_QUOTES, "UTF-8") ?>.</p>
                            </div>
                            <form method="get" class="chart-filter chart-filter-card">
                                <input type="hidden" name="scans_month" value="<?= htmlspecialchars($selectedScansMonth, ENT_QUOTES, "UTF-8") ?>">
                                <label for="feedbackMonth" class="form-label">Month</label>
                                <select class="form-select" id="feedbackMonth" name="feedback_month" onchange="this.form.submit()">
                                    <?php foreach ($monthOptions as $monthOption): ?>
                                        <?php $monthValue = $monthOption->format("Y-m"); ?>
                                        <option value="<?= htmlspecialchars($monthValue, ENT_QUOTES, "UTF-8") ?>" <?= $monthValue === $selectedFeedbackMonth ? "selected" : "" ?>><?= htmlspecialchars($monthOption->format("F Y"), ENT_QUOTES, "UTF-8") ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </div>
                        <div class="chart-container">
                            <canvas id="feedbackTimelineChart"></canvas>
                        </div>
                        <a href="feedback.php" class="chart-data-link">
                            <i class="bi bi-caret-right-fill"></i> View chart data
                        </a>
                    </div>
                </div>

            </div>

            <!-- Source Status Banner -->
            <div class="source-banner mb-4 reveal" style="--delay: 320ms;">
                <div>
                    <h5>Source status</h5>
                    <p><i class="bi bi-database me-1"></i> 3 active tables in database</p>
                </div>
                <div class="source-actions">
                    <span class="live-status">
                        <span class="pulse-dot"></span> Schema verified
                    </span>
                    <a href="data.php" class="btn btn-outline-secondary btn-sm">
                        Explore tables
                    </a>
                </div>
            </div>

            <!-- Disease Distribution & Recent Scans -->
            <div class="row g-3">

                <div class="col-12 col-lg-5 reveal" style="--delay: 360ms;">
                    <div class="content-card h-100">
                        <div class="card-heading">
                            <div>
                                <h5>Disease Distribution</h5>
                            </div>
                            <a href="diseases.php" class="btn btn-outline-success btn-sm">
                                Library
                            </a>
                        </div>
                        <div class="chart-container disease-chart-container">
                            <canvas id="diseaseChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-7 reveal" style="--delay: 400ms;">
                    <div class="content-card h-100">
                        <div class="card-heading">
                            <div>
                                <h5>Recent Scan Records</h5>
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
                                                <code><?php echo htmlspecialchars(substr($scan["scan_id"], 0, 8)); ?></code>
                                            </td>
                                            <td class="fw-semibold">
                                                <?php echo htmlspecialchars($scan["predicted_disease"] ?? "Not classified"); ?>
                                            </td>
                                            <td>
                                                <?php if ($scan["confidence_score"] !== null): ?>
                                                    <span class="confidence-badge">
                                                        <?php echo number_format((float) $scan["confidence_score"] * 100, 1); ?>%
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-muted">
                                                <?php echo htmlspecialchars(date("M d, Y · h:i A", strtotime($scan["scanned_at"]))); ?>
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
                </div>

            </div>

            <footer class="dashboard-footer">
            </footer>

        </section>

    </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="assets/js/script.js"></script>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const dashboardUrl = new URL(window.location.href);
    if (dashboardUrl.searchParams.has("scans_month") || dashboardUrl.searchParams.has("feedback_month")) {
        dashboardUrl.searchParams.delete("scans_month");
        dashboardUrl.searchParams.delete("feedback_month");
        window.history.replaceState(null, "", dashboardUrl.pathname + dashboardUrl.search + dashboardUrl.hash);
    }

    const timelineLabels = <?php echo json_encode($timelineLabels); ?>;
    const timelineCounts = <?php echo json_encode($timelineCounts); ?>;
    const fbLabels = <?php echo json_encode($fbLabels); ?>;
    const fbCounts = <?php echo json_encode($fbCounts); ?>;
    const diseaseLabels = <?php echo json_encode($diseaseLabels); ?>;
    const diseaseCounts = <?php echo json_encode($diseaseCounts); ?>;

    // Refresh button animation
    const refreshBtn = document.getElementById("refreshBtn");
    if (refreshBtn) {
        refreshBtn.addEventListener("click", () => {
            refreshBtn.classList.add("is-spinning");
            setTimeout(() => location.reload(), 280);
        });
    }

    // Smooth KPI number counter
    document.querySelectorAll(".kpi-counter").forEach(el => {
        const target = parseInt(el.dataset.target, 10) || 0;
        if (target === 0) return;
        const duration = 600;
        const start = performance.now();

        const step = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.floor(eased * target).toLocaleString();
            if (progress < 1) requestAnimationFrame(step);
            else el.textContent = target.toLocaleString();
        };
        requestAnimationFrame(step);
    });

    const formatTimelineDate = (value, includeYear = false) => {
        const [year, month, day] = value.split("-").map(Number);
        const options = includeYear
            ? { month: "long", day: "numeric", year: "numeric" }
            : { month: "short", day: "numeric" };
        return new Intl.DateTimeFormat("en-US", options).format(new Date(year, month - 1, day));
    };

    // Area-line chart factory
    const buildAreaChart = (id, labels, data, labelName, drilldownPage = null) => {
        const isDailyChart = drilldownPage !== null;
        const el = document.getElementById(id);
        if (!el) return;

        new Chart(el, {
            type: "line",
            data: {
                labels: labels.length ? labels : ["No Data"],
                datasets: [{
                    label: labelName,
                    data: data.length ? data : [0],
                    borderColor: "#3D6B22",
                    backgroundColor: "rgba(241, 214, 134, 0.35)",
                    borderWidth: 2,
                    fill: true,
                    tension: 0.25,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    pointHitRadius: isDailyChart ? 8 : 1,
                    pointBackgroundColor: "#3D6B22"
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 750, easing: "easeOutQuart" },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: "#252A22",
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            title: (items) => {
                                if (!items.length) return "";
                                return isDailyChart
                                    ? formatTimelineDate(items[0].label, true)
                                    : items[0].label;
                            },
                            label: (context) => `${labelName}: ${context.parsed.y.toLocaleString()}`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            color: "#687060",
                            font: { size: 11 },
                            maxTicksLimit: isDailyChart ? 7 : 6,
                            callback(value) {
                                const label = this.getLabelForValue(value);
                                return isDailyChart ? formatTimelineDate(label) : label;
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: "#ECE6D4" },
                        ticks: { precision: 0, color: "#687060", font: { size: 11 } }
                    }
                },
                onClick: (_event, elements) => {
                    if (!isDailyChart || !elements.length) return;
                    const index = elements[0].index;
                    if (data[index] > 0) {
                        window.location.href = `${drilldownPage}?date=${encodeURIComponent(labels[index])}`;
                    }
                },
                onHover: (event, elements) => {
                    if (isDailyChart && event.native) {
                        const point = elements[0];
                        event.native.target.style.cursor = point && data[point.index] > 0
                            ? "pointer"
                            : "default";
                    }
                }
            }
        });
    };

    buildAreaChart("scansTimelineChart", timelineLabels, timelineCounts, "Scans", "scans.php");
    buildAreaChart("feedbackTimelineChart", fbLabels, fbCounts, "Feedback", "feedback.php");

    // Disease Distribution Chart
    const diseaseCanvas = document.getElementById("diseaseChart");
    if (diseaseCanvas) {
        new Chart(diseaseCanvas, {
            type: "bar",
            data: {
                labels: diseaseLabels,
                datasets: [{
                    label: "Number of Scans",
                    data: diseaseCounts,
                    backgroundColor: "#3D6B22",
                    hoverBackgroundColor: "#2E5319",
                    borderRadius: 6,
                    maxBarThickness: 38
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: "y",
                animation: { duration: 750, easing: "easeOutQuart" },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: "#252A22",
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (context) => ` ${context.parsed.x.toLocaleString()} scans`
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: "#ECE6D4" },
                        ticks: { precision: 0, color: "#687060", font: { size: 11 } },
                        title: { display: true, text: "Number of scans", color: "#687060", font: { size: 11, weight: "600" } }
                    },
                    y: {
                        border: { display: false },
                        grid: { display: false },
                        ticks: { color: "#4B5445", font: { size: 11, weight: "500" }, autoSkip: false }
                    }
                }
            }
        });
    }
});
</script>

</body>
</html>
