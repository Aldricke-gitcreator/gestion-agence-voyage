<?php
session_start();
require_once '../config/database.php';

$id = $_GET['id'] ?? null;
if (!$id) { header('Location: voyages.php'); exit; }

$stmt = $pdo->prepare("
    SELECT v.*, d.pays, d.ville, d.image_url, d.description as desc_dest
    FROM voyage v
    JOIN destination d ON d.id_destination = v.id_destination
    WHERE v.id_voyage = ?
");
$stmt->execute([$id]);
$voyage = $stmt->fetch();
if (!$voyage) { header('Location: voyages.php'); exit; }

$dep  = new DateTime($voyage['date_depart']);
$ret  = new DateTime($voyage['date_retour']);
$dur  = $dep->diff($ret)->days;

$errors  = [];
$success = false;

// Pré-remplir si connecté
$preNom     = $_SESSION['client_nom']     ?? '';
$prePrenom  = $_SESSION['client_prenom']  ?? '';
$preEmail   = $_SESSION['client_email']   ?? '';
$preTel     = $_SESSION['client_tel']     ?? '';

// TRAITEMENT DU FORMULAIRE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom        = trim($_POST['nom']        ?? '');
    $prenom     = trim($_POST['prenom']     ?? '');
    $email      = trim($_POST['email']      ?? '');
    $telephone  = trim($_POST['telephone']  ?? '');
    $passeport  = trim($_POST['passeport']  ?? '');
    $nb         = (int)($_POST['nb_personnes'] ?? 1);

    if (!$nom)      $errors[] = "Le nom est obligatoire.";
    if (!$prenom)   $errors[] = "Le prénom est obligatoire.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide.";
    if ($nb < 1)    $errors[] = "Nombre de personnes invalide.";
    if ($nb > $voyage['places_dispo']) $errors[] = "Pas assez de places disponibles (max : {$voyage['places_dispo']}).";

    if (empty($errors)) {
        // Trouver ou créer le client
        $c = $pdo->prepare("SELECT id_client FROM client WHERE email = ?");
        $c->execute([$email]);
        $client = $c->fetch();

        if ($client) {
            $clientId = $client['id_client'];
            $pdo->prepare("UPDATE client SET nom=?, prenom=?, telephone=?, passeport=? WHERE id_client=?")
                ->execute([$nom, $prenom, $telephone, $passeport, $clientId]);
        } else {
            $pdo->prepare("INSERT INTO client (nom, prenom, email, telephone, passeport) VALUES (?,?,?,?,?)")
                ->execute([$nom, $prenom, $email, $telephone, $passeport]);
            $clientId = $pdo->lastInsertId();
        }

        $total = $voyage['prix'] * $nb;
        $pdo->prepare("INSERT INTO reservation (id_client, id_voyage, nb_personnes, total, statut) VALUES (?,?,?,?,'Confirmée')")
            ->execute([$clientId, $voyage['id_voyage'], $nb, $total]);
        $reservationId = $pdo->lastInsertId();

        // Mise à jour places
        $pdo->prepare("UPDATE voyage SET places_dispo = places_dispo - ? WHERE id_voyage = ?")
            ->execute([$nb, $voyage['id_voyage']]);

        // Mettre à jour la session client si connecté
        if (isset($_SESSION['client_id'])) {
            $_SESSION['client_nom']    = $nom;
            $_SESSION['client_prenom'] = $prenom;
            $_SESSION['client_email']  = $email;
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Réservation confirmée ! Référence : #$reservationId"];
        header("Location: confirmation.php?id=$reservationId");
        exit;
    }

    // Conserver les valeurs
    $preNom    = $nom;    $prePrenom = $prenom;
    $preEmail  = $email;  $preTel    = $telephone;
}

$pageTitle = 'Réserver — ' . $voyage['nom'];
require_once 'includes/header.php';
?>
<style>
.reserve-wrap { max-width: 1060px; margin: 0 auto; padding: 36px 24px; }
.reserve-grid { display: grid; grid-template-columns: 1fr 380px; gap: 28px; align-items: start; }

/* RÉSUMÉ VOYAGE */
.voyage-summary {
    background: var(--c-white); border-radius: var(--radius);
    box-shadow: var(--shadow); overflow: hidden; position: sticky; top: 84px;
}
.vs-img { height: 200px; background-size: cover; background-position: center; position: relative; }
.vs-img::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to top, rgba(15,23,42,.65) 0%, transparent 60%); }
.vs-img-content { position: absolute; bottom: 0; left: 0; right: 0; padding: 16px; color: #fff; z-index: 2; }
.vs-pays { font-size: 11px; opacity: .8; text-transform: uppercase; font-weight: 600; letter-spacing: .5px; }
.vs-nom  { font-size: 18px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; color: #fff; }
.vs-body { padding: 20px; }
.vs-row  { display: flex; align-items: center; gap: 10px; padding: 9px 0; border-bottom: 1px solid var(--c-border); font-size: 13.5px; }
.vs-row:last-child { border-bottom: none; }
.vs-row i { width: 18px; text-align: center; color: var(--c-sky); }
.vs-row-label { color: var(--c-muted); flex: 1; }
.vs-row-val   { font-weight: 600; color: var(--c-dark); }

.prix-total-box {
    background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
    border: 1.5px solid #bae6fd;
    border-radius: var(--radius-sm);
    padding: 14px 16px;
    margin-top: 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.ptb-label { font-size: 13px; color: var(--c-ocean); font-weight: 600; }
.ptb-prix  { font-size: 22px; font-weight: 800; color: var(--c-ocean); font-family: 'Plus Jakarta Sans', sans-serif; }
.ptb-sub   { font-size: 11px; color: var(--c-muted); }

/* FORMULAIRE */
.reserve-form { background: var(--c-white); border-radius: var(--radius); box-shadow: var(--shadow); padding: 28px; }
.form-section { margin-bottom: 24px; }
.form-section-title {
    font-size: 14px; font-weight: 700; color: var(--c-dark);
    margin-bottom: 16px; padding-bottom: 10px; border-bottom: 2px solid var(--c-border);
    display: flex; align-items: center; gap: 8px;
}
.form-section-title i { color: var(--c-sky); }

.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.form-group { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
.form-group:last-child { margin-bottom: 0; }
.form-label { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: var(--c-muted); }
.form-control {
    padding: 11px 13px; border: 1.5px solid var(--c-border);
    border-radius: var(--radius-sm); font-size: 14px;
    font-family: 'Inter', sans-serif; outline: none;
    background: #f8fafc; transition: border-color .2s, background .2s, box-shadow .2s;
    color: var(--c-dark);
}
.form-control:focus { border-color: var(--c-sky); background: #fff; box-shadow: 0 0 0 3px rgba(14,165,233,.12); }
.form-control::placeholder { color: #94a3b8; }

.error-list {
    background: #fef2f2; border: 1px solid #fecaca;
    border-radius: var(--radius-sm); padding: 12px 16px;
    margin-bottom: 20px; font-size: 13.5px; color: #dc2626;
}
.error-list ul { margin: 6px 0 0; padding-left: 18px; }
.error-list li { margin-bottom: 3px; }

.nb-selector {
    display: flex; align-items: center; gap: 0; border: 1.5px solid var(--c-border); border-radius: var(--radius-sm); overflow: hidden; background: #f8fafc;
}
.nb-btn {
    width: 40px; height: 42px; background: #f1f5f9; border: none; cursor: pointer;
    font-size: 18px; font-weight: 700; color: var(--c-mid);
    display: flex; align-items: center; justify-content: center;
    transition: background .15s;
}
.nb-btn:hover { background: #e2e8f0; }
.nb-input {
    flex: 1; border: none; text-align: center; font-size: 16px;
    font-weight: 700; background: transparent; outline: none;
    font-family: 'Plus Jakarta Sans', sans-serif; color: var(--c-dark);
}

.btn-submit {
    width: 100%; padding: 14px; background: linear-gradient(135deg, var(--c-sky), var(--c-ocean));
    color: #fff; border: none; border-radius: var(--radius-sm); font-size: 15.5px;
    font-weight: 700; font-family: 'Inter', sans-serif; cursor: pointer;
    display: flex; align-items: center; justify-content: center; gap: 10px;
    transition: opacity .2s, transform .15s; box-shadow: 0 4px 18px rgba(14,165,233,.4);
    letter-spacing: .2px;
}
.btn-submit:hover { opacity: .92; transform: translateY(-1px); box-shadow: 0 8px 24px rgba(14,165,233,.45); }

@media (max-width: 860px) {
    .reserve-grid  { grid-template-columns: 1fr; }
    .voyage-summary { position: static; }
    .form-row { grid-template-columns: 1fr; }
}
</style>

<div class="reserve-wrap">
    <!-- Breadcrumb -->
    <div style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--c-muted);margin-bottom:24px;flex-wrap:wrap;">
        <a href="voyages.php" style="color:var(--c-sky);text-decoration:none;font-weight:600;">Voyages</a>
        <i class="fas fa-chevron-right" style="font-size:10px;"></i>
        <span style="color:var(--c-dark);font-weight:600;">Réservation — <?= htmlspecialchars($voyage['nom']) ?></span>
    </div>

    <div class="reserve-grid">

        <!-- FORMULAIRE -->
        <div class="reserve-form">
            <h2 style="font-size:22px;margin-bottom:6px;">Formulaire de réservation</h2>
            <p style="color:var(--c-muted);font-size:14px;margin-bottom:24px;">Remplissez vos informations pour confirmer votre voyage.</p>

            <?php if (!empty($errors)): ?>
            <div class="error-list">
                <strong><i class="fas fa-exclamation-triangle me-2"></i>Veuillez corriger les erreurs suivantes :</strong>
                <ul><?php foreach ($errors as $e) echo "<li>$e</li>"; ?></ul>
            </div>
            <?php endif; ?>

            <form method="POST">
                <!-- Infos personnelles -->
                <div class="form-section">
                    <div class="form-section-title"><i class="fas fa-user"></i> Informations personnelles</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nom *</label>
                            <input type="text" name="nom" class="form-control" placeholder="Ex: Mbarga" value="<?= htmlspecialchars($preNom) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Prénom *</label>
                            <input type="text" name="prenom" class="form-control" placeholder="Ex: Jean" value="<?= htmlspecialchars($prePrenom) ?>" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" placeholder="votre@email.com" value="<?= htmlspecialchars($preEmail) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Téléphone</label>
                            <input type="tel" name="telephone" class="form-control" placeholder="+237 6XX XXX XXX" value="<?= htmlspecialchars($preTel) ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">N° Passeport</label>
                        <input type="text" name="passeport" class="form-control" placeholder="Ex: CMR123456" value="<?= htmlspecialchars($_POST['passeport'] ?? '') ?>">
                    </div>
                </div>

                <!-- Nb personnes -->
                <div class="form-section">
                    <div class="form-section-title"><i class="fas fa-users"></i> Nombre de voyageurs</div>
                    <div class="form-group">
                        <label class="form-label">Nombre de personnes * (max : <?= $voyage['places_dispo'] ?>)</label>
                        <div class="nb-selector">
                            <button type="button" class="nb-btn" onclick="changeNb(-1)">−</button>
                            <input type="number" name="nb_personnes" id="nbInput" class="nb-input"
                                   value="<?= (int)($_POST['nb_personnes'] ?? 1) ?>" min="1" max="<?= $voyage['places_dispo'] ?>" readonly>
                            <button type="button" class="nb-btn" onclick="changeNb(1)">+</button>
                        </div>
                    </div>
                    <!-- Total dynamique -->
                    <div class="prix-total-box">
                        <div>
                            <div class="ptb-label">Total à régler</div>
                            <div class="ptb-sub" id="calcDetail">1 personne × <?= number_format($voyage['prix'],0,',',' ') ?> FCFA</div>
                        </div>
                        <div class="ptb-prix" id="totalPrix"><?= number_format($voyage['prix'],0,',',' ') ?> FCFA</div>
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-check-circle"></i> Confirmer ma réservation
                </button>
            </form>
        </div>

        <!-- RÉSUMÉ DU VOYAGE -->
        <div class="voyage-summary">
            <?php
            $bgImg = $voyage['image_url'] ? "background-image:url('{$voyage['image_url']}');" : "background:linear-gradient(135deg,#0369a1,#0f172a);";
            ?>
            <div class="vs-img" style="<?= $bgImg ?>">
                <div class="vs-img-content">
                    <div class="vs-pays"><?= $voyage['ville'] ?>, <?= $voyage['pays'] ?></div>
                    <div class="vs-nom"><?= htmlspecialchars($voyage['nom']) ?></div>
                </div>
            </div>
            <div class="vs-body">
                <div class="vs-row">
                    <i class="fas fa-calendar-alt"></i>
                    <span class="vs-row-label">Départ</span>
                    <span class="vs-row-val"><?= $dep->format('d/m/Y') ?></span>
                </div>
                <div class="vs-row">
                    <i class="fas fa-calendar-check"></i>
                    <span class="vs-row-label">Retour</span>
                    <span class="vs-row-val"><?= $ret->format('d/m/Y') ?></span>
                </div>
                <div class="vs-row">
                    <i class="fas fa-clock"></i>
                    <span class="vs-row-label">Durée</span>
                    <span class="vs-row-val"><?= $dur ?> jours</span>
                </div>
                <div class="vs-row">
                    <i class="fas fa-plane"></i>
                    <span class="vs-row-label">Transport</span>
                    <span class="vs-row-val"><?= $voyage['transport'] ?></span>
                </div>
                <div class="vs-row">
                    <i class="fas fa-users"></i>
                    <span class="vs-row-label">Places restantes</span>
                    <span class="vs-row-val" style="color:<?= $voyage['places_dispo'] <= 3 ? '#ef4444' : 'var(--c-leaf)' ?>;">
                        <?= $voyage['places_dispo'] ?>
                    </span>
                </div>
                <div class="vs-row">
                    <i class="fas fa-tag"></i>
                    <span class="vs-row-label">Prix / personne</span>
                    <span class="vs-row-val"><?= number_format($voyage['prix'],0,',',' ') ?> FCFA</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
var prixUnit = <?= (float)$voyage['prix'] ?>;
var maxPlaces = <?= (int)$voyage['places_dispo'] ?>;

function changeNb(delta) {
    var input = document.getElementById('nbInput');
    var val   = Math.max(1, Math.min(maxPlaces, parseInt(input.value) + delta));
    input.value = val;
    updateTotal(val);
}
function updateTotal(n) {
    var total = n * prixUnit;
    document.getElementById('totalPrix').textContent  = formatNum(total) + ' FCFA';
    document.getElementById('calcDetail').textContent = n + ' personne(s) × ' + formatNum(prixUnit) + ' FCFA';
}
function formatNum(n) {
    return Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}
document.getElementById('nbInput').addEventListener('change', function() {
    var v = Math.max(1, Math.min(maxPlaces, parseInt(this.value) || 1));
    this.value = v;
    updateTotal(v);
});
</script>

<?php require_once 'includes/footer.php'; ?>
