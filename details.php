<?php
require_once __DIR__ . '/connexion.php';

function h(string $valeur): string
{
    return htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Identifiant de commande invalide. <a href="historique.php">Retour</a>');
}

try {
    // Récupérer la commande
    $requete = $pdo->prepare(
        "SELECT * FROM commandes WHERE id = :id"
    );

    $requete->execute([':id' => $id]);
    $commande = $requete->fetch();

    if (!$commande) {
        http_response_code(404);
        exit('Commande introuvable. <a href="historique.php">Retour</a>');
    }

    // Récupérer les articles de cette commande
    $requeteArticles = $pdo->prepare(
        "SELECT nom_article, quantite, prix_unitaire, montant
         FROM details_commande
         WHERE id_commande = :id
         ORDER BY id ASC"
    );

    $requeteArticles->execute([':id' => $id]);
    $articles = $requeteArticles->fetchAll();

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Impossible de récupérer ce reçu.');
}

$dateCommande = date(
    'd/m/Y à H:i',
    strtotime($commande['date_commande'])
);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails du reçu - <?= h($commande['numero_recu']) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="header">
    <h1>Reçu Restaurant</h1>
    <p>Consultation d'un ancien reçu</p>
</header>

<main class="container">
    <section class="card ticket">

        <div class="ticket-entete">
            <h1>RESTAURANT LE DÉLICE</h1>
            <p>Dakar, Sénégal</p>
            <p>Téléphone : à compléter</p>
            <h2>TICKET DE CAISSE</h2>
        </div>

        <p class="ticket-numero">
            <strong>Numéro :</strong>
            <?= h($commande['numero_recu']) ?>
        </p>

        <p>
            <strong>Client :</strong>
            <?= h($commande['nom_client']) ?>
        </p>

        <p>
            <strong>Date :</strong>
            <?= h($dateCommande) ?>
        </p>

        <hr>

        <div class="ticket-ligne">
            <strong>Article</strong>
            <strong>Montant</strong>
        </div>

        <?php foreach ($articles as $article): ?>
            <div class="ticket-ligne">
                <span>
                    <?= h($article['nom_article']) ?><br>
                    <small>
                        <?= (int) $article['quantite'] ?> ×
                        <?= number_format(
                            (float) $article['prix_unitaire'],
                            0,
                            ',',
                            ' '
                        ) ?> FCFA
                    </small>
                </span>

                <span>
                    <?= number_format(
                        (float) $article['montant'],
                        0,
                        ',',
                        ' '
                    ) ?> FCFA
                </span>
            </div>
        <?php endforeach; ?>

        <div class="ticket-ligne">
            <span>Sous-total</span>
            <span>
                <?= number_format(
                    (float) $commande['sous_total'],
                    0,
                    ',',
                    ' '
                ) ?> FCFA
            </span>
        </div>

        <?php if ((float) $commande['remise'] > 0): ?>
            <div class="ticket-ligne">
                <span>Remise</span>
                <span>
                    - <?= number_format(
                        (float) $commande['remise'],
                        0,
                        ',',
                        ' '
                    ) ?> FCFA
                </span>
            </div>
        <?php endif; ?>

        <div class="montant-total">
            <strong>TOTAL</strong>
            <strong>
                <?= number_format(
                    (float) $commande['total'],
                    0,
                    ',',
                    ' '
                ) ?> FCFA
            </strong>
        </div>

        <p>
            <strong>Mode de paiement :</strong>
            <?= h($commande['mode_paiement']) ?>
        </p>

        <p class="ticket-merci">
            Merci de votre visite !<br>
            À bientôt et bon appétit.
        </p>

        <div class="actions">
            <button type="button" class="btn" onclick="window.print()">
                Imprimer ou enregistrer en PDF
            </button>

            <a class="retour" href="historique.php">
                Retour à l'historique
            </a>

            <a class="retour" href="index.php">
                Nouvelle commande
            </a>
        </div>

    </section>
</main>

</body>
</html>