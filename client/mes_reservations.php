<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['client_id'])) {
    $_SESSION['flash'] = ['type' => 'info', 'message' => 'Connectez-vous pour voir vos réservations.'];
    header('Location: login_client.php'); exit;
}

$clientId = $_SESSION['client_id'];
$reservations = $pdo->prepare("
    SELECT r.*, v.nom as nom_voyage, v.date_depart, v.date_retour, v.transport, v.prix,
           d.pays, d.ville, d.image_url
    FROM reservation r
    JOIN voyage v ON v.id_voyage = r.id_voyage
    JOIN destination d ON d.id_destination = v.id_destination
    WHERE r.id_client = ?
    ORDER BY r.date_resa DESC
");
$reservations->execute([$clientId]);
$reservations = $reservations->fetchAll();

$pageTitle = 'Mes réservations';
require_once 'includes/header.php';
?>
<style>
.my-wrap { max-width: 860px; margin: 0 auto; padding: 36px 24px; }
.page-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 28px; flex-wrap: wrap; gap: 12px; }
.page-head h1 { font-size: 24px; margin: 0; }

.resa-card {
    background: var(--c-white); border-radius: var(--radius);
    box-shadow: var(--shadow); margin-bottom: 16px; overflow: hidden;
    display: flex; transition: box-shadow .2s;
}
.resa-card:hover { box-shadow: var(--shadow-md); }
.resa-img { width: 160px; min-height: 140px; background-size: cover; background-position: center; flex-shrink: 0; }
.resa-body { padding: 18px 20px; flex: 1; display: flex; align-items: center; gap: 20px; flex-wrap: wrap; }
.resa-info  { flex: 1; min-width: 180px; }
.resa-dest  { font-size: 12px; font-weight: 600; color: var(--c-sky); margin-bottom: 4px; }
.resa-name  { font-size: 17px; font-weight: 700; color: var(--c-dark); margin-bottom: 10px; }
.resa-meta  { display: flex; flex-wrap: wrap; gap: 10px; }
.resa-chip  { display: flex; align-items: center; gap: 5px; font-size: 12.5px; color: var(--c-muted); }
.resa-chip i { color: var(--c-sky); font-size: 11px; }
.resa-right { display: flex; flex-direction: column; align-items: flex-end; gap: 10px; flex-shrink: 0; }
.resa-total { font-size: 18px; font-weight: 800; color: var(--c-dark); }
.resa-total small { font-size: 11px; font-weight: 400; color: var(--c-muted); display: block; text-align: right; }

.statut-badge { padding: 5px 12px; border-radius: 100px; font-size: 12px; font-weight: 700; }
.statut-Confirmée  { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
.statut-En.attente { background: #fffbeb; color: #b45309; border: 1px solid #fcd34d; }
.statut-Annulée    { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
.statut-Terminée   { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

.resa-ref { font-size: 11px; color: var(--c-muted); }

@media (max-width: 640px) {
    .resa-card { flex-direction: column; }
    .resa-img  { width: 100%; height: 160px; }
    .resa-body { flex-direction: column; align-items: flex-start; }
    .resa-right { align-items: flex-start; }
}
</style>

<div class="my-wrap">
    <div class="page-head">
        <div>
            <h1><i class="fas fa-ticket-alt me-2" style="color:var(--c-sky);"></i>Mes réservations</h1>
            <p style="color:var(--c-muted);margin:4px 0 0;font-size:14px;">Bonjour <?= htmlspecialchars($_SESSION['client_prenom']) ?> — <?= count($reservations) ?> réservation(s)</p>
        </div>
        <a href="voyages.php" class="btn-client-primary">
            <i class="fas fa-plus"></i> Nouvelle réservation
        </a>
    </div>

    <?php if (empty($reservations)): ?>
    <div style="background:var(--c-white);border-radius:var(--radius);padding:60px 20px;text-align:center;box-shadow:var(--shadow);">
        <i class="fas fa-ticket-alt" style="font-size:44px;color:#e2e8f0;margin-bottom:16px;display:block;"></i>
        <h3 style="color:var(--c-muted);font-weight:600;">Aucune réservation pour le moment</h3>
        <p style="color:var(--c-muted);margin-bottom:20px;">Explorez nos voyages et réservez votre prochaine aventure !</p>
        <a href="voyages.php" class="btn-client-primary">Voir les voyages disponibles</a>
    </div>
    <?php else: ?>
    <?php foreach ($reservations as $r):
        $bg   = $r['image_url'] ? "background-image:url('{$r['image_url']}');" : "background:linear-gradient(135deg,#0369a1,#0f172a);";
        $dep  = new DateTime($r['date_depart']);
        $ret  = new DateTime($r['date_retour']);
        $statClass = 'statut-' . str_replace(' ', '.', $r['statut']);
    ?>
    <div class="resa-card">
        <div class="resa-img" style="<?= $bg ?>"></div>
        <div class="resa-body">
            <div class="resa-info">
                <div class="resa-dest"><i class="fas fa-map-marker-alt me-1"></i><?= $r['ville'] ?>, <?= $r['pays'] ?></div>
                <div class="resa-name"><?= htmlspecialchars($r['nom_voyage']) ?></div>
                <div class="resa-meta">
                    <span class="resa-chip"><i class="fas fa-calendar-alt"></i><?= $dep->format('d/m/Y') ?> → <?= $ret->format('d/m/Y') ?></span>
                    <span class="resa-chip"><i class="fas fa-users"></i><?= $r['nb_personnes'] ?> personne(s)</span>
                    <span class="resa-chip"><i class="fas fa-plane"></i><?= $r['transport'] ?></span>
                </div>
            </div>
            <div class="resa-right">
                <span class="statut-badge <?= $statClass ?>"><?= $r['statut'] ?></span>
                <div class="resa-total">
                    <?= number_format($r['total'],0,',',' ') ?> FCFA
                    <small><?= $r['nb_personnes'] ?> × <?= number_format($r['prix'],0,',',' ') ?></small>
                </div>
                <span class="resa-ref">Réf. #<?= str_pad($r['id_reservation'],4,'0',STR_PAD_LEFT) ?></span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
