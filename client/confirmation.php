<?php
session_start();
require_once '../config/database.php';

$id = $_GET['id'] ?? null;
if (!$id) { header('Location: voyages.php'); exit; }

$stmt = $pdo->prepare("
    SELECT r.*, c.nom, c.prenom, c.email, c.telephone,
           v.nom as nom_voyage, v.date_depart, v.date_retour, v.transport, v.prix,
           d.pays, d.ville, d.image_url
    FROM reservation r
    JOIN client c ON c.id_client = r.id_client
    JOIN voyage v ON v.id_voyage = r.id_voyage
    JOIN destination d ON d.id_destination = v.id_destination
    WHERE r.id_reservation = ?
");
$stmt->execute([$id]);
$resa = $stmt->fetch();
if (!$resa) { header('Location: voyages.php'); exit; }

$dep = new DateTime($resa['date_depart']);
$ret = new DateTime($resa['date_retour']);
$dur = $dep->diff($ret)->days;
$pageTitle = 'Réservation confirmée !';
require_once 'includes/header.php';
?>
<style>
.confirm-wrap { max-width: 680px; margin: 50px auto; padding: 0 24px 60px; text-align: center; }
.confirm-icon {
    width: 80px; height: 80px; border-radius: 50%;
    background: linear-gradient(135deg, #10b981, #059669);
    display: flex; align-items: center; justify-content: center;
    font-size: 34px; color: #fff; margin: 0 auto 20px;
    box-shadow: 0 8px 30px rgba(16,185,129,.4);
    animation: pop .4s cubic-bezier(.34,1.56,.64,1);
}
@keyframes pop { from { transform: scale(0); opacity: 0; } to { transform: scale(1); opacity: 1; } }
.confirm-title { font-size: 30px; font-weight: 800; color: var(--c-dark); margin-bottom: 8px; }
.confirm-sub   { color: var(--c-muted); font-size: 16px; margin-bottom: 36px; }

.ticket {
    background: var(--c-white); border-radius: var(--radius);
    box-shadow: var(--shadow-md); overflow: hidden; text-align: left;
    margin-bottom: 24px;
}
.ticket-header {
    background: linear-gradient(135deg, #0369a1, #0f172a);
    padding: 20px 24px; color: #fff;
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;
}
.ticket-nom   { font-size: 18px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; color: #fff; }
.ticket-dest  { font-size: 13px; opacity: .8; }
.ticket-ref   { background: rgba(255,255,255,.15); border-radius: 8px; padding: 8px 14px; font-size: 13px; font-weight: 700; }

.ticket-body  { padding: 24px; }
.ticket-grid  { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
.ticket-item  { }
.tk-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: var(--c-muted); margin-bottom: 4px; }
.tk-value { font-size: 15px; font-weight: 600; color: var(--c-dark); }

.ticket-divider {
    border: none; border-top: 2px dashed var(--c-border); margin: 20px 0;
}
.ticket-total {
    display: flex; align-items: center; justify-content: space-between;
    background: #f0fdf4; border-radius: var(--radius-sm); padding: 14px 16px;
    border: 1.5px solid #bbf7d0;
}
.tt-label { font-size: 14px; font-weight: 600; color: #15803d; }
.tt-prix  { font-size: 24px; font-weight: 800; color: #15803d; font-family: 'Plus Jakarta Sans', sans-serif; }

.actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
.btn-home {
    padding: 12px 28px; background: linear-gradient(135deg, var(--c-sky), var(--c-ocean));
    color: #fff; border: none; border-radius: var(--radius-sm); font-size: 14.5px;
    font-weight: 600; cursor: pointer; text-decoration: none;
    display: inline-flex; align-items: center; gap: 8px;
    transition: opacity .2s; box-shadow: 0 3px 14px rgba(14,165,233,.35);
}
.btn-home:hover { opacity: .9; color: #fff; text-decoration: none; }
.btn-outline {
    padding: 12px 24px; background: transparent; color: var(--c-mid);
    border: 1.5px solid var(--c-border); border-radius: var(--radius-sm);
    font-size: 14px; font-weight: 600; text-decoration: none;
    display: inline-flex; align-items: center; gap: 8px; transition: background .15s;
}
.btn-outline:hover { background: var(--c-light); color: var(--c-dark); text-decoration: none; }

@media (max-width: 500px) { .ticket-grid { grid-template-columns: 1fr; } }
</style>

<div class="confirm-wrap">
    <div class="confirm-icon"><i class="fas fa-check"></i></div>
    <div class="confirm-title">Réservation confirmée !</div>
    <p class="confirm-sub">Merci <strong><?= htmlspecialchars($resa['prenom']) ?></strong> ! Votre voyage a été réservé avec succès. Retrouvez tous les détails ci-dessous.</p>

    <div class="ticket">
        <div class="ticket-header">
            <div>
                <div class="ticket-nom"><?= htmlspecialchars($resa['nom_voyage']) ?></div>
                <div class="ticket-dest"><i class="fas fa-map-marker-alt me-1"></i><?= $resa['ville'] ?>, <?= $resa['pays'] ?></div>
            </div>
            <div class="ticket-ref">Réf. #<?= str_pad($resa['id_reservation'], 4, '0', STR_PAD_LEFT) ?></div>
        </div>
        <div class="ticket-body">
            <div class="ticket-grid">
                <div class="ticket-item">
                    <div class="tk-label">Voyageur principal</div>
                    <div class="tk-value"><?= htmlspecialchars($resa['prenom'] . ' ' . $resa['nom']) ?></div>
                </div>
                <div class="ticket-item">
                    <div class="tk-label">Email</div>
                    <div class="tk-value" style="font-size:13px;"><?= htmlspecialchars($resa['email']) ?></div>
                </div>
                <div class="ticket-item">
                    <div class="tk-label">Date de départ</div>
                    <div class="tk-value"><i class="fas fa-calendar me-1" style="color:var(--c-sky);font-size:12px;"></i><?= $dep->format('d/m/Y') ?></div>
                </div>
                <div class="ticket-item">
                    <div class="tk-label">Date de retour</div>
                    <div class="tk-value"><i class="fas fa-calendar-check me-1" style="color:var(--c-leaf);font-size:12px;"></i><?= $ret->format('d/m/Y') ?></div>
                </div>
                <div class="ticket-item">
                    <div class="tk-label">Durée</div>
                    <div class="tk-value"><?= $dur ?> jours</div>
                </div>
                <div class="ticket-item">
                    <div class="tk-label">Transport</div>
                    <div class="tk-value"><?= $resa['transport'] ?></div>
                </div>
                <div class="ticket-item">
                    <div class="tk-label">Nombre de voyageurs</div>
                    <div class="tk-value"><?= $resa['nb_personnes'] ?> personne(s)</div>
                </div>
                <div class="ticket-item">
                    <div class="tk-label">Statut</div>
                    <div class="tk-value" style="color:#15803d;"><i class="fas fa-check-circle me-1"></i>Confirmée</div>
                </div>
            </div>
            <hr class="ticket-divider">
            <div class="ticket-total">
                <div class="tt-label"><i class="fas fa-coins me-2"></i>Montant total</div>
                <div class="tt-prix"><?= number_format($resa['total'],0,',',' ') ?> FCFA</div>
            </div>
        </div>
    </div>

    <div class="actions">
        <a href="index.php" class="btn-home"><i class="fas fa-home"></i>Retour à l'accueil</a>
        <a href="voyages.php" class="btn-outline"><i class="fas fa-plane"></i>Voir d'autres voyages</a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
