<?php
session_start();
require_once '../config/database.php';
$pageTitle = 'Nos Voyages';

$q    = trim($_GET['q'] ?? '');
$pays = trim($_GET['pays'] ?? '');
$sort = $_GET['sort'] ?? 'date';

$sql = "SELECT v.*, d.pays, d.ville, d.image_url
        FROM voyage v
        JOIN destination d ON d.id_destination = v.id_destination
        WHERE v.date_depart >= CURDATE()";
$params = [];

if ($q) {
    $sql    .= " AND (v.nom LIKE ? OR d.pays LIKE ? OR d.ville LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($pays) {
    $sql    .= " AND d.pays = ?";
    $params[] = $pays;
}
$sql .= match($sort) {
    'prix_asc'  => " ORDER BY v.prix ASC",
    'prix_desc' => " ORDER BY v.prix DESC",
    default     => " ORDER BY v.date_depart ASC",
};

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$voyages = $stmt->fetchAll();

$paysList = $pdo->query("SELECT DISTINCT d.pays FROM destination d JOIN voyage v ON v.id_destination = d.id_destination WHERE v.date_depart >= CURDATE() ORDER BY d.pays")->fetchAll(PDO::FETCH_COLUMN);

require_once 'includes/header.php';
?>
<style>
.page-wrap { max-width: 1140px; margin: 0 auto; padding: 40px 24px; }
.filter-bar {
    background: var(--c-white); border-radius: var(--radius);
    padding: 20px 24px; box-shadow: var(--shadow); margin-bottom: 28px;
    display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;
}
.filter-group { display: flex; flex-direction: column; gap: 5px; flex: 1; min-width: 160px; }
.filter-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: var(--c-muted); }
.filter-input, .filter-select {
    padding: 9px 12px; border: 1.5px solid var(--c-border);
    border-radius: var(--radius-sm); font-size: 13.5px; outline: none;
    font-family: 'Inter', sans-serif; background: var(--c-white);
    transition: border-color .2s;
}
.filter-input:focus, .filter-select:focus { border-color: var(--c-sky); }
.filter-btn {
    padding: 9px 20px; background: var(--c-sky); color: #fff; border: none;
    border-radius: var(--radius-sm); font-weight: 600; cursor: pointer; white-space: nowrap;
    font-size: 13.5px; transition: opacity .2s; align-self: flex-end;
}
.filter-btn:hover { opacity: .88; }

.results-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; flex-wrap: wrap; gap: 8px; }
.results-count  { font-size: 14px; color: var(--c-muted); }

.voyages-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
.voyage-card {
    background: var(--c-white); border-radius: var(--radius); overflow: hidden;
    box-shadow: var(--shadow); transition: transform .25s, box-shadow .25s;
    display: flex; flex-direction: column;
}
.voyage-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-lg); }
.vc-img { height: 180px; background-size: cover; background-position: center; position: relative; }
.vc-badge {
    position: absolute; top: 12px; left: 12px;
    background: rgba(3,105,161,.85); backdrop-filter: blur(4px);
    color: #fff; font-size: 11px; font-weight: 700;
    padding: 4px 10px; border-radius: 100px;
}
.vc-places {
    position: absolute; top: 12px; right: 12px;
    background: rgba(15,23,42,.7); color: #fff;
    font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 100px;
}
.vc-body { padding: 18px; flex: 1; display: flex; flex-direction: column; }
.vc-location { font-size: 12px; color: var(--c-sky); font-weight: 600; margin-bottom: 6px; }
.vc-name { font-size: 16px; font-weight: 700; color: var(--c-dark); margin-bottom: 12px; line-height: 1.3; }
.vc-meta { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
.vc-meta-row { display: flex; align-items: center; gap: 7px; font-size: 13px; color: var(--c-muted); }
.vc-meta-row i { color: var(--c-sky); width: 14px; text-align: center; }
.vc-footer { margin-top: auto; display: flex; align-items: center; justify-content: space-between; padding-top: 14px; border-top: 1px solid var(--c-border); }
.vc-price { font-size: 18px; font-weight: 800; color: var(--c-dark); }
.vc-price small { font-size: 11px; font-weight: 400; color: var(--c-muted); display: block; }
.btn-reserver {
    padding: 9px 18px; background: linear-gradient(135deg, var(--c-sky), var(--c-ocean));
    color: #fff; border: none; border-radius: var(--radius-sm); font-size: 13px; font-weight: 600;
    cursor: pointer; text-decoration: none; display: inline-block;
    transition: opacity .2s, transform .15s; box-shadow: 0 2px 10px rgba(14,165,233,.3);
}
.btn-reserver:hover { opacity: .9; transform: translateY(-1px); color: #fff; text-decoration: none; }
.btn-complet { background: #e2e8f0 !important; color: #94a3b8 !important; cursor: not-allowed !important; box-shadow: none !important; }
.btn-complet:hover { transform: none !important; }

@media (max-width: 640px) { .voyages-grid { grid-template-columns: 1fr; } }
</style>

<div class="page-wrap">
    <div style="margin-bottom:20px;">
        <h1 style="font-size:26px;margin-bottom:4px;"><i class="fas fa-plane me-2" style="color:var(--c-sky);"></i>Nos Voyages</h1>
        <p style="color:var(--c-muted);">Trouvez le voyage qui correspond à vos envies</p>
    </div>

    <!-- Filtres -->
    <form method="GET" class="filter-bar">
        <div class="filter-group" style="flex:2;min-width:200px;">
            <label class="filter-label">Recherche</label>
            <input type="text" name="q" class="filter-input" placeholder="Nom, ville, pays…" value="<?= htmlspecialchars($q) ?>">
        </div>
        <div class="filter-group">
            <label class="filter-label">Pays</label>
            <select name="pays" class="filter-select">
                <option value="">Tous les pays</option>
                <?php foreach ($paysList as $p): ?>
                <option value="<?= htmlspecialchars($p) ?>" <?= $pays === $p ? 'selected' : '' ?>><?= htmlspecialchars($p) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label class="filter-label">Trier par</label>
            <select name="sort" class="filter-select">
                <option value="date"       <?= $sort === 'date'      ? 'selected' : '' ?>>Date de départ</option>
                <option value="prix_asc"   <?= $sort === 'prix_asc'  ? 'selected' : '' ?>>Prix croissant</option>
                <option value="prix_desc"  <?= $sort === 'prix_desc' ? 'selected' : '' ?>>Prix décroissant</option>
            </select>
        </div>
        <button type="submit" class="filter-btn"><i class="fas fa-filter me-1"></i>Filtrer</button>
        <?php if ($q || $pays): ?>
        <a href="voyages.php" style="padding:9px 14px;background:#f1f5f9;color:var(--c-mid);border-radius:var(--radius-sm);font-size:13px;font-weight:600;text-decoration:none;align-self:flex-end;">✕ Réinitialiser</a>
        <?php endif; ?>
    </form>

    <div class="results-header">
        <span class="results-count"><strong><?= count($voyages) ?></strong> voyage(s) trouvé(s)</span>
    </div>

    <?php if (empty($voyages)): ?>
    <div style="background:var(--c-white);border-radius:var(--radius);padding:60px 20px;text-align:center;box-shadow:var(--shadow);">
        <i class="fas fa-plane-slash" style="font-size:40px;color:#e2e8f0;margin-bottom:16px;display:block;"></i>
        <p style="color:var(--c-muted);font-size:16px;">Aucun voyage ne correspond à votre recherche.</p>
        <a href="voyages.php" class="btn-reserver mt-2">Voir tous les voyages</a>
    </div>
    <?php else: ?>
    <div class="voyages-grid">
    <?php foreach ($voyages as $v):
        $bg   = $v['image_url'] ? "background-image:url('{$v['image_url']}');" : "background:linear-gradient(135deg,#0369a1,#0f172a);";
        $dep  = new DateTime($v['date_depart']);
        $ret  = new DateTime($v['date_retour']);
        $dur  = $dep->diff($ret)->days;
        $iconT = ['Avion'=>'plane','Bus'=>'bus','Train'=>'train','Bateau'=>'ship','Voiture'=>'car'];
        $icT   = $iconT[$v['transport']] ?? 'route';
    ?>
    <div class="voyage-card">
        <div class="vc-img" style="<?= $bg ?>">
            <span class="vc-badge"><i class="fas fa-<?= $icT ?> me-1"></i><?= $v['transport'] ?></span>
            <span class="vc-places"><i class="fas fa-users me-1"></i><?= $v['places_dispo'] ?> places</span>
        </div>
        <div class="vc-body">
            <div class="vc-location"><i class="fas fa-map-marker-alt me-1"></i><?= $v['ville'] ?>, <?= $v['pays'] ?></div>
            <div class="vc-name"><?= htmlspecialchars($v['nom']) ?></div>
            <div class="vc-meta">
                <div class="vc-meta-row"><i class="fas fa-calendar-alt"></i><span>Départ : <?= $dep->format('d/m/Y') ?></span></div>
                <div class="vc-meta-row"><i class="fas fa-calendar-check"></i><span>Retour : <?= $ret->format('d/m/Y') ?></span></div>
                <div class="vc-meta-row"><i class="fas fa-clock"></i><span><?= $dur ?> jour(s) de voyage</span></div>
            </div>
            <div class="vc-footer">
                <div class="vc-price">
                    <?= number_format($v['prix'],0,',',' ') ?> FCFA
                    <small>par personne</small>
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
    </div>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
