<?php
session_start();
require_once '../config/database.php';

$id = $_GET['id'] ?? null;

// VUE DÉTAIL D'UNE DESTINATION
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM destination WHERE id_destination = ?");
    $stmt->execute([$id]);
    $dest = $stmt->fetch();
    if (!$dest) { header('Location: destinations.php'); exit; }

    $voyages = $pdo->prepare("
        SELECT * FROM voyage
        WHERE id_destination = ? AND date_depart >= CURDATE()
        ORDER BY date_depart ASC
    ");
    $voyages->execute([$id]);
    $voyages = $voyages->fetchAll();
    $pageTitle = $dest['ville'] . ', ' . $dest['pays'];
} else {
    // LISTE DE TOUTES LES DESTINATIONS
    $search = trim($_GET['q'] ?? '');
    $sql    = "SELECT d.*, COUNT(v.id_voyage) as nb_voyages FROM destination d LEFT JOIN voyage v ON v.id_destination = d.id_destination AND v.date_depart >= CURDATE()";
    $params = [];
    if ($search) {
        $sql    .= " WHERE d.pays LIKE ? OR d.ville LIKE ?";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    $sql .= " GROUP BY d.id_destination ORDER BY nb_voyages DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $destinations = $stmt->fetchAll();
    $pageTitle = 'Destinations';
}

require_once 'includes/header.php';
?>
<style>
.page-wrap { max-width: 1140px; margin: 0 auto; padding: 40px 24px; }
.page-hero {
    background: linear-gradient(135deg, #0369a1, #0f172a);
    color: #fff;
    padding: 44px 32px;
    border-radius: var(--radius);
    margin-bottom: 32px;
    position: relative;
    overflow: hidden;
}
.page-hero::before {
    content: '';
    position: absolute;
    right: -40px; top: -40px;
    width: 200px; height: 200px;
    border-radius: 50%;
    background: rgba(255,255,255,.05);
}
.page-hero h1 { font-size: 26px; color: #fff; margin-bottom: 6px; }
.page-hero p  { color: rgba(255,255,255,.75); margin: 0; }

.search-bar {
    display: flex; gap: 10px; margin-bottom: 28px;
}
.search-bar input {
    flex: 1; padding: 11px 16px; border: 1.5px solid var(--c-border);
    border-radius: var(--radius-sm); font-size: 14px; outline: none;
    font-family: 'Inter', sans-serif; transition: border-color .2s;
}
.search-bar input:focus { border-color: var(--c-sky); }
.search-bar button {
    padding: 11px 22px; background: var(--c-sky); color: #fff;
    border: none; border-radius: var(--radius-sm); font-weight: 600;
    cursor: pointer; font-size: 14px; transition: opacity .2s;
}
.search-bar button:hover { opacity: .88; }

/* GRILLE DESTINATIONS */
.dest-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
.dest-card {
    border-radius: var(--radius); overflow: hidden;
    background: var(--c-white); box-shadow: var(--shadow);
    transition: transform .25s, box-shadow .25s;
    text-decoration: none; display: block; color: inherit;
}
.dest-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-lg); color: inherit; text-decoration: none; }
.dest-img { height: 200px; background-size: cover; background-position: center; position: relative; }
.dest-img::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to top, rgba(15,23,42,.65) 0%, transparent 55%); }
.dest-overlay { position: absolute; bottom: 0; left: 0; right: 0; padding: 16px; color: #fff; z-index: 2; }
.dest-pays { font-size: 11px; font-weight: 600; opacity: .8; text-transform: uppercase; }
.dest-ville { font-size: 20px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; }
.dest-body  { padding: 16px; }
.dest-desc  { font-size: 13.5px; color: var(--c-muted); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; margin-bottom: 14px; }
.dest-foot  { display: flex; align-items: center; justify-content: space-between; }
.dest-nb    { font-size: 12.5px; font-weight: 600; color: var(--c-sky); }
.dest-btn   { padding: 6px 14px; background: #f0f9ff; color: var(--c-sky); border-radius: 6px; font-size: 12.5px; font-weight: 600; border: 1.5px solid #bae6fd; }
.dest-card:hover .dest-btn { background: var(--c-sky); color: #fff; border-color: var(--c-sky); }

/* DÉTAIL */
.detail-hero {
    height: 320px; border-radius: var(--radius); overflow: hidden;
    background-size: cover; background-position: center;
    position: relative; margin-bottom: 28px;
}
.detail-hero::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to top, rgba(15,23,42,.7) 30%, transparent 70%); }
.detail-hero-content { position: absolute; bottom: 0; left: 0; right: 0; padding: 28px; color: #fff; z-index: 2; }
.detail-pays  { font-size: 13px; opacity: .8; text-transform: uppercase; letter-spacing: .6px; font-weight: 600; }
.detail-ville { font-size: 34px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; color: #fff; }

.voyage-list { display: flex; flex-direction: column; gap: 16px; }
.voyage-row {
    background: var(--c-white); border-radius: var(--radius); padding: 20px 24px;
    box-shadow: var(--shadow); display: flex; align-items: center; gap: 20px;
    flex-wrap: wrap; transition: box-shadow .2s;
}
.voyage-row:hover { box-shadow: var(--shadow-md); }
.voyage-row-name { font-size: 17px; font-weight: 700; color: var(--c-dark); flex: 1; min-width: 180px; }
.voyage-row-meta { display: flex; flex-wrap: wrap; gap: 14px; flex: 2; }
.meta-chip { display: flex; align-items: center; gap: 6px; font-size: 13px; color: var(--c-muted); }
.meta-chip i { color: var(--c-sky); font-size: 12px; }
.voyage-row-right { display: flex; align-items: center; gap: 16px; flex-shrink: 0; }
.prix-big { font-size: 20px; font-weight: 800; color: var(--c-dark); white-space: nowrap; }

@media (max-width: 640px) {
    .dest-grid { grid-template-columns: 1fr; }
    .voyage-row { flex-direction: column; align-items: flex-start; }
    .voyage-row-right { width: 100%; justify-content: space-between; }
}
</style>

<div class="page-wrap">

<?php if ($id && $dest): ?>
    <!-- ── VUE DÉTAIL DESTINATION ── -->
    <a href="destinations.php" style="display:inline-flex;align-items:center;gap:6px;font-size:14px;font-weight:600;color:var(--c-muted);text-decoration:none;margin-bottom:20px;">
        <i class="fas fa-arrow-left"></i> Retour aux destinations
    </a>

    <div class="detail-hero" style="background-image:url('<?= htmlspecialchars($dest['image_url'] ?? '') ?>');">
        <div class="detail-hero-content">
            <div class="detail-pays"><?= htmlspecialchars($dest['pays']) ?></div>
            <div class="detail-ville"><?= htmlspecialchars($dest['ville']) ?></div>
        </div>
    </div>

    <div style="background:var(--c-white);border-radius:var(--radius);padding:24px;box-shadow:var(--shadow);margin-bottom:32px;">
        <h3 style="margin-bottom:8px;">À propos de <?= htmlspecialchars($dest['ville']) ?></h3>
        <p style="color:var(--c-muted);font-size:15px;line-height:1.8;margin:0;"><?= htmlspecialchars($dest['description']) ?></p>
    </div>

    <h3 style="margin-bottom:16px;"><i class="fas fa-plane me-2" style="color:var(--c-sky);"></i>
        Voyages disponibles pour <?= htmlspecialchars($dest['ville']) ?>
    </h3>

    <?php if (empty($voyages)): ?>
        <div style="background:var(--c-white);border-radius:var(--radius);padding:40px;text-align:center;box-shadow:var(--shadow);">
            <i class="fas fa-plane-slash" style="font-size:36px;color:#e2e8f0;margin-bottom:12px;display:block;"></i>
            <p style="color:var(--c-muted);">Aucun voyage disponible pour cette destination pour le moment.</p>
            <a href="voyages.php" class="btn-client-primary mt-2">Voir tous les voyages</a>
        </div>
    <?php else: ?>
    <div class="voyage-list">
    <?php foreach ($voyages as $v):
        $dep  = new DateTime($v['date_depart']);
        $ret  = new DateTime($v['date_retour']);
        $dur  = $dep->diff($ret)->days;
        $iconT = ['Avion'=>'plane','Bus'=>'bus','Train'=>'train','Bateau'=>'ship','Voiture'=>'car'];
        $icT   = $iconT[$v['transport']] ?? 'route';
    ?>
    <div class="voyage-row">
        <div>
            <div class="voyage-row-name"><?= htmlspecialchars($v['nom']) ?></div>
            <span style="font-size:12px;color:var(--c-sky);font-weight:600;">
                <i class="fas fa-<?= $icT ?> me-1"></i><?= $v['transport'] ?>
            </span>
        </div>
        <div class="voyage-row-meta">
            <span class="meta-chip"><i class="fas fa-calendar"></i><?= $dep->format('d/m/Y') ?> → <?= $ret->format('d/m/Y') ?></span>
            <span class="meta-chip"><i class="fas fa-clock"></i><?= $dur ?> jours</span>
            <span class="meta-chip"><i class="fas fa-users"></i><?= $v['places_dispo'] ?> places</span>
        </div>
        <div class="voyage-row-right">
            <div>
                <div class="prix-big"><?= number_format($v['prix'],0,',',' ') ?> FCFA</div>
                <div style="font-size:11px;color:var(--c-muted);">par personne</div>
            </div>
            <?php if ($v['places_dispo'] > 0): ?>
            <a href="reserver.php?id=<?= $v['id_voyage'] ?>" class="btn-reserver">
                Réserver <i class="fas fa-arrow-right ms-1"></i>
            </a>
            <?php else: ?>
            <span class="btn-reserver btn-complet">Complet</span>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>

<?php else: ?>
    <!-- ── LISTE DESTINATIONS ── -->
    <div class="page-hero">
        <h1><i class="fas fa-map-marked-alt me-2"></i>Toutes nos destinations</h1>
        <p>Découvrez <?= count($destinations) ?> destinations à travers le monde</p>
    </div>

    <form method="GET" class="search-bar">
        <input type="text" name="q" placeholder="Rechercher un pays ou une ville…" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
        <button type="submit"><i class="fas fa-search me-1"></i>Rechercher</button>
        <?php if (!empty($_GET['q'])): ?>
        <a href="destinations.php" style="padding:11px 16px;background:#f1f5f9;color:var(--c-mid);border-radius:var(--radius-sm);font-size:13px;font-weight:600;text-decoration:none;">×</a>
        <?php endif; ?>
    </form>

    <?php if (empty($destinations)): ?>
        <div style="text-align:center;padding:60px 20px;color:var(--c-muted);">
            <i class="fas fa-search" style="font-size:36px;opacity:.2;margin-bottom:12px;display:block;"></i>
            Aucune destination trouvée pour "<?= htmlspecialchars($_GET['q'] ?? '') ?>".
        </div>
    <?php else: ?>
    <div class="dest-grid">
    <?php foreach ($destinations as $d):
        $bg = $d['image_url'] ? "background-image:url('{$d['image_url']}');" : "background:linear-gradient(135deg,#0369a1,#0f172a);";
    ?>
        <a href="destinations.php?id=<?= $d['id_destination'] ?>" class="dest-card">
            <div class="dest-img" style="<?= $bg ?>">
                <div class="dest-overlay">
                    <div class="dest-pays"><?= htmlspecialchars($d['pays']) ?></div>
                    <div class="dest-ville"><?= htmlspecialchars($d['ville']) ?></div>
                </div>
            </div>
            <div class="dest-body">
                <p class="dest-desc"><?= htmlspecialchars($d['description']) ?></p>
                <div class="dest-foot">
                    <span class="dest-nb"><i class="fas fa-plane me-1"></i><?= $d['nb_voyages'] ?> voyage(s)</span>
                    <span class="dest-btn">Explorer →</span>
                </div>
            </div>
        </a>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>
<?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
