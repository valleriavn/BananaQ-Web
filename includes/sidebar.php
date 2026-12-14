<?php
$currentPage = basename($_SERVER["PHP_SELF"]);
$navigation = [
    ["index.php", "Dashboard"],
    ["scans.php", "Scan Records"],
    ["feedback.php", "Feedback"],
    ["diseases.php", "Disease Library"],
    ["data.php", "Data Management"],
    ["sessions.php", "User Sessions"],
    ["sync.php", "Data Sync"],
];
$systemChecks = [
    ["test_connection.php", "MySQL Connection"],
    ["test_supabase.php", "Supabase Connection"],
];
?>

<aside class="sidebar">
    <a class="skip-link" href="#main-content">Skip to content</a>

    <div class="brand">
        <div class="brand-icon">
            <img src="assets/img/logo.png" alt="BananaQ leaf logo">
        </div>
        <div><h5>BananaQ</h5></div>
        <button type="button" class="menu-button" aria-controls="primary-nav" aria-expanded="false">Menu</button>
    </div>

    <div class="sidebar-label">MENU</div>

    <nav class="sidebar-nav navigation" id="primary-nav" aria-label="Main navigation">
        <?php foreach ($navigation as [$href, $label]): ?>
            <a href="<?= htmlspecialchars($href, ENT_QUOTES, "UTF-8") ?>" class="nav-link <?= $currentPage === $href ? "active" : "" ?>">
                <span><?= htmlspecialchars($label, ENT_QUOTES, "UTF-8") ?></span>
            </a>
        <?php endforeach; ?>
        <span class="sidebar-group-title">System Checks</span>
        <?php foreach ($systemChecks as [$href, $label]): ?>
            <a href="<?= htmlspecialchars($href, ENT_QUOTES, "UTF-8") ?>" class="nav-link <?= $currentPage === $href ? "active" : "" ?>">
                <span><?= htmlspecialchars($label, ENT_QUOTES, "UTF-8") ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
        <div class="sidebar-project">
            <div>
                <strong>Database</strong>
                <small>MySQL · Connected</small>
            </div>
        </div>
    </div>
</aside>
