<?php
declare(strict_types=1);

require_once __DIR__ . "/config/init.php";

$titrePage = "Accueil";
$pageActive = "index.php";

$estConnecte = estConnecte();
$stats = null;
$prochainesTaches = [];
$statutsLibelles = libellesStatuts();
$prioritesLibelles = libellesPriorites();

if ($estConnecte) {
    $utilisateurId = utilisateurConnecteId();
    $stats = recupererStatistiquesUtilisateur($pdo, $utilisateurId);
    $prochainesTaches = recupererProchainesTaches($pdo, $utilisateurId, 5);
}

require __DIR__ . "/inc/entete.php";
?>

<?php if (!$estConnecte): ?>
    <h1>Bienvenue sur ToDo List</h1>
    <p class="intro">Organisez vos listes et suivez l'avancement de vos tâches au quotidien.</p>
    <div class="actions-accueil">
        <a href="connexion.php" class="bouton">Se connecter</a>
        <a href="inscription.php" class="bouton bouton-secondaire">Créer un compte</a>
    </div>
<?php else: ?>
    <div class="entete-liste">
        <h1>Tableau de bord</h1>
        <a href="mes-listes.php" class="bouton">Voir toutes mes listes</a>
    </div>

    <div class="grille-stats">
        <div class="carte-stat">
            <span class="stat-label">Listes</span>
            <strong class="stat-valeur"><?= (int) $stats["nb_listes"] ?></strong>
        </div>
        <div class="carte-stat">
            <span class="stat-label">Tâches au total</span>
            <strong class="stat-valeur"><?= (int) $stats["nb_taches"] ?></strong>
        </div>
        <div class="carte-stat">
            <span class="stat-label">À faire</span>
            <strong class="stat-valeur"><?= (int) $stats["par_statut"]["a_faire"] ?></strong>
        </div>
        <div class="carte-stat">
            <span class="stat-label">En cours</span>
            <strong class="stat-valeur"><?= (int) $stats["par_statut"]["en_cours"] ?></strong>
        </div>
        <div class="carte-stat">
            <span class="stat-label">Terminées</span>
            <strong class="stat-valeur"><?= (int) $stats["par_statut"]["termine"] ?></strong>
        </div>
    </div>

    <h2>Répartition par priorité</h2>
    <div class="grille-stats">
        <?php foreach ($prioritesLibelles as $codePriorite => $libellePriorite): ?>
            <div class="carte-stat">
                <span class="stat-label"><?= e($libellePriorite) ?></span>
                <strong class="stat-valeur"><?= (int) ($stats["par_priorite"][$codePriorite] ?? 0) ?></strong>
            </div>
        <?php endforeach; ?>
    </div>

    <h2>5 prochaines tâches avec échéance</h2>

    <?php if (count($prochainesTaches) === 0): ?>
        <p class="vide">Aucune tâche non terminée avec une échéance à venir.</p>
    <?php else: ?>
        <table class="tableau">
            <thead>
                <tr>
                    <th>Échéance</th>
                    <th>Tâche</th>
                    <th>Liste</th>
                    <th>Priorité</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prochainesTaches as $tache): ?>
                    <tr>
                        <td><strong><?= e((string) $tache["echeance"]) ?></strong></td>
                        <td><?= e((string) $tache["titre"]) ?></td>
                        <td>
                            <a href="liste.php?id=<?= (int) $tache["liste_id"] ?>">
                                <?= e((string) $tache["liste_nom"]) ?>
                            </a>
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
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . "/inc/pied.php"; ?>