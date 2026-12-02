<?php
declare(strict_types=1);

/**
 * Échappe une chaîne de caractères pour un affichage HTML sécurisé (Règle S2).
 */
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? "", ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

/**
 * Indique si un utilisateur est actuellement connecté.
 */
function estConnecte(): bool
{
    return isset($_SESSION["utilisateur_id"], $_SESSION["utilisateur_identifiant"]);
}

/**
 * Renvoie l'identifiant de l'utilisateur connecté, ou null s'il ne l'est pas.
 */
function utilisateurConnecteId(): ?int
{
    if (!estConnecte()) {
        return null;
    }
    return (int) $_SESSION["utilisateur_id"];
}

/**
 * Renvoie le nom/identifiant de l'utilisateur connecté, ou null.
 */
function utilisateurConnecteNom(): ?string
{
    if (!estConnecte()) {
        return null;
    }
    return (string) $_SESSION["utilisateur_identifiant"];
}

/**
 * Enregistre un message flash (type : "succes", "erreur", "info") en session.
 */
function ajouterMessage(string $type, string $texte): void
{
    $_SESSION["messages"][] = [
        "type"  => $type,
        "texte" => $texte,
    ];
}

/**
 * Récupère puis supprime tous les messages flash de la session.
 *
 * @return array<int, array{type: string, texte: string}>
 */
function consommerMessages(): array
{
    $messages = $_SESSION["messages"] ?? [];
    unset($_SESSION["messages"]);
    return $messages;
}

/**
 * Redirige vers une URL et arrête immédiatement l'exécution du script.
 */
function rediriger(string $chemin): never
{
    header("Location: " . $chemin);
    exit;
}

/**
 * Réserve la page courante aux utilisateurs connectés (Règle S5).
 * Redirige vers connexion.php avec un message si le visiteur n'est pas connecté.
 */
function exigerConnexion(): void
{
    if (!estConnecte()) {
        ajouterMessage("erreur", "Vous devez être connecté pour accéder à cette page.");
        rediriger("connexion.php");
    }
}

/**
 * Libellés autorisés pour le statut d'une tâche.
 *
 * @return array<string, string>
 */
function libellesStatuts(): array
{
    return [
        "a_faire"  => "À faire",
        "en_cours" => "En cours",
        "terminee" => "Terminée",
    ];
}

/**
 * Libellés autorisés pour la priorité d'une tâche.
 *
 * @return array<string, string>
 */
function libellesPriorites(): array
{
    return [
        "basse"   => "Basse",
        "normale" => "Normale",
        "haute"   => "Haute",
    ];
}

/**
 * Renvoie le libellé d'un statut, ou "Inconnu" si non reconnu.
 */
function libelleStatut(string $statut): string
{
    return libellesStatuts()[$statut] ?? "Inconnu";
}

/**
 * Renvoie le libellé d'une priorité, ou "Inconnue" si non reconnue.
 */
function libellePriorite(string $priorite): string
{
    return libellesPriorites()[$priorite] ?? "Inconnue";
}

/**
 * Renvoie la classe CSS du badge associé à un statut.
 */
function classeStatut(string $statut): string
{
    return match ($statut) {
        "terminee" => "badge badge-vert",
        "en_cours" => "badge badge-bleu",
        default    => "badge badge-gris",
    };
}

/**
 * Renvoie la classe CSS du badge associé à une priorité.
 */
function classePriorite(string $priorite): string
{
    return match ($priorite) {
        "haute"   => "badge badge-rouge",
        "normale" => "badge badge-ambre",
        default   => "badge badge-gris",
    };
}

/**
 * Filtre et trie un tableau de tâches selon les critères choisis.
 *
 * @param array<int, array<string, mixed>> $taches
 * @return array<int, array<string, mixed>>
 */
function filtrerEtTrierTaches(
    array $taches,
    string $statut = "",
    string $priorite = "",
    string $recherche = "",
    string $tri = "date_creation"
): array {
    $statutsAutorises = libellesStatuts();
    $prioritesAutorisees = libellesPriorites();

    $trisAutorises = [
        "date_creation",
        "titre",
        "echeance",
    ];

    // Repli sécurisé sur le tri par défaut si la valeur demandée est inconnue
    if (!in_array($tri, $trisAutorises, true)) {
        $tri = "date_creation";
    }

    $resultat = $taches;

    // Filtre par statut (uniquement si le statut fait partie des valeurs autorisées)
    if ($statut !== "" && isset($statutsAutorises[$statut])) {
        $resultat = array_filter(
            $resultat,
            fn(array $tache): bool => (string) ($tache["statut"] ?? "") === $statut
        );
    }

    // Filtre par priorité (uniquement si la priorité fait partie des valeurs autorisées)
    if ($priorite !== "" && isset($prioritesAutorisees[$priorite])) {
        $resultat = array_filter(
            $resultat,
            fn(array $tache): bool => (string) ($tache["priorite"] ?? "") === $priorite
        );
    }

    // Recherche insensible à la casse dans le titre (et la description si présente)
    $motCle = trim($recherche);
    if ($motCle !== "") {
        $motCleMinuscule = mb_strtolower($motCle);
        $resultat = array_filter(
            $resultat,
            fn(array $tache): bool => str_contains(
                mb_strtolower((string) ($tache["titre"] ?? "")),
                $motCleMinuscule
            ) || str_contains(
                mb_strtolower((string) ($tache["description"] ?? "")),
                $motCleMinuscule
            )
        );
    }

    // Réindexation avant tri avec usort()
    $resultat = array_values($resultat);

    usort($resultat, function (array $a, array $b) use ($tri): int {
        return match ($tri) {
            "titre" => strnatcasecmp((string) ($a["titre"] ?? ""), (string) ($b["titre"] ?? "")),
            "echeance" => (function () use ($a, $b): int {
                $echA = $a["echeance"] ?? null;
                $echB = $b["echeance"] ?? null;

                // Les tâches sans échéance passent après celles qui ont une échéance
                if ($echA === null && $echB === null) {
                    return ((int) ($a["id"] ?? 0)) <=> ((int) ($b["id"] ?? 0));
                }
                if ($echA === null) {
                    return 1;
                }
                if ($echB === null) {
                    return -1;
                }

                $cmp = strcmp((string) $echA, (string) $echB);
                return $cmp !== 0 ? $cmp : (((int) ($a["id"] ?? 0)) <=> ((int) ($b["id"] ?? 0)));
            })(),
            default => (function () use ($a, $b): int {
                $cmp = strcmp((string) ($a["date_creation"] ?? ""), (string) ($b["date_creation"] ?? ""));
                return $cmp !== 0 ? $cmp : (((int) ($a["id"] ?? 0)) <=> ((int) ($b["id"] ?? 0)));
            })(),
        };
    });

    return $resultat;
}