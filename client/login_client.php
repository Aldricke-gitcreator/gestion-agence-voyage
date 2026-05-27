<?php
session_start();
require_once '../config/database.php';

if (isset($_SESSION['client_id'])) { header('Location: mes_reservations.php'); exit; }

$mode   = $_GET['mode'] ?? 'login'; // 'login' ou 'register'
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'login';

    if ($mode === 'login') {
        $email = trim($_POST['email'] ?? '');
        $tel   = trim($_POST['telephone'] ?? '');
        if (!$email) $errors[] = "L'email est obligatoire.";
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT * FROM client WHERE email = ?");
            $stmt->execute([$email]);
            $client = $stmt->fetch();
            if ($client) {
                $_SESSION['client_id']     = $client['id_client'];
                $_SESSION['client_nom']    = $client['nom'];
                $_SESSION['client_prenom'] = $client['prenom'];
                $_SESSION['client_email']  = $client['email'];
                $_SESSION['client_tel']    = $client['telephone'];
                $_SESSION['flash'] = ['type' => 'success', 'message' => "Bienvenue, {$client['prenom']} !"];
                header('Location: mes_reservations.php'); exit;
            } else {
                $errors[] = "Aucun compte trouvé avec cet email. <a href='login_client.php?mode=register'>Créer un compte ?</a>";
            }
        }
    } else {
        // INSCRIPTION
        $nom      = trim($_POST['nom']      ?? '');
        $prenom   = trim($_POST['prenom']   ?? '');
        $email    = trim($_POST['email']    ?? '');
        $tel      = trim($_POST['telephone']?? '');
        $passeport= trim($_POST['passeport']?? '');

        if (!$nom)    $errors[] = "Le nom est obligatoire.";
        if (!$prenom) $errors[] = "Le prénom est obligatoire.";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide.";

        if (empty($errors)) {
            $exists = $pdo->prepare("SELECT id_client FROM client WHERE email = ?");
            $exists->execute([$email]);
            if ($exists->fetch()) {
                $errors[] = "Un compte avec cet email existe déjà. <a href='login_client.php'>Se connecter ?</a>";
            } else {
                $pdo->prepare("INSERT INTO client (nom, prenom, email, telephone, passeport) VALUES (?,?,?,?,?)")
                    ->execute([$nom, $prenom, $email, $tel, $passeport]);
                $clientId = $pdo->lastInsertId();
                $_SESSION['client_id']     = $clientId;
                $_SESSION['client_nom']    = $nom;
                $_SESSION['client_prenom'] = $prenom;
                $_SESSION['client_email']  = $email;
                $_SESSION['client_tel']    = $tel;
                $_SESSION['flash'] = ['type' => 'success', 'message' => "Compte créé avec succès ! Bienvenue, $prenom !"];
                header('Location: index.php'); exit;
            }
        }
    }
}

$pageTitle = $mode === 'register' ? 'Créer un compte' : 'Connexion client';
require_once 'includes/header.php';
?>
<style>
.auth-wrap {
    min-height: calc(100vh - 64px);
    display: flex; align-items: center; justify-content: center;
    padding: 40px 20px;
    background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
}
.auth-card {
    background: var(--c-white); border-radius: 20px;
    padding: 40px 36px; width: 100%; max-width: 460px;
    box-shadow: 0 20px 50px rgba(15,23,42,.14);
}
.auth-logo { display: flex; flex-direction: column; align-items: center; gap: 12px; margin-bottom: 28px; }
.auth-logo-icon {
    width: 56px; height: 56px; border-radius: 14px;
    background: linear-gradient(135deg, #38bdf8, #0369a1);
    display: flex; align-items: center; justify-content: center;
    font-size: 22px; color: #fff; box-shadow: 0 6px 20px rgba(14,165,233,.4);
}
.auth-logo-title { font-size: 20px; font-weight: 800; color: var(--c-dark); font-family: 'Plus Jakarta Sans', sans-serif; }
.auth-tabs { display: flex; background: #f1f5f9; border-radius: 10px; padding: 4px; margin-bottom: 24px; }
.auth-tab {
    flex: 1; padding: 9px; text-align: center; border-radius: 7px;
    font-size: 13.5px; font-weight: 600; color: var(--c-muted); cursor: pointer;
    text-decoration: none; transition: all .2s;
}
.auth-tab.active { background: var(--c-white); color: var(--c-dark); box-shadow: 0 1px 4px rgba(0,0,0,.12); }
.auth-tab:hover:not(.active) { color: var(--c-dark); text-decoration: none; }
.f-label { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: var(--c-muted); display: block; margin-bottom: 5px; }
.f-input {
    width: 100%; padding: 11px 13px; border: 1.5px solid var(--c-border);
    border-radius: var(--radius-sm); font-size: 14px; font-family: 'Inter', sans-serif;
    background: #f8fafc; outline: none; color: var(--c-dark);
    transition: border-color .2s, box-shadow .2s;
}
.f-input:focus { border-color: var(--c-sky); box-shadow: 0 0 0 3px rgba(14,165,233,.12); background: #fff; }
.f-group { margin-bottom: 15px; }
.f-row   { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.f-btn {
    width: 100%; padding: 13px; background: linear-gradient(135deg, #0ea5e9, #0369a1);
    color: #fff; border: none; border-radius: var(--radius-sm); font-size: 15px;
    font-weight: 700; font-family: 'Inter', sans-serif; cursor: pointer; margin-top: 6px;
    transition: opacity .2s; box-shadow: 0 4px 16px rgba(14,165,233,.4);
}
.f-btn:hover { opacity: .9; }
.err-box { background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 11px 14px; margin-bottom: 18px; font-size: 13.5px; color: #dc2626; }
.note { background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 10px 14px; font-size: 12.5px; color: #0369a1; margin-top: 16px; }
@media (max-width: 500px) { .auth-card { padding: 28px 20px; } .f-row { grid-template-columns: 1fr; } }
</style>

<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="auth-logo-icon"><i class="fas fa-plane-departure"></i></div>
            <div class="auth-logo-title"><?= APP_NAME ?></div>
        </div>

        <!-- Onglets -->
        <div class="auth-tabs">
            <a href="login_client.php?mode=login" class="auth-tab <?= $mode === 'login' ? 'active' : '' ?>">
                <i class="fas fa-sign-in-alt me-1"></i>Connexion
            </a>
            <a href="login_client.php?mode=register" class="auth-tab <?= $mode === 'register' ? 'active' : '' ?>">
                <i class="fas fa-user-plus me-1"></i>Créer un compte
            </a>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="err-box">
            <?php foreach ($errors as $e) echo "<div>⚠ $e</div>"; ?>
        </div>
        <?php endif; ?>

        <?php if ($mode === 'login'): ?>
        <!-- CONNEXION PAR EMAIL -->
        <form method="POST">
            <input type="hidden" name="mode" value="login">
            <div class="f-group">
                <label class="f-label">Votre adresse email</label>
                <input type="email" name="email" class="f-input" placeholder="votre@email.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
            </div>
            <button type="submit" class="f-btn">
                <i class="fas fa-arrow-right me-2"></i>Accéder à mon espace
            </button>
        </form>
        <div class="note">
            <i class="fas fa-info-circle me-1"></i>
            La connexion se fait avec votre <strong>adresse email</strong> utilisée lors d'une réservation précédente.
        </div>

        <?php else: ?>
        <!-- INSCRIPTION -->
        <form method="POST">
            <input type="hidden" name="mode" value="register">
            <div class="f-row">
                <div class="f-group">
                    <label class="f-label">Nom *</label>
                    <input type="text" name="nom" class="f-input" placeholder="Mbarga"
                           value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required>
                </div>
                <div class="f-group">
                    <label class="f-label">Prénom *</label>
                    <input type="text" name="prenom" class="f-input" placeholder="Jean"
                           value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>" required>
                </div>
            </div>
            <div class="f-group">
                <label class="f-label">Email *</label>
                <input type="email" name="email" class="f-input" placeholder="votre@email.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="f-row">
                <div class="f-group">
                    <label class="f-label">Téléphone</label>
                    <input type="tel" name="telephone" class="f-input" placeholder="+237 6XX XXX"
                           value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
                </div>
                <div class="f-group">
                    <label class="f-label">N° Passeport</label>
                    <input type="text" name="passeport" class="f-input" placeholder="CMR123456"
                           value="<?= htmlspecialchars($_POST['passeport'] ?? '') ?>">
                </div>
            </div>
            <button type="submit" class="f-btn">
                <i class="fas fa-user-plus me-2"></i>Créer mon compte
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
