<?php
declare(strict_types=1);

require_once __DIR__ . "/config/init.php";
exigerConnexion();

$pageActive = "mes-listes.php";
$utilisateurId = utilisateurConnecteId();
$listeId = (int) ($_GET["id"] ?? 0);

$liste = $listeId > 0 ? trouverListePourUtilisateur($pdo, $listeId, $utilisateurId) : null;

if ($liste === null) {
    $message404 = "Cette liste est introuvable ou ne vous appartient pas.";
    require __DIR__ . "/inc/404.php";
}

$listeIdValide = (int) $liste["id"];
$tachesBrutes = recupererTachesDeListe($pdo, $listeIdValide);

$prioritesOptions = libellesPriorites();
$statutsOptions = libellesStatuts();
$trisOptions = [
    "date_creation" => "Date de création",
    "titre"         => "Titre",
    "echeance"      => "Échéance",
];

// Lecture et normalisation des critères de filtrage et de tri dans l'adresse ($_GET)
$filtreStatut = $_GET["statut"] ?? "";
if (!isset($statutsOptions[$filtreStatut])) {
    $filtreStatut = "";
}

$filtrePriorite = $_GET["priorite"] ?? "";
if (!isset($prioritesOptions[$filtrePriorite])) {
    $filtrePriorite = "";
}

$filtreRecherche = trim((string) ($_GET["q"] ?? ""));

$filtreTri = $_GET["tri"] ?? "date_creation";
if (!isset($trisOptions[$filtreTri])) {
    $filtreTri = "date_creation";
}

$taches = filtrerEtTrierTaches(
    $tachesBrutes,
    $filtreStatut,
    $filtrePriorite,
    $filtreRecherche,
    $filtreTri
);

$aDesFiltresActifs = $filtreStatut !== ""
    || $filtrePriorite !== ""
    || $filtreRecherche !== ""
    || $filtreTri !== "date_creation";

$titrePage = "Liste : " . $liste["nom"];

// Récupération d'un éventuel brouillon en session après erreur de validation sur tache-ajouter.php
$brouillon = $_SESSION["brouillon_tache"][$listeIdValide] ?? null;
unset($_SESSION["brouillon_tache"][$listeIdValide]);

$erreursTache = $brouillon["erreurs"] ?? [];
$saisieTache = [
    "titre"       => $brouillon["titre"] ?? "",
    "description" => $brouillon["description"] ?? "",
    "priorite"    => $brouillon["priorite"] ?? "normale",
    "statut"      => $brouillon["statut"] ?? "a_faire",
    "echeance"    => $brouillon["echeance"] ?? "",
];

require __DIR__ . "/inc/entete.php";
?>

<p class="fil">
    <a href="mes-listes.php">&larr; Retour à mes listes</a>
</p>

<div class="entete-liste">
    <h1><?= e($liste["nom"]) ?></h1>

    <div class="actions-liste">
        <form method="post" action="liste-renommer.php" class="formulaire-inline">
            <input type="hidden" name="liste_id" value="<?= $listeIdValide ?>">
            <input type="text" name="nom" value="<?= e($liste["nom"]) ?>" maxlength="100" required>
            <button type="submit" class="bouton bouton-secondaire bouton-petit">Renommer</button>
        </form>

        <form method="post" action="liste-supprimer.php" class="form-inline"
              onsubmit="return confirm('Supprimer cette liste et toutes ses tâches ?');">
            <input type="hidden" name="liste_id" value="<?= $listeIdValide ?>">
            <button type="submit" class="bouton bouton-danger bouton-petit">Supprimer la liste</button>
        </form>
    </div>
</div>

<h2>Filtrer et trier les tâches</h2>

<form method="get" action="liste.php" class="filtres">
    <input type="hidden" name="id" value="<?= $listeIdValide ?>">

    <label>
        Statut
        <select name="statut">
            <option value="">Tous</option>
            <?php foreach ($statutsOptions as $code => $libelle): ?>
                <option value="<?= e($code) ?>" <?= $filtreStatut === $code ? "selected" : "" ?>>
                    <?= e($libelle) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>
        Priorité
        <select name="priorite">
            <option value="">Toutes</option>
            <?php foreach ($prioritesOptions as $code => $libelle): ?>
                <option value="<?= e($code) ?>" <?= $filtrePriorite === $code ? "selected" : "" ?>>
                    <?= e($libelle) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>
        Recherche (titre)
        <input type="text" name="q" value="<?= e($filtreRecherche) ?>" placeholder="Mot-clé...">
    </label>

    <label>
        Trier par
        <select name="tri">
            <?php foreach ($trisOptions as $code => $libelle): ?>
                <option value="<?= e($code) ?>" <?= $filtreTri === $code ? "selected" : "" ?>>
                    <?= e($libelle) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <div class="filtres-actions">
        <button type="submit" class="bouton bouton-petit">Appliquer</button>
        <?php if ($aDesFiltresActifs): ?>
            <a href="liste.php?id=<?= $listeIdValide ?>" class="lien-reinit">Réinitialiser</a>
        <?php endif; ?>
    </div>
</form>

<h2>Tâches de la liste (<?= count($taches) ?>)</h2>

<?php if (count($taches) === 0): ?>
    <p class="vide">
        <?= $aDesFiltresActifs
            ? "Aucune tâche ne correspond aux critères sélectionnés."
            : "Aucune tâche dans cette liste pour le moment." ?>
    </p>
<?php else: ?>
    <table class="tableau">
        <thead>
            <tr>
                <th>Titre</th>
                <th>Priorité</th>
                <th>Statut</th>
                <th>Échéance</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($taches as $tache): ?>
                <?php $tacheIdValide = (int) $tache["id"]; ?>
                <tr>
                    <td>
                        <strong><?= e($tache["titre"]) ?></strong>
                        <?php if ($tache["description"] !== null && $tache["description"] !== ""): ?>
                            <p class="description-tache"><?= e($tache["description"]) ?></p>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="<?= classePriorite((string) $tache["priorite"]) ?>">
                            <?= e(libellePriorite((string) $tache["priorite"])) ?>
                        </span>
                    </td>
                    <td>
                        <span class="<?= classeStatut((string) $tache["statut"]) ?>">
                            <?= e(libelleStatut((string) $tache["statut"])) ?>
                        </span>
                    </td>
                    <td><?= $tache["echeance"] !== null ? e($tache["echeance"]) : "—" ?></td>
                    <td class="cellule-actions">
                        <form method="post" action="tache-statut.php" class="formulaire-inline">
                            <input type="hidden" name="tache_id" value="<?= $tacheIdValide ?>">
                            <select name="statut" aria-label="Changer le statut">
                                <?php foreach ($statutsOptions as $code => $libelle): ?>
                                    <option value="<?= e($code) ?>" <?= $tache["statut"] === $code ? "selected" : "" ?>>
                                        <?= e($libelle) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="bouton bouton-secondaire bouton-petit">OK</button>
                        </form>

                        <form method="post" action="tache-supprimer.php" class="form-inline"
                              onsubmit="return confirm('Supprimer cette tâche ?');">
                            <input type="hidden" name="tache_id" value="<?= $tacheIdValide ?>">
                            <button type="submit" class="bouton bouton-danger bouton-petit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h2>Ajouter une tâche</h2>

<?php if (count($erreursTache) > 0): ?>
    <div class="alerte alerte-erreur">
        <ul>
            <?php foreach ($erreursTache as $erreur): ?>
                <li><?= e($erreur) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="tache-ajouter.php" class="formulaire">
    <input type="hidden" name="liste_id" value="<?= $listeIdValide ?>">

    <label>
        Titre *
        <input type="text" name="titre" value="<?= e($saisieTache["titre"]) ?>" maxlength="150" required>
    </label>

    <label>
        Description (facultative)
        <textarea name="description" rows="2"><?= e($saisieTache["description"]) ?></textarea>
    </label>

    <div class="ligne-champs">
        <label>
            Priorité
            <select name="priorite">
                <?php foreach ($prioritesOptions as $code => $libelle): ?>
                    <option value="<?= e($code) ?>" <?= $saisieTache["priorite"] === $code ? "selected" : "" ?>>
                        <?= e($libelle) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Statut
            <select name="statut">
                <?php foreach ($statutsOptions as $code => $libelle): ?>
                    <option value="<?= e($code) ?>" <?= $saisieTache["statut"] === $code ? "selected" : "" ?>>
                        <?= e($libelle) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Échéance (facultative)
            <input type="date" name="echeance" value="<?= e($saisieTache["echeance"]) ?>">
        </label>
    </div>

    <button type="submit" class="bouton">Ajouter la tâche</button>
</form>

<?php require __DIR__ . "/inc/pied.php"; ?>