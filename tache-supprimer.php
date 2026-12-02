<?php
declare(strict_types=1);

require_once __DIR__ . "/config/init.php";
exigerConnexion();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    rediriger("mes-listes.php");
}

$utilisateurId = utilisateurConnecteId();
$tacheId = (int) ($_POST["tache_id"] ?? 0);

if ($tacheId <= 0) {
    ajouterMessage("erreur", "Identifiant de tâche invalide.");
    rediriger("mes-listes.php");
}

$tache = trouverTachePourUtilisateur($pdo, $tacheId, $utilisateurId);
if ($tache === null) {
    $message404 = "Cette tâche est introuvable ou ne vous appartient pas.";
    require __DIR__ . "/inc/404.php";
}

$listeId = (int) $tache["liste_id"];
supprimerTache($pdo, $tacheId, $utilisateurId);
ajouterMessage("succes", "La tâche a bien été supprimée.");
rediriger("liste.php?id=" . $listeId);