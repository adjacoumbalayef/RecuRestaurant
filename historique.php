<?php
require_once __DIR__ . '/connexion.php';

function h(string $valeur): string
{
    return htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
}

$recherche = trim($_GET['recherche'] ?? '');
$commandes = [];
$erreur = '';

try {
    if ($recherche !== '') {
        $sql = "SELECT * FROM commandes
                WHERE numero_recu LIKE :numero
                   OR nom_client LIKE :client
                   OR mode_paiement LIKE :mode
                ORDER BY id DESC";

        $requete = $pdo->prepare($sql);
        $terme = '%' . $recherche . '%';

        $requete->execute([
            ':numero' => $terme,
            ':client' => $terme,
            ':mode' => $terme
        ]);

        $commandes = $requete->fetchAll();
    } else {
        $requete = $pdo->query(
            "SELECT * FROM commandes ORDER BY id DESC"
        );

        $commandes = $requete->fetchAll();
    }

    $totalRequete = $pdo->query(
        "SELECT
            COALESCE(SUM(sous_total), 0) AS sous_total_general,
            COALESCE(SUM(remise), 0) AS remises,
            COALESCE(SUM(total), 0) AS total_general,
            COUNT(*) AS nombre_commandes
         FROM commandes"
    );

    $statistiques = $totalRequete->fetch();

} catch (PDOException $e) {
    error_log($e->getMessage());
    $erreur = "Impossible de récupérer les commandes.";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu Restaurant - Historique</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="header">
    <h1>Reçu Restaurant</h1>
    <p>Historique des commandes</p>
</header>

<main class="container">
    <section class="card">
        <h2>Historique des commandes</h2>

        <?php if ($erreur !== ''): ?>
            <p><?= h($erreur) ?></p>
        <?php else: ?>

            <div class="total-apercu">
                <span>Nombre de commandes</span>
                <strong>
                    <?= (int) $statistiques['nombre_commandes'] ?>
                </strong>
            </div>

            <div class="total-apercu">
                <span>Total des ventes enregistrées</span>
                <strong>
                    <?= number_format(
                        (float) $statistiques['total_general'],
                        0,
                        ',',
                        ' '
                    ) ?> FCFA
                </strong>
            </div>

            <form method="GET" action="historique.php">
                <div class="form-group">
                    <label for="recherche">Rechercher une commande</label>
                    <input
                        type="search"
                        id="recherche"
                        name="recherche"
                        value="<?= h($recherche) ?>"
                        placeholder="Numéro, client ou mode de paiement"
                    >
                </div>

                <button type="submit" class="btn">Rechercher</button>
            </form>

            <p>
                <a class="retour" href="index.php">
                    + Enregistrer une nouvelle commande
                </a>
            </p>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Numéro du reçu</th>
                            <th>Client</th>
                            <th>Paiement</th>
                            <th>Total</th>
                            <th>Date</th>
                            <th>Détails</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (count($commandes) === 0): ?>
                        <tr>
                            <td colspan="6">Aucune commande trouvée.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($commandes as $commande): ?>
                            <tr>
                                <td><?= h($commande['numero_recu']) ?></td>
                                <td><?= h($commande['nom_client']) ?></td>
                                <td><?= h($commande['mode_paiement']) ?></td>
                                <td>
                                    <?= number_format(
                                        (float) $commande['total'],
                                        0,
                                        ',',
                                        ' '
                                    ) ?> FCFA
                                </td>
                                <td>
                                    <?= h(
                                        date(
                                            'd/m/Y H:i',
                                            strtotime($commande['date_commande'])
                                        )
                                    ) ?>
                                </td>
                                <td>
                                    <a
                                        class="lien-detail"
                                        href="details.php?id=<?= (int) $commande['id'] ?>"
                                    >
                                        Voir
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </section>
</main>

</body>
</html>