<?php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$isLoggedIn  = isset($_SESSION['client_id']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Voyages' ?> — <?= APP_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    /* ─────────────────────────────────────────
       ESPACE CLIENT — Design System
    ───────────────────────────────────────── */
    :root {
        --c-sky:    #0ea5e9;
        --c-ocean:  #0369a1;
        --c-sand:   #f59e0b;
        --c-leaf:   #10b981;
        --c-dark:   #0f172a;
        --c-mid:    #334155;
        --c-muted:  #64748b;
        --c-light:  #f1f5f9;
        --c-white:  #ffffff;
        --c-border: #e2e8f0;
        --radius:   14px;
        --radius-sm: 8px;
        --shadow:   0 2px 12px rgba(15,23,42,.08);
        --shadow-md:0 8px 30px rgba(15,23,42,.12);
        --shadow-lg:0 20px 50px rgba(15,23,42,.18);
    }

    *, *::before, *::after { box-sizing: border-box; }

    body {
        font-family: 'Inter', sans-serif;
        background: #f8fafc;
        color: var(--c-dark);
        -webkit-font-smoothing: antialiased;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    h1,h2,h3,h4,h5,h6 {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-weight: 700;
        letter-spacing: -.02em;
    }

    /* ── NAVBAR CLIENT ── */
    .client-nav {
        background: var(--c-white);
        border-bottom: 1px solid var(--c-border);
        padding: 0 32px;
        height: 64px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: sticky;
        top: 0;
        z-index: 100;
        box-shadow: 0 1px 8px rgba(15,23,42,.06);
    }
    .client-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-weight: 800;
        font-size: 18px;
        color: var(--c-dark);
    }
    .client-brand-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--c-sky), var(--c-ocean));
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 16px;
        flex-shrink: 0;
    }
    .client-brand:hover { color: var(--c-sky); text-decoration: none; }

    .client-nav-links { display: flex; align-items: center; gap: 4px; }
    .client-nav-links a {
        padding: 6px 14px;
        border-radius: var(--radius-sm);
        font-size: 14px;
        font-weight: 500;
        color: var(--c-mid);
        text-decoration: none;
        transition: background .15s, color .15s;
    }
    .client-nav-links a:hover,
    .client-nav-links a.active {
        background: #f0f9ff;
        color: var(--c-sky);
    }

    .client-nav-right { display: flex; align-items: center; gap: 10px; }

    /* Pill connecté */
    .client-user-pill {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 5px 14px 5px 5px;
        border-radius: 100px;
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        font-size: 13px;
        font-weight: 600;
        color: var(--c-ocean);
    }
    .client-user-avatar {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--c-sky), var(--c-ocean));
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .btn-client-primary {
        padding: 9px 20px;
        background: linear-gradient(135deg, var(--c-sky), var(--c-ocean));
        color: #fff;
        border: none;
        border-radius: var(--radius-sm);
        font-size: 13.5px;
        font-weight: 600;
        font-family: 'Inter', sans-serif;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: opacity .2s, transform .15s;
        box-shadow: 0 3px 12px rgba(14,165,233,.35);
        white-space: nowrap;
    }
    .btn-client-primary:hover { opacity: .9; transform: translateY(-1px); color: #fff; text-decoration: none; }

    .btn-client-logout {
        padding: 8px 14px;
        background: transparent;
        color: #ef4444;
        border: 1.5px solid rgba(239,68,68,.3);
        border-radius: var(--radius-sm);
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: background .15s;
    }
    .btn-client-logout:hover { background: #fef2f2; color: #dc2626; text-decoration: none; }

    /* ── FLASH MESSAGE ── */
    .flash-bar {
        padding: 12px 20px;
        border-radius: var(--radius-sm);
        font-size: 14px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
    }
    .flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; }
    .flash-danger  { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; }
    .flash-info    { background: #f0f9ff; border: 1px solid #bae6fd; color: #0369a1; }

    /* ── MAIN CONTENT ── */
    .client-main { flex: 1; }

    /* Mobile nav toggle */
    .nav-burger {
        display: none;
        background: none;
        border: none;
        font-size: 20px;
        color: var(--c-mid);
        cursor: pointer;
        padding: 6px;
    }

    @media (max-width: 768px) {
        .client-nav { padding: 0 16px; }
        .client-nav-links { display: none; }
        .nav-burger { display: flex; }
        .mobile-menu {
            display: none;
            position: fixed;
            top: 64px; left: 0; right: 0;
            background: var(--c-white);
            border-bottom: 1px solid var(--c-border);
            padding: 16px;
            flex-direction: column;
            gap: 4px;
            z-index: 99;
            box-shadow: var(--shadow-md);
        }
        .mobile-menu.open { display: flex; }
        .mobile-menu a {
            padding: 10px 14px;
            border-radius: var(--radius-sm);
            font-size: 15px;
            font-weight: 500;
            color: var(--c-mid);
            text-decoration: none;
        }
        .mobile-menu a:hover { background: #f0f9ff; color: var(--c-sky); }
    }
    </style>
</head>
<body>

<!-- NAVBAR -->
<div class="client-nav">
    <a href="index.php" class="client-brand">
        <div class="client-brand-icon"><i class="fas fa-plane-departure"></i></div>
        <?= APP_NAME ?>
    </a>

    <div class="client-nav-links">
        <a href="index.php" class="<?= $currentPage === 'index' ? 'active' : '' ?>">
            <i class="fas fa-home me-1"></i>Accueil
        </a>
        <a href="destinations.php" class="<?= $currentPage === 'destinations' ? 'active' : '' ?>">
            <i class="fas fa-map-marked-alt me-1"></i>Destinations
        </a>
        <a href="voyages.php" class="<?= $currentPage === 'voyages' ? 'active' : '' ?>">
            <i class="fas fa-plane me-1"></i>Voyages
        </a>
        <?php if ($isLoggedIn): ?>
        <a href="mes_reservations.php" class="<?= $currentPage === 'mes_reservations' ? 'active' : '' ?>">
            <i class="fas fa-ticket-alt me-1"></i>Mes réservations
        </a>
        <?php endif; ?>
    </div>

    <div class="client-nav-right">
        <?php if ($isLoggedIn): ?>
            <?php
            $initials = strtoupper(substr($_SESSION['client_prenom'] ?? 'C', 0, 1) . substr($_SESSION['client_nom'] ?? 'L', 0, 1));
            ?>
            <div class="client-user-pill">
                <div class="client-user-avatar"><?= $initials ?></div>
                <?= htmlspecialchars($_SESSION['client_prenom'] . ' ' . $_SESSION['client_nom']) ?>
            </div>
            <a href="logout_client.php" class="btn-client-logout">
                <i class="fas fa-sign-out-alt"></i>
                <span class="d-none d-sm-inline">Déconnexion</span>
            </a>
        <?php elseif ($currentPage !== 'login_client'): ?>
            <a href="login_client.php" class="btn-client-primary">
                <i class="fas fa-user"></i>Connexion / Inscription
            </a>
        <?php else: ?>
            <span class="btn-client-primary" style="opacity:.6;cursor:default;pointer-events:none;">
                <i class="fas fa-user"></i>Connexion / Inscription
            </span>
        <?php endif; ?>
    </div>

    <!-- Burger mobile -->
    <button class="nav-burger ms-2" onclick="toggleMobileMenu()">
        <i class="fas fa-bars"></i>
    </button>
</div>

<!-- MENU MOBILE -->
<div class="mobile-menu" id="mobileMenu">
    <a href="index.php"><i class="fas fa-home me-2"></i>Accueil</a>
    <a href="destinations.php"><i class="fas fa-map-marked-alt me-2"></i>Destinations</a>
    <a href="voyages.php"><i class="fas fa-plane me-2"></i>Voyages</a>
    <?php if ($isLoggedIn): ?>
    <a href="mes_reservations.php"><i class="fas fa-ticket-alt me-2"></i>Mes réservations</a>
    <a href="logout_client.php" style="color:#ef4444;"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a>
    <?php elseif ($currentPage !== 'login_client'): ?>
    <a href="login_client.php" style="color:var(--c-sky);"><i class="fas fa-user me-2"></i>Connexion / Inscription</a>
    <?php endif; ?>
</div>

<div class="client-main">
<?php
// Affiche les messages flash
if (!empty($_SESSION['flash'])) {
    $f = $_SESSION['flash'];
    $icons = ['success' => 'check-circle', 'danger' => 'exclamation-triangle', 'info' => 'info-circle'];
    $icon  = $icons[$f['type']] ?? 'info-circle';
    echo "<div class='container' style='max-width:1140px;padding-top:20px;'>
            <div class='flash-bar flash-{$f['type']}'>
                <i class='fas fa-{$icon}'></i>
                <span>{$f['message']}</span>
            </div>
          </div>";
    unset($_SESSION['flash']);
}
?>

<script>
function toggleMobileMenu() {
    document.getElementById('mobileMenu').classList.toggle('open');
}
</script>
