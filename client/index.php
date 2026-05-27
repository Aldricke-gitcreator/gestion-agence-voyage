<?php
session_start();
require_once '../config/database.php';
$pageTitle = 'Découvrez le monde';

// Destinations vedettes (les 6 premières)
$destinations = $pdo->query("
    SELECT d.*, COUNT(v.id_voyage) as nb_voyages
    FROM destination d
    LEFT JOIN voyage v ON v.id_destination = d.id_destination
    GROUP BY d.id_destination
    ORDER BY nb_voyages DESC
    LIMIT 6
")->fetchAll();

// Voyages disponibles (prochains départs)
$voyages = $pdo->query("
    SELECT v.*, d.pays, d.ville, d.image_url, d.description as desc_dest
    FROM voyage v
    JOIN destination d ON d.id_destination = v.id_destination
    WHERE v.places_dispo > 0 AND v.date_depart >= CURDATE()
    ORDER BY v.date_depart ASC
    LIMIT 4
")->fetchAll();

require_once 'includes/header.php';
?>

<style>
/* ── HERO ── */
.hero {
    background:
        linear-gradient(135deg, rgba(3,105,161,.85) 0%, rgba(15,23,42,.75) 100%),
        url('https://images.unsplash.com/photo-1488646953014-85cb44e25828?w=1600&q=80') center/cover no-repeat;
    min-height: 540px;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: #fff;
    padding: 60px 20px;
}
.hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: rgba(255,255,255,.15);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,.25);
    border-radius: 100px;
    padding: 6px 16px;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 20px;
}
.hero h1 {
    font-size: clamp(2rem, 5vw, 3.2rem);
    font-weight: 800;
    color: #fff;
    line-height: 1.15;
    margin-bottom: 16px;
    letter-spacing: -.03em;
}
.hero p { font-size: 17px; color: rgba(255,255,255,.85); max-width: 520px; margin: 0 auto 32px; }

/* ── Barre de recherche hero ── */
.hero-search {
    background: rgba(255,255,255,.12);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,.25);
    border-radius: 100px;
    padding: 8px 8px 8px 24px;
    display: inline-flex;
    align-items: center;
    gap: 12px;
    max-width: 440px;
    width: 100%;
}
.hero-search input {
    flex: 1;
    background: none;
    border: none;
    outline: none;
    color: #fff;
    font-size: 14.5px;
    font-family: 'Inter', sans-serif;
}
.hero-search input::placeholder { color: rgba(255,255,255,.6); }
.hero-search-btn {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: #fff;
    border: none;
    border-radius: 100px;
    padding: 10px 22px;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: opacity .2s;
}
.hero-search-btn:hover { opacity: .88; }

/* ── STATS BAND ── */
.stats-band {
    background: var(--c-white);
    border-bottom: 1px solid var(--c-border);
    padding: 20px 32px;
}
.stats-grid {
    max-width: 1140px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 0;
}
.stat-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 24px;
    border-right: 1px solid var(--c-border);
}
.stat-item:last-child { border-right: none; }
.stat-icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}
.stat-icon.sky   { background: #f0f9ff; color: var(--c-sky); }
.stat-icon.sand  { background: #fffbeb; color: #d97706; }
.stat-icon.leaf  { background: #f0fdf4; color: var(--c-leaf); }
.stat-value { font-size: 22px; font-weight: 800; color: var(--c-dark); font-family: 'Plus Jakarta Sans', sans-serif; }
.stat-label { font-size: 12.5px; color: var(--c-muted); }

/* ── SECTION TITLES ── */
.section-wrap { max-width: 1140px; margin: 0 auto; padding: 56px 24px; }
.section-header { margin-bottom: 32px; }
.section-tag {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .8px;
    text-transform: uppercase;
    color: var(--c-sky);
    margin-bottom: 8px;
}
.section-tag::before {
    content: '';
    width: 20px;
    height: 2px;
    background: var(--c-sky);
    border-radius: 2px;
}
.section-title { font-size: 28px; color: var(--c-dark); margin-bottom: 6px; }
.section-sub   { color: var(--c-muted); font-size: 15px; }

/* ── DESTINATION CARDS ── */
.dest-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
.dest-card {
    border-radius: var(--radius);
    overflow: hidden;
    background: var(--c-white);
    box-shadow: var(--shadow);
    transition: transform .25s, box-shadow .25s;
    cursor: pointer;
    text-decoration: none;
    display: block;
    color: inherit;
}
.dest-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-lg); text-decoration: none; color: inherit; }
.dest-card-img {
    height: 200px;
    background-size: cover;
    background-position: center;
    position: relative;
}
.dest-card-img::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(15,23,42,.7) 0%, transparent 50%);
}
.dest-card-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 16px;
    color: #fff;
    z-index: 2;
}
.dest-card-country { font-size: 11px; font-weight: 600; opacity: .8; text-transform: uppercase; letter-spacing: .6px; }
.dest-card-city    { font-size: 20px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; line-height: 1.2; }
.dest-card-body { padding: 16px; }
.dest-card-desc    { font-size: 13.5px; color: var(--c-muted); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; margin-bottom: 14px; }
.dest-card-footer  { display: flex; align-items: center; justify-content: space-between; }
.dest-card-voyages { font-size: 12.5px; font-weight: 600; color: var(--c-sky); }
.dest-card-btn {
    padding: 6px 14px;
    background: #f0f9ff;
    color: var(--c-sky);
    border-radius: 6px;
    font-size: 12.5px;
    font-weight: 600;
    border: 1.5px solid #bae6fd;
    transition: background .15s;
}
.dest-card:hover .dest-card-btn { background: var(--c-sky); color: #fff; border-color: var(--c-sky); }

/* ── VOYAGE CARDS ── */
.voyage-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 20px; }
.voyage-card {
    background: var(--c-white);
    border-radius: var(--radius);
    overflow: hidden;
    box-shadow: var(--shadow);
    transition: transform .25s, box-shadow .25s;
    display: flex;
    flex-direction: column;
}
.voyage-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-lg); }
.voyage-card-img {
    height: 170px;
    background-size: cover;
    background-position: center;
    position: relative;
}
.voyage-card-badge {
    position: absolute;
    top: 12px;
    left: 12px;
    background: rgba(14,165,233,.9);
    backdrop-filter: blur(6px);
    color: #fff;
    font-size: 11.5px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 100px;
}
.voyage-card-badge.sold   { background: rgba(239,68,68,.9); }
.voyage-card-body { padding: 16px; flex: 1; display: flex; flex-direction: column; }
.voyage-card-name { font-size: 16px; font-weight: 700; margin-bottom: 8px; color: var(--c-dark); }
.voyage-card-meta { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
.voyage-meta-item { display: flex; align-items: center; gap: 5px; font-size: 12.5px; color: var(--c-muted); }
.voyage-meta-item i { color: var(--c-sky); font-size: 11px; }
.voyage-card-footer { margin-top: auto; display: flex; align-items: center; justify-content: space-between; padding-top: 14px; border-top: 1px solid var(--c-border); }
.voyage-price { font-size: 17px; font-weight: 800; color: var(--c-dark); font-family: 'Plus Jakarta Sans', sans-serif; }
.voyage-price-label { font-size: 11px; color: var(--c-muted); font-weight: 400; }
.btn-reserver {
    padding: 8px 16px;
    background: linear-gradient(135deg, var(--c-sky), var(--c-ocean));
    color: #fff;
    border: none;
    border-radius: var(--radius-sm);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    transition: opacity .2s, transform .15s;
    box-shadow: 0 2px 10px rgba(14,165,233,.3);
}
.btn-reserver:hover { opacity: .9; transform: translateY(-1px); color: #fff; text-decoration: none; }
.btn-reserver:disabled, .btn-complet {
    background: #e2e8f0;
    color: #94a3b8;
    cursor: not-allowed;
    box-shadow: none;
}

/* ── CTA BAND ── */
.cta-band {
    background: linear-gradient(135deg, #0369a1 0%, #0f172a 100%);
    padding: 60px 24px;
    text-align: center;
    color: #fff;
}
.cta-band h2 { font-size: 28px; color: #fff; margin-bottom: 12px; }
.cta-band p  { color: rgba(255,255,255,.75); margin-bottom: 28px; font-size: 16px; }

@media (max-width: 640px) {
    .stats-grid { grid-template-columns: 1fr; }
    .stat-item  { border-right: none; border-bottom: 1px solid var(--c-border); }
    .dest-grid, .voyage-grid { grid-template-columns: 1fr; }
}
</style>

<!-- HERO -->
<div class="hero">
    <div>
        <div class="hero-badge">
            <i class="fas fa-globe"></i>
            <?= count($destinations) ?> destinations disponibles
        </div>
        <h1>Le monde vous attend,<br>partez l'explorer</h1>
        <p>Réservez votre prochain voyage en quelques clics. Des destinations uniques, des prix imbattables.</p>

        <!-- Barre de recherche rapide -->
        <form action="voyages.php" method="GET">
            <div class="hero-search">
                <i class="fas fa-search" style="color:rgba(255,255,255,.6);font-size:15px;"></i>
                <input type="text" name="q" placeholder="Pays, ville ou nom du voyage…">
                <button type="submit" class="hero-search-btn">
                    <i class="fas fa-search me-1"></i> Rechercher
                </button>
            </div>
        </form>
    </div>
</div>

<!-- STATS -->
<div class="stats-band">
    <div class="stats-grid">
        <?php
        $nbDests   = $pdo->query("SELECT COUNT(*) FROM destination")->fetchColumn();
        $nbVoyages = $pdo->query("SELECT COUNT(*) FROM voyage WHERE date_depart >= CURDATE() AND places_dispo > 0")->fetchColumn();
        $nbClients = $pdo->query("SELECT COUNT(*) FROM client")->fetchColumn();
        ?>
        <div class="stat-item">
            <div class="stat-icon sky"><i class="fas fa-map-marked-alt"></i></div>
            <div>
                <div class="stat-value"><?= $nbDests ?></div>
                <div class="stat-label">Destinations</div>
            </div>
        </div>
        <div class="stat-item">
            <div class="stat-icon sand"><i class="fas fa-plane"></i></div>
            <div>
                <div class="stat-value"><?= $nbVoyages ?></div>
                <div class="stat-label">Voyages disponibles</div>
            </div>
        </div>
        <div class="stat-item">
            <div class="stat-icon leaf"><i class="fas fa-users"></i></div>
            <div>
                <div class="stat-value"><?= $nbClients ?>+</div>
                <div class="stat-label">Voyageurs satisfaits</div>
            </div>
        </div>
    </div>
</div>

<!-- DESTINATIONS VEDETTES -->
<div class="section-wrap">
    <div class="section-header">
        <div class="section-tag"><i class="fas fa-star"></i>Destinations populaires</div>
        <h2 class="section-title">Explorez nos destinations</h2>
        <p class="section-sub">Des endroits soigneusement sélectionnés pour des expériences inoubliables.</p>
    </div>

    <div class="dest-grid">
    <?php foreach ($destinations as $dest): ?>
        <?php
        $bg = $dest['image_url']
            ? "background-image:url('{$dest['image_url']}');"
            : "background:linear-gradient(135deg,#0369a1,#0f172a);";
        ?>
        <a href="destinations.php?id=<?= $dest['id_destination'] ?>" class="dest-card">
            <div class="dest-card-img" style="<?= $bg ?>">
                <div class="dest-card-overlay">
                    <div class="dest-card-country"><?= htmlspecialchars($dest['pays']) ?></div>
                    <div class="dest-card-city"><?= htmlspecialchars($dest['ville']) ?></div>
                </div>
            </div>
            <div class="dest-card-body">
                <p class="dest-card-desc"><?= htmlspecialchars($dest['description']) ?></p>
                <div class="dest-card-footer">
                    <span class="dest-card-voyages">
                        <i class="fas fa-plane me-1"></i><?= $dest['nb_voyages'] ?> voyage(s)
                    </span>
                    <span class="dest-card-btn">Voir les voyages →</span>
                </div>
            </div>
        </a>
    <?php endforeach; ?>
    </div>

    <div style="text-align:center;margin-top:28px;">
        <a href="destinations.php" class="btn-client-primary">
            <i class="fas fa-globe"></i> Voir toutes les destinations
        </a>
    </div>
</div>

<!-- PROCHAINS DÉPARTS -->
<div style="background:var(--c-light);">
<div class="section-wrap">
    <div class="section-header">
        <div class="section-tag"><i class="fas fa-calendar"></i>Départs imminents</div>
        <h2 class="section-title">Prochains voyages disponibles</h2>
        <p class="section-sub">Places limitées — réservez avant qu'il soit trop tard !</p>
    </div>

    <div class="voyage-grid">
    <?php foreach ($voyages as $v): ?>
        <?php
        $bg = $v['image_url']
            ? "background-image:url('{$v['image_url']}');"
            : "background:linear-gradient(135deg,#0369a1,#0f172a);";
        $depart  = new DateTime($v['date_depart']);
        $retour  = new DateTime($v['date_retour']);
        $duree   = $depart->diff($retour)->days;
        $iconT   = ['Avion'=>'plane','Bus'=>'bus','Train'=>'train','Bateau'=>'ship','Voiture'=>'car'];
        $icT     = $iconT[$v['transport']] ?? 'route';
        ?>
        <div class="voyage-card">
            <div class="voyage-card-img" style="<?= $bg ?>">
                <span class="voyage-card-badge">
                    <i class="fas fa-<?= $icT ?> me-1"></i><?= htmlspecialchars($v['transport']) ?>
                </span>
            </div>
            <div class="voyage-card-body">
                <div class="voyage-card-name"><?= htmlspecialchars($v['nom']) ?></div>
                <div class="voyage-card-meta">
                    <span class="voyage-meta-item"><i class="fas fa-map-marker-alt"></i><?= $v['ville'] ?>, <?= $v['pays'] ?></span>
                    <span class="voyage-meta-item"><i class="fas fa-calendar-alt"></i><?= $depart->format('d/m/Y') ?></span>
                    <span class="voyage-meta-item"><i class="fas fa-clock"></i><?= $duree ?> jours</span>
                    <span class="voyage-meta-item"><i class="fas fa-users"></i><?= $v['places_dispo'] ?> places</span>
                </div>
                <div class="voyage-card-footer">
                    <div>
                        <div class="voyage-price"><?= number_format($v['prix'], 0, ',', ' ') ?> <span style="font-size:12px;font-weight:400;">FCFA</span></div>
                        <div class="voyage-price-label">par personne</div>
                    </div>
                    <a href="reserver.php?id=<?= $v['id_voyage'] ?>" class="btn-reserver">
                        Réserver <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>

    <div style="text-align:center;margin-top:28px;">
        <a href="voyages.php" class="btn-client-primary">
            <i class="fas fa-plane"></i> Tous les voyages
        </a>
    </div>
</div>
</div>

<!-- CTA INSCRIPTION -->
<?php if (!isset($_SESSION['client_id'])): ?>
<div class="cta-band">
    <h2>Prêt(e) à partir à l'aventure ?</h2>
    <p>Créez votre compte gratuitement et gérez toutes vos réservations en un seul endroit.</p>
    <a href="login_client.php?mode=register" class="btn-client-primary" style="font-size:15px;padding:12px 28px;">
        <i class="fas fa-user-plus"></i> Créer mon compte gratuit
    </a>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
