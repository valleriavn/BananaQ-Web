<?php
$pageTitles = [
    "index.php" => "Dashboard",
    "scans.php" => "Scan Records",
    "feedback.php" => "Feedback",
    "diseases.php" => "Disease Library",
    "data.php" => "Data Management",
    "sessions.php" => "User Sessions",
    "sync.php" => "Data Sync",
    "test_connection.php" => "MySQL Connection Test",
    "test_supabase.php" => "Supabase Connection Test",
];
$pageTitle = $pageTitles[$currentPage] ?? "Dashboard";
?>
<header class="topbar">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a class="breadcrumb-brand" href="index.php">
            <img src="assets/img/logo.png" alt="" width="30" height="30">
            <span>BananaQ Admin</span>
        </a>
        <span class="breadcrumb-separator" aria-hidden="true">›</span>
        <span class="breadcrumb-current" aria-current="page"><?php echo htmlspecialchars($pageTitle); ?></span>
    </nav>
    <span class="status positive" id="connection-status" role="status">
        <i aria-hidden="true"></i><span>App online</span>
    </span>
</header>
