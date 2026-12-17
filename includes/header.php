<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EVSU-OC SPO ACR Monitoring System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@500;600;700&family=DM+Sans:wght@400;500;600;700&family=Grenze+Gotisch:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --evsu-maroon: #75151b;
            --evsu-maroon-dark: #501016;
            --evsu-gold: #e8b44b;
            --evsu-gold-soft: #ead9a9;
            --page-bg: #f5f6f8;
            --text-main: #252a34;
            --text-muted: #707987;
            --card-border: var(--evsu-gold-soft);
        }
        body { background: radial-gradient(circle at 84% 3%, rgba(232,180,75,.08), transparent 24%), var(--page-bg); color: var(--text-main); font-family: 'Segoe UI', system-ui, sans-serif; }
        .sidebar { position: relative; min-height: 100vh; background: radial-gradient(circle at 0 0, rgba(232,180,75,.12), transparent 26%), linear-gradient(165deg, #3e0b13, var(--evsu-maroon) 58%, #4f1017); color: #fff; }
        .sidebar:before { position: absolute; inset: 0 0 auto; height: 3px; background: linear-gradient(90deg, var(--evsu-gold), #fff0c8, var(--evsu-gold)); content: ""; }
        .brand-lockup { display: flex; align-items: center; gap: 12px; color: #fff; text-decoration: none; }
        .brand-lockup img { width: 46px; height: 46px; object-fit: cover; border: 2px solid rgba(255,255,255,.75); border-radius: 50%; }
        .brand-lockup strong, .brand-lockup small { display: block; }
        .brand-lockup strong { font-family: 'Grenze Gotisch', 'Old English Text MT', serif; font-size: 1.15rem; font-weight: 600; }
        .brand-lockup small { color: rgba(255,255,255,.7); font-size: .76rem; margin-top: 2px; }
        .sidebar-caption { color: rgba(255,255,255,.5); font-size: .68rem; font-weight: 700; letter-spacing: .12em; margin: 28px 12px 10px; }
        .sidebar .nav-link { display: flex; align-items: flex-start; gap: 9px; color: rgba(255,255,255,.82); border-radius: 9px; margin-bottom: 5px; padding: 11px 13px; font-size: .9rem; line-height: 1.35; transition: background .15s ease, color .15s ease, transform .18s ease; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,.13); color: #fff; font-weight: 600; }
        .sidebar .nav-link:hover { transform: translateX(2px); }
        .sidebar .nav-link.active { box-shadow: inset 3px 0 var(--evsu-gold); }
        .sidebar .nav-link i { width: 20px; flex: 0 0 20px; margin: 2px 0 0; text-align: center; }
        .sidebar .nav-link > span { min-width: 0; flex: 1; }
        main { min-height: 100vh; }
        .topbar { min-height: 72px; background: #fff; border: 1px solid var(--card-border); border-radius: 0 0 14px 14px; }
        .topbar-eyebrow { color: var(--text-muted); font-size: .65rem; font-weight: 700; letter-spacing: .1em; }
        .topbar .badge { white-space: normal; text-align: left; }
        .page-heading { margin: 4px 0 22px; }
        .dashboard-hero { position: relative; min-height: 176px; padding: 26px 30px; overflow: hidden; border: 0; border-radius: 18px; background: radial-gradient(circle at 88% 12%, rgba(255,255,255,.13), transparent 24%), linear-gradient(120deg, #501016, #861d26 62%, #64151d); box-shadow: 0 14px 34px rgba(80,16,22,.16); }
        .dashboard-hero:after { position: absolute; right: -56px; bottom: -180px; width: 340px; height: 340px; border: 1px solid rgba(255,255,255,.16); border-radius: 50%; box-shadow: 0 0 0 28px rgba(255,255,255,.025), 0 0 0 58px rgba(255,255,255,.02); content: ""; pointer-events: none; }
        .dashboard-hero > * { position: relative; z-index: 1; }
        .dashboard-hero .page-eyebrow { color: #f2cf7d; }
        .dashboard-hero .page-title { color: #fff; }
        .dashboard-hero .page-description { color: rgba(255,255,255,.78); }
        .dashboard-hero .quarter-meta { color: rgba(255,255,255,.82); }
        .dashboard-hero .quarter-meta .quarter-name { color: #4a1015; background: var(--evsu-gold); }
        .dashboard-hero .btn-primary { color: #451016; border-color: var(--evsu-gold); background: var(--evsu-gold); }
        .dashboard-hero .btn-primary:hover { color: #451016; border-color: #f3cb6f; background: #f3cb6f; }
        .dashboard-hero .btn-outline-success, .dashboard-hero .btn-outline-danger { color: #fff; border-color: rgba(255,255,255,.45); background: rgba(255,255,255,.05); }
        .dashboard-hero .btn-outline-success:hover, .dashboard-hero .btn-outline-danger:hover { color: var(--evsu-maroon-dark); border-color: #fff; background: #fff; }
        .page-eyebrow { margin-bottom: 5px; color: var(--evsu-maroon); font-size: .68rem; font-weight: 800; letter-spacing: .12em; }
        .page-title { margin: 0; color: var(--text-main); font-size: clamp(1.45rem, 2.2vw, 1.85rem); font-weight: 750; letter-spacing: -.025em; }
        .member-dashboard .page-title { color: var(--evsu-maroon); font-family: 'Dancing Script', cursive; font-size: clamp(2.2rem, 3.5vw, 2.8rem); font-weight: 700; letter-spacing: 0; line-height: 1.1; }
        .member-dashboard .active-quarter-panel .fw-bold { font-family: 'Dancing Script', cursive; font-size: 1.35rem; font-weight: 700; }
        .page-description { margin: 6px 0 0; color: var(--text-muted); font-size: .9rem; }
        .page-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .quarter-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 12px; color: var(--text-muted); font-size: .82rem; }
        .quarter-meta .quarter-name { padding: 5px 9px; color: var(--evsu-maroon); border-radius: 999px; background: #f7ebec; font-weight: 700; }
        .kpi-label { color: var(--text-muted); font-size: .7rem; font-weight: 750; letter-spacing: .055em; }
        .kpi-value { margin-top: 4px; color: var(--text-main); font-size: 1.9rem; font-weight: 750; line-height: 1.1; }
        .kpi-icon { display: grid; width: 42px; height: 42px; flex: 0 0 auto; place-items: center; border-radius: 12px; font-size: 1.1rem; }
        .kpi-icon-primary { color: #5263a6; background: #eef0fb; }
        .kpi-icon-success { color: #28805b; background: #e8f5ee; }
        .kpi-icon-warning { color: #9a6a13; background: #fff4dc; }
        .kpi-icon-danger { color: #a63e46; background: #f9e9ea; }
        .active-quarter-panel { padding: 15px; border: 1px solid var(--evsu-gold-soft); border-left: 4px solid var(--evsu-gold-soft); border-radius: 10px; background: #fcfaf5; box-shadow: 0 4px 14px rgba(80,16,22,.08); transition: transform .2s ease, box-shadow .2s ease; }
        .active-quarter-panel:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(80,16,22,.12); }
        .section-heading { color: var(--text-main); font-weight: 700; }
        @keyframes rise-in { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .page-heading, .card, .dashboard-hero, .topbar { animation: rise-in .45s cubic-bezier(.2,.8,.2,1) backwards; }
        .row > [class*="col-"]:nth-child(2) .card { animation-delay: .07s; }
        .row > [class*="col-"]:nth-child(3) .card { animation-delay: .14s; }
        .row > [class*="col-"]:nth-child(4) .card { animation-delay: .21s; }
        .sidebar .nav-link i, .btn i, .card-header i { display: inline-block; transition: transform .18s ease; }
        .sidebar .nav-link:hover i, .btn:hover i { transform: translateX(2px); }
        .kpi-card:hover .kpi-icon { transform: rotate(-5deg) scale(1.08); }
        .member-dashboard .card-header i { color: var(--evsu-gold); }
        .app-toast { min-width: min(360px, calc(100vw - 2rem)); overflow: hidden; border: 1px solid var(--card-border) !important; border-radius: 14px; box-shadow: 0 14px 36px rgba(37,42,52,.18); }
        .app-toast .toast-header { gap: 9px; padding: 12px 14px; border-bottom-color: var(--card-border); }
        .toast-mark { display: grid; width: 30px; height: 30px; place-items: center; color: #237a52; border-radius: 9px; background: #e8f5ee; }
        .app-toast .toast-body { padding: 12px 16px 15px; color: #59616d; }
        .card { border: 1px solid var(--card-border) !important; border-radius: 14px; }
        .card.shadow-sm { box-shadow: 0 8px 24px rgba(37,42,52,.12) !important; transition: transform .22s ease, box-shadow .22s ease; }
        .card.shadow-sm:hover { transform: translateY(-3px); box-shadow: 0 12px 30px rgba(37,42,52,.16) !important; }
        .card-header { border-bottom-color: var(--card-border); border-radius: 14px 14px 0 0 !important; padding: 14px 18px; }
        .card-header.bg-dark { color: #fff; background: var(--evsu-maroon) !important; }
        .card-body { padding: 20px; }
        .kpi-grid > [class*="col-"] { display: flex; }
        .kpi-grid .kpi-card { width: 100%; }
        .kpi-card { transition: transform .15s ease, box-shadow .15s ease; }
        .kpi-card:hover { transform: translateY(-2px); box-shadow: 0 .65rem 1.5rem rgba(30, 40, 55, .08) !important; }
        .team-directory-card { overflow: hidden; font-family: 'DM Sans', 'Segoe UI', sans-serif; }
        .team-directory-heading { gap: 14px; padding: 15px 18px; background: linear-gradient(105deg, #fff, #fffaf0) !important; }
        .team-directory-title { display: flex; min-width: 0; align-items: center; gap: 11px; }
        .team-directory-icon { display: grid; width: 38px; height: 38px; flex: 0 0 auto; place-items: center; color: var(--evsu-maroon); border: 1px solid #f0e2c1; border-radius: 11px; background: #fcf6e8; }
        .team-directory-title-text { color: #30343c; font-size: .98rem; font-weight: 700; letter-spacing: -.015em; }
        .team-directory-subtitle { display: block; margin-top: 2px; color: var(--text-muted); font-size: .74rem; font-weight: 500; }
        .team-directory-count { flex: 0 0 auto; padding: 6px 10px; color: var(--evsu-maroon); border: 1px solid #eee0be; border-radius: 999px; background: #fff8e7; font-size: .75rem; font-weight: 700; }
        .team-directory-table { font-size: .84rem; }
        .team-directory-table thead th { padding: 12px 16px; color: #6a6470; border-bottom: 1px solid #eee5d2; background: #fcfaf5; font-size: .68rem; font-weight: 750; letter-spacing: .075em; text-transform: uppercase; }
        .team-directory-table tbody td { padding: 14px 16px; border-bottom-color: #f0eadc; }
        .team-directory-table tbody tr { transition: background-color .16s ease; }
        .team-directory-table tbody tr:hover { --bs-table-bg: #fffaf0; }
        .team-directory-table tbody tr:last-child td { border-bottom: 0; }
        .team-member-name { color: #30343c; font-size: .88rem; font-weight: 700; letter-spacing: -.01em; }
        .team-member-email { margin-top: 2px; color: var(--text-muted); font-size: .76rem; }
        .team-position { color: #4f5662; line-height: 1.45; }
        .team-department { display: inline-flex; align-items: center; gap: 6px; color: #4f5662; }
        .team-department i { color: #b9913f; font-size: .76rem; }
        .team-access-badge { display: inline-flex; align-items: center; gap: 4px; padding: 5px 9px; border: 1px solid transparent; border-radius: 999px; font-size: .7rem; font-weight: 700; }
        .team-access-admin { color: #8d2930; border-color: #efd5d4; background: #fbefee; }
        .team-access-member { color: #566271; border-color: #dfe4ea; background: #f0f3f6; }
        .form-label { color: #434b57; }
        .form-control, .form-select { border-color: var(--evsu-gold-soft); border-radius: 8px; min-height: 40px; transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease; }
        .form-control:focus, .form-select:focus { border-color: var(--evsu-gold-soft); box-shadow: 0 0 0 .2rem rgba(232, 180, 75, .14); transform: translateY(-1px); }
        .btn { border-radius: 8px; font-weight: 600; transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease, border-color .18s ease; }
        .btn:not(:disabled):hover { transform: translateY(-1px); box-shadow: 0 5px 12px rgba(37,42,52,.12); }
        .btn:not(:disabled):active { transform: translateY(0) scale(.99); }
        .btn-primary, .btn-dark { background-color: var(--evsu-maroon); border-color: var(--evsu-maroon); }
        .btn-primary:hover, .btn-dark:hover { background-color: var(--evsu-maroon-dark); border-color: var(--evsu-maroon-dark); }
        .table { --bs-table-hover-bg: #faf7f7; }
        .table > :not(caption) > * > * { padding: .8rem .85rem; }
        .table thead th { color: #59616d; font-weight: 700; white-space: nowrap; }
        .alert { border-radius: 10px; animation: rise-in .35s ease both; }
        .alert-success { border-left: 4px solid #28805b; }
        .alert-warning { border-left: 4px solid #d59a2a; }
        .alert-danger { border-left: 4px solid #b84850; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; scroll-behavior: auto !important; transition-duration: .01ms !important; }
        }
        @media (max-width: 767.98px) {
            .sidebar { min-height: auto; }
            main { min-height: auto; }
            .topbar { align-items: flex-start !important; gap: 12px; }
            .topbar > div:first-child { align-items: flex-start !important; }
            .card-body { padding: 16px; }
            .page-heading { margin-bottom: 18px; }
            .dashboard-hero { padding: 22px 18px; }
            .member-dashboard .page-title { font-size: 2.35rem; }
            .page-actions { width: 100%; }
            .page-actions .btn { flex: 1 1 auto; }
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <!-- Admin Sidebar Navigation -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar p-3 collapse" id="sidebarMenu">
            <div class="mb-4 pb-3 border-bottom border-light border-opacity-25">
                <a class="brand-lockup" href="dashboard.php">
                    <img src="../assets/spo-logo.jpg" alt="EVSU-OC SPO logo">
                    <span><strong>Observer</strong><small>ACR Monitoring</small></span>
                </a>
            </div>
            <div class="sidebar-caption">WORKSPACE</div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                        <i class="bi bi-speedometer2" aria-hidden="true"></i><span>Monitoring Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'quarters.php' ? 'active' : '' ?>" href="quarters.php">
                        <i class="bi bi-calendar-check" aria-hidden="true"></i><span>Quarters & Deadlines</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'users.php' ? 'active' : '' ?>" href="users.php">
                        <i class="bi bi-people" aria-hidden="true"></i><span>Staff & Editorial Board</span>
                    </a>
                </li>
            </ul>
            <div class="mt-5 pt-3 border-top border-light border-opacity-25">
                <a href="../auth/logout.php" class="nav-link text-warning">
                    <i class="bi bi-box-arrow-left" aria-hidden="true"></i><span>Sign Out</span>
                </a>
            </div>
        </nav>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pb-5">
        <?php else: ?>
        <main class="col-12 px-md-5 pb-5">
        <?php endif; ?>

        <!-- Top Navbar -->
        <div class="topbar d-flex justify-content-between align-items-center py-3 px-3 mb-4 rounded-bottom shadow-sm">
            <div class="d-flex align-items-center gap-2">
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <button class="btn btn-outline-secondary d-md-none btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
                    <i class="bi bi-list"></i>
                </button>
                <?php else: ?>
                <img src="../assets/spo-logo.jpg" alt="EVSU-OC SPO logo" class="rounded-circle me-1" width="42" height="42" style="object-fit:cover">
                <?php endif; ?>
                <div>
                    <div class="topbar-eyebrow">STUDENT PUBLICATION OFFICE</div>
                    <span class="fw-semibold text-dark">Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></span>
                </div>
                <span class="badge bg-secondary-subtle text-dark border"><?= htmlspecialchars($_SESSION['position_title']) ?></span>
            </div>
            <?php if ($_SESSION['role'] !== 'admin'): ?>
                <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
            <?php endif; ?>
        </div>
