
<?php
$currentPage = basename($_SERVER["PHP_SELF"]);
?>

<aside class="sidebar">

    <div class="brand">
        <div class="brand-icon">
            <i class="bi bi-leaf-fill"></i>
        </div>

        <div>
            <h5>BananaQ</h5>
            <span>Business Intelligence</span>
        </div>
    </div>

    <div class="sidebar-label">MENU</div>

    <nav class="sidebar-nav">

        <a href="index.php"
           class="nav-link <?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">
            <i class="bi bi-grid-1x2"></i>
            <span>Dashboard</span>
        </a>

        <a href="scans.php"
           class="nav-link <?php echo $currentPage === 'scans.php' ? 'active' : ''; ?>">
            <i class="bi bi-camera"></i>
            <span>Scan Records</span>
        </a>

        <a href="sessions.php"
           class="nav-link <?php echo $currentPage === 'sessions.php' ? 'active' : ''; ?>">
            <i class="bi bi-people"></i>
            <span>User Sessions</span>
        </a>

        <a href="feedback.php"
           class="nav-link <?php echo $currentPage === 'feedback.php' ? 'active' : ''; ?>">
            <i class="bi bi-chat-square-text"></i>
            <span>Feedback</span>
        </a>

    </nav>

    <div class="sidebar-bottom">
        <div class="sidebar-project">
            <i class="bi bi-database"></i>
            <div>
                <strong>Database</strong>
                <small>BananaQ BI</small>
            </div>
        </div>
    </div>

</aside>
