<?php
declare(strict_types=1);

require_once __DIR__ . "/config/init.php";
exigerConnexion();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    rediriger("mes-listes.php");
}

$utilisateurId = utilisateurConnecteId();
$tacheId = (int) ($_POST["tache_id"] ?? 0);
$nouveauStatut = $_POST["statut"] ?? "";
$statutsAutorises = libellesStatuts();

if ($tacheId <= 0 || !isset($statutsAutorises[$nouveauStatut])) {
    ajouterMessage("erreur", "Requête de changement de statut invalide.");
    rediriger("mes-listes.php");
}

$tache = trouverTachePourUtilisateur($pdo, $tacheId, $utilisateurId);
if ($tache === null) {
    $message404 = "Cette tâche est introuvable ou ne vous appartient pas.";
    require __DIR__ . "/inc/404.php";
}

changerStatutTache($pdo, $tacheId, $utilisateurId, $nouveauStatut);
ajouterMessage("succes", "Le statut de la tâche a été mis à jour.");
rediriger("liste.php?id=" . (int) $tache["liste_id"]);