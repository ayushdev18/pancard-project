<?php
// Detect current page for active highlighting
$currentPage   = basename($_SERVER['PHP_SELF']);
$currentStatus = $_GET['status'] ?? '';

// Guard against redeclaration when partial is included twice on same page
if (!function_exists('sidebarItem')) {
    function sidebarItem(string $href, string $icon, string $label, string $curPage, string $match, string $curStatus = '', string $matchStatus = ''): string {
        $isActive    = ($curPage === $match && $curStatus === $matchStatus);
        $activeClass = $isActive ? ' active' : '';
        return "<a href=\"{$href}\" class=\"sidebar-nav-item{$activeClass}\"><i class=\"fa-solid fa-{$icon}\"></i> {$label}</a>";
    }
}
?>
<nav class="sidebar-nav">

    <?= sidebarItem('dashboard.php', 'house', 'Dashboard', $currentPage, 'dashboard.php') ?>

    <div class="sidebar-divider"></div>
    <small class="text-muted px-3 d-block mb-1" style="font-size:0.72rem;font-weight:600;text-transform:uppercase;letter-spacing:1px;">Applications</small>

    <?= sidebarItem('applications.php', 'file-lines', 'All Applications', $currentPage, 'applications.php', $currentStatus, '') ?>
    <?= sidebarItem('applications.php?status=Submitted', 'hourglass-half', 'Pending', $currentPage, 'applications.php', $currentStatus, 'Submitted') ?>
    <?= sidebarItem('applications.php?status=Approved', 'circle-check', 'Approved', $currentPage, 'applications.php', $currentStatus, 'Approved') ?>
    <?= sidebarItem('applications.php?status=Rejected', 'circle-xmark', 'Rejected', $currentPage, 'applications.php', $currentStatus, 'Rejected') ?>

    <div class="sidebar-divider"></div>
    <small class="text-muted px-3 d-block mb-1" style="font-size:0.72rem;font-weight:600;text-transform:uppercase;letter-spacing:1px;">Management</small>

    <?= sidebarItem('operators.php', 'user-tie', 'Operators', $currentPage, 'operators.php') ?>
    <?= sidebarItem('reports.php', 'chart-bar', 'Reports', $currentPage, 'reports.php') ?>
    <?= sidebarItem('settings.php', 'gear', 'Settings', $currentPage, 'settings.php') ?>

    <div class="sidebar-divider"></div>
    <a href="../logout.php" class="sidebar-nav-item text-danger">
        <i class="fa-solid fa-right-from-bracket"></i> Logout
    </a>

</nav>
