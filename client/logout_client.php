<?php
session_start();
// Effacer seulement les variables client (pas les variables admin)
unset($_SESSION['client_id'], $_SESSION['client_nom'], $_SESSION['client_prenom'],
      $_SESSION['client_email'], $_SESSION['client_tel']);
// Si aucune variable admin, détruire complètement la session
if (!isset($_SESSION['user_id'])) {
    session_destroy();
}
header('Location: index.php');
exit;
