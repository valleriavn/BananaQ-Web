
<?php
$currentPage = basename($_SERVER["PHP_SELF"]);
?>

<aside class="sidebar">

    <a class="skip-link" href="#main-content">Skip to content</a>

    <div class="brand">
        <div class="brand-icon">
            <img src="assets/img/logo.png" alt="BananaQ leaf logo">
        </div>

        <div>
            <h5>BananaQ</h5>
        </div>
        <button type="button" class="menu-button" aria-controls="primary-nav" aria-expanded="false">Menu</button>
    </div>

    <div class="sidebar-label">MENU</div>

    <nav class="sidebar-nav navigation" id="primary-nav" aria-label="Dashboard">

        <a href="index.php"
           class="nav-link <?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">
            <span>Dashboard</span>
        </a>

        <a href="scans.php"
           class="nav-link <?php echo $currentPage === 'scans.php' ? 'active' : ''; ?>">
            <span>Scan Records</span>
        </a>

        <a href="feedback.php" class="nav-link <?php echo $currentPage === 'feedback.php' ? 'active' : ''; ?>"><span>Feedback</span></a>
        <a href="diseases.php" class="nav-link <?php echo $currentPage === 'diseases.php' ? 'active' : ''; ?>"><span>Disease Library</span></a>
        <a href="data.php" class="nav-link <?php echo $currentPage === 'data.php' ? 'active' : ''; ?>"><span>Data Management</span></a>
        <a href="sessions.php" class="nav-link <?php echo $currentPage === 'sessions.php' ? 'active' : ''; ?>"><span>User Sessions</span></a>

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
