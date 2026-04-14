<?php
// Determine which page is active for sidebar highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar-nav">
    <a href="dashboard.php"
       class="sidebar-nav-item <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-house"></i>
        <span>Dashboard</span>
    </a>
    <a href="applications.php"
       class="sidebar-nav-item <?= $currentPage === 'applications.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-file-lines"></i>
        <span>Applications</span>
    </a>

    <div class="sidebar-divider"></div>

    <a href="../logout.php" class="sidebar-nav-item" style="color:#DC2626;">
        <i class="fa-solid fa-right-from-bracket"></i>
        <span>Logout</span>
    </a>
</div>

<style>
    .sidebar-nav { padding: 12px 10px; }
    .sidebar-nav-item {
        display: flex; align-items: center; gap: 12px;
        padding: 11px 16px; border-radius: 10px;
        color: #4B5563; text-decoration: none;
        font-weight: 500; font-size: 0.9rem;
        margin-bottom: 3px; transition: all 0.2s ease;
        white-space: nowrap;
    }
    .sidebar-nav-item i { font-size: 0.95rem; width: 18px; text-align: center; }
    .sidebar-nav-item:hover { background: #EBF3FF; color: #0056D2; }
    .sidebar-nav-item.active { background: #0056D2; color: #fff; box-shadow: 0 4px 12px rgba(0,86,210,0.3); }
    .sidebar-nav-item.active i { color: #fff; }
    .sidebar-divider { border-top: 1px solid #F3F4F6; margin: 8px 16px; }
</style>
