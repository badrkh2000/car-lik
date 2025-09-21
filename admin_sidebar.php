<div class="logo-details">
    <i class="bx bxl-c-plus-plus"></i>
    <span class="logo_name">CAR-LIK</span>
</div>
<ul class="nav-links">
    <li>
        <a href="admin.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'admin.php' ? 'active' : ''; ?>">
            <i class="bx bx-grid-alt"></i>
            <span class="links_name">Dashboard</span>
        </a>
    </li>
    <li>
        <a href="cars_management.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'cars_management.php' ? 'active' : ''; ?>">
            <i class="bx bx-car"></i>
            <span class="links_name">Gestion Voitures</span>
        </a>
    </li>
    <li>
        <a href="analytics.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'analytics.php' ? 'active' : ''; ?>">
            <i class="bx bx-pie-chart-alt-2"></i>
            <span class="links_name">Analyses</span>
        </a>
    </li>
    <li>
        <a href="messages_management.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'messages_management.php' ? 'active' : ''; ?>">
            <i class="bx bx-message"></i>
            <span class="links_name">Messages</span>
        </a>
    </li>
    <li>
        <a href="admin_configuration.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'admin_configuration.php' ? 'active' : ''; ?>">
            <i class="bx bx-cog"></i>
            <span class="links_name">Configuration</span>
        </a>
    </li>
    <li class="log_out">
        <a href="logout.php">
            <i class="bx bx-log-out"></i>
            <span class="links_name">Déconnexion</span>
        </a>
    </li>
</ul>