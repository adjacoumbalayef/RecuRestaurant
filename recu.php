<?php
require_once __DIR__ . '/connexion.php';

function h(string $valeur): string
{
    return htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Menu et prix de référence côté serveur.
$menu = [
    'Thiéboudiène' => 3000,
    'Yassa poulet' => 2500,
    'Mafé' => 2500,
    'Burger' => 2000,
    'Frites' => 1000,
    'Jus de bissap' => 500,
    'Eau minérale' => 500
];

$modesAutorises = [
    'Orange Money',
    'Wave',
    'Carte bancaire',
    'Espèces',
    'Virement'
];

$nomClient = trim($_POST['nom_client'] ?? '');
$modePaiement = $_POST['mode_paiement'] ?? '';
$quantites = $_POST['quantite'] ?? [];
$remiseBrute = $_POST['remise'] ?? '0';

if ($nomClient === '') {
    $nomClient = 'Client';
}

if (
    strlen($nomClient) > 150 ||
    !in_array($modePaiement, $modesAutorises, true) ||
    !is_array($quantites) ||
    !is_string($remiseBrute) ||
    !preg_match('/^\d+$/', $remiseBrute)
) {
    exit('Informations invalides. <a href="index.php">Retour</a>');
}

$remise = (int) $remiseBrute;

if ($remise > 1000000000) {
    exit('Remise trop élevée. <a href="index.php">Retour</a>');
}

$articles = [];
$sousTotal = 0;

foreach ($menu as $nom => $prix) {
    $quantiteBrute = $quantites[$nom] ?? '0';

    if (
        !is_string($quantiteBrute) ||
        !preg_match('/^\d+$/', $quantiteBrute)
    ) {
        exit('Quantité invalide. <a href="index.php">Retour</a>');
    }

    $quantite = (int) $quantiteBrute;

    if ($quantite > 100) {
        exit('Quantité trop élevée. <a href="index.php">Retour</a>');
    }

    if ($quantite > 0) {
        $montantArticle = $quantite * $prix;
        $sousTotal += $montantArticle;

        $articles[] = [
            'nom' => $nom,
            'quantite' => $quantite,
            'prix' => $prix,
            'montant' => $montantArticle
        ];
    }
}

if (count($articles) === 0) {
    exit('Ajoute au moins un plat. <a href="index.php">Retour</a>');
}

$total = $sousTotal - $remise;

if ($remise > $sousTotal) {
    exit('La remise ne peut pas dépasser le sous-total. <a href="index.php">Retour</a>');
}

if (strlen($nomClient) > 150) {
    exit('Nom du client trop long. <a href="index.php">Retour</a>');
}

try {
    $pdo->beginTransaction();

    $numeroRecu = 'REST-' . date('Ymd-His')
        . '-' . strtoupper(bin2hex(random_bytes(4)));

    $sqlCommande = "INSERT INTO commandes
        (numero_recu, nom_client, mode_paiement, sous_total, remise, total)
        VALUES (:numero, :client, :mode, :sous_total, :remise, :total)";

    $requeteCommande = $pdo->prepare($sqlCommande);

    $requeteCommande->execute([
        ':numero' => $numeroRecu,
        ':client' => $nomClient,
        ':mode' => $modePaiement,
        ':sous_total' => $sousTotal,
        ':remise' => $remise,
        ':total' => $total
    ]);

    $idCommande = (int) $pdo->lastInsertId();

    $sqlDetail = "INSERT INTO details_commande
        (id_commande, nom_article, quantite, prix_unitaire, montant)
        VALUES (:id, :article, :quantite, :prix, :montant)";

    $requeteDetail = $pdo->prepare($sqlDetail);

    foreach ($articles as $article) {
        $requeteDetail->execute([
            ':id' => $idCommande,
            ':article' => $article['nom'],
            ':quantite' => $article['quantite'],
            ':prix' => $article['prix'],
            ':montant' => $article['montant']
        ]);
    }

    $pdo->commit();

    $dateCommande = date('d/m/Y H:i');

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    http_response_code(500);

    exit(
        "Impossible d'enregistrer la commande. "
        . '<a href="index.php">Retour au formulaire</a>'
    );
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu Restaurant - <?= h($numeroRecu) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="header">
    <h1>Reçu Restaurant</h1>
    <p>Votre ticket de caisse</p>
</header>

<main class="container">
    <section class="card ticket">

        <div class="ticket-entete">
            <h1>RESTAURANT LE DÉLICE</h1>
            <p>Adresse : Dakar, Sénégal</p>
            <p>Téléphone : à compléter</p>
            <h2>TICKET DE CAISSE</h2>
        </div>

        <p class="ticket-numero">
            <strong>Numéro :</strong>
            <?= h($numeroRecu) ?>
        </p>

        <p>
            <strong>Client :</strong>
            <?= h($nomClient) ?>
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
                    <?= h($article['nom']) ?><br>
                    <small>
                        <?= $article['quantite'] ?> ×
                        <?= number_format($article['prix'], 0, ',', ' ') ?> FCFA
                    </small>
                </span>

                <span>
                    <?= number_format($article['montant'], 0, ',', ' ') ?> FCFA
                </span>
            </div>
        <?php endforeach; ?>

        <div class="ticket-ligne">
            <span>Sous-total</span>
            <span><?= number_format($sousTotal, 0, ',', ' ') ?> FCFA</span>
        </div>

        <?php if ($remise > 0): ?>
            <div class="ticket-ligne">
                <span>Remise</span>
                <span>- <?= number_format($remise, 0, ',', ' ') ?> FCFA</span>
            </div>
        <?php endif; ?>

        <div class="montant-total">
            <strong>TOTAL À PAYER</strong>
            <strong><?= number_format($total, 0, ',', ' ') ?> FCFA</strong>
        </div>

        <p>
            <strong>Mode de paiement :</strong>
            <?= h($modePaiement) ?>
        </p>

        <p class="ticket-merci">
            Merci de votre visite !<br>
            À bientôt et bon appétit.
        </p>

        <div class="actions">
            <button class="btn" type="button" onclick="window.print()">
                Imprimer ou enregistrer en PDF
            </button>

            <a class="retour" href="index.php">
                Nouvelle commande
            </a>

            <a class="retour" href="historique.php">
                Voir l'historique des commandes
            </a>
        </div>

    </section>
</main>

</body>
</html>