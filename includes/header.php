<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'member';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EVSU-OC SPO ACR Monitoring System</title>
    <link rel="icon" href="../assets/logo-red.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Grenze+Gotisch:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/app.css" rel="stylesheet">
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php if ($role === 'admin'): ?>
                <nav class="col-md-3 col-lg-2 d-md-flex flex-column sidebar p-3 collapse" id="sidebarMenu" aria-label="Primary navigation">
                    <div class="mb-4 pb-3 border-bottom border-light border-opacity-25">
                        <a class="brand-lockup" href="dashboard.php">
                            <img src="../assets/logo-red.png" alt="EVSU-OC Student Publication Office emblem">
                            <span>
                                <strong>Observer</strong>
                                <small>ACR Monitoring</small>
                            </span>
                        </a>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php" <?= $currentPage === 'dashboard.php' ? 'aria-current="page"' : '' ?>>
                                <i class="bi bi-speedometer2" aria-hidden="true"></i>
                                <span>Monitoring Dashboard</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'quarters.php' ? 'active' : '' ?>" href="quarters.php" <?= $currentPage === 'quarters.php' ? 'aria-current="page"' : '' ?>>
                                <i class="bi bi-calendar-check" aria-hidden="true"></i>
                                <span>Quarters &amp; Deadlines</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'users.php' ? 'active' : '' ?>" href="users.php" <?= $currentPage === 'users.php' ? 'aria-current="page"' : '' ?>>
                                <i class="bi bi-people" aria-hidden="true"></i>
                                <span>Staff &amp; Editorial Board</span>
                            </a>
                        </li>
                    </ul>
                    <div class="mt-auto pt-3 border-top border-light border-opacity-25">
                        <a href="../auth/logout.php" class="nav-link">
                            <i class="bi bi-box-arrow-left" aria-hidden="true"></i>
                            <span>Sign Out</span>
                        </a>
                    </div>
                </nav>
                <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pb-4">
                <?php else: ?>
                    <main class="col-12 px-md-5 pb-4">
                    <?php endif; ?>

                    <header class="topbar d-flex justify-content-between align-items-center mb-3">
                        <div class="topbar-meta">
                            <?php if ($role === 'admin'): ?>
                                <button class="btn btn-outline-secondary d-md-none btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
                                    <i class="bi bi-list" aria-hidden="true"></i>
                                </button>
                            <?php else: ?>
                                <img src="../assets/logo-red.png" alt="EVSU-OC Student Publication Office emblem" width="36" height="36" style="object-fit:cover;border-radius:4px;">
                            <?php endif; ?>
                            <div>
                                <div class="topbar-welcome">Welcome, <?= htmlspecialchars($_SESSION['full_name'] ?? 'User') ?></div>
                                <div class="topbar-role"><?= htmlspecialchars($_SESSION['position_title'] ?? ucfirst($role)) ?></div>
                            </div>
                        </div>
                        <?php if ($role !== 'admin'): ?>
                            <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Sign Out
                            </a>
                        <?php endif; ?>
                    </header>