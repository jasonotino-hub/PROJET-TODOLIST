<?php
declare(strict_types=1);

require_once __DIR__ . "/config/init.php";
exigerConnexion();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    rediriger("mes-listes.php");
}

$utilisateurId = utilisateurConnecteId();
$listeId = (int) ($_POST["liste_id"] ?? 0);

if ($listeId <= 0 || trouverListePourUtilisateur($pdo, $listeId, $utilisateurId) === null) {
    $message404 = "Cette liste est introuvable ou ne vous appartient pas.";
    require __DIR__ . "/inc/404.php";
}

$titre = trim($_POST["titre"] ?? "");
$descriptionBrute = trim($_POST["description"] ?? "");
$priorite = $_POST["priorite"] ?? "normale";
$statut = $_POST["statut"] ?? "a_faire";
$echeanceBrute = trim($_POST["echeance"] ?? "");

$prioritesAutorisees = libellesPriorites();
$statutsAutorises = libellesStatuts();

$erreurs = [];

if ($titre === "") {
    $erreurs[] = "Le titre de la tâche est obligatoire.";
} elseif (mb_strlen($titre) > 150) {
    $erreurs[] = "Le titre ne doit pas dépasser 150 caractères.";
}

if (!isset($prioritesAutorisees[$priorite])) {
    $erreurs[] = "La priorité choisie n'est pas valide.";
}

if (!isset($statutsAutorises[$statut])) {
    $erreurs[] = "Le statut choisi n'est pas valide.";
}

$echeance = null;
if ($echeanceBrute !== "") {
    $date = DateTimeImmutable::createFromFormat("Y-m-d", $echeanceBrute);
    if ($date === false || $date->format("Y-m-d") !== $echeanceBrute) {
        $erreurs[] = "La date d'échéance n'est pas valide (format AAAA-MM-JJ).";
    } else {
        $echeance = $echeanceBrute;
    }
}

if (count($erreurs) > 0) {
    $_SESSION["brouillon_tache"][$listeId] = [
        "erreurs"     => $erreurs,
        "titre"       => $titre,
        "description" => $descriptionBrute,
        "priorite"    => $priorite,
        "statut"      => $statut,
        "echeance"    => $echeanceBrute,
    ];
    rediriger("liste.php?id=" . $listeId);
}

$description = $descriptionBrute !== "" ? $descriptionBrute : null;

ajouterTache($pdo, $listeId, $titre, $description, $priorite, $statut, $echeance);
ajouterMessage("succes", "La tâche « " . $titre . " » a bien été ajoutée.");
rediriger("liste.php?id=" . $listeId);