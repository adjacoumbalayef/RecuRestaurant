<?php
$plats = [
    'Thiéboudiène' => 3000,
    'Yassa poulet' => 2500,
    'Mafé' => 2500,
    'Burger' => 2000,
    'Frites' => 1000,
    'Jus de bissap' => 500,
    'Eau minérale' => 500
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu Restaurant - Nouvelle commande</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="header">
    <h1>Reçu Restaurant</h1>
    <p>Gestion des commandes et tickets de caisse</p>
</header>

<main class="container">
    <section class="card">
        <h2>Nouvelle commande</h2>
        <p>Sélectionne les plats et les moyens de paiement.</p>

        <form action="recu.php" method="POST" id="formCommande">

            <div class="form-group">
                <label for="nom_client">Nom du client</label>
                <input
                    type="text"
                    id="nom_client"
                    name="nom_client"
                    maxlength="150"
                    placeholder="Ex. : Adama Diop"
                >
            </div>

            <h3>Plats et boissons</h3>

            <?php foreach ($plats as $nom => $prix): ?>
                <div class="ligne-plat">
                    <div class="plat-info">
                        <strong><?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?></strong>
                        <span><?= number_format($prix, 0, ',', ' ') ?> FCFA</span>
                    </div>

                    <input
                        type="hidden"
                        name="prix[<?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?>]"
                        value="<?= $prix ?>"
                    >

                    <label for="q_<?= md5($nom) ?>">Quantité</label>
                    <input
                        type="number"
                        id="q_<?= md5($nom) ?>"
                        name="quantite[<?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?>]"
                        value="0"
                        min="0"
                        max="100"
                        class="quantite"
                        data-prix="<?= $prix ?>"
                    >
                </div>
            <?php endforeach; ?>

            <div class="total-apercu">
                <span>Total estimé</span>
                <strong id="total">0 FCFA</strong>
            </div>

            <div class="form-group">
                <label for="remise">Remise (FCFA)</label>
                <input
                    type="number"
                    id="remise"
                    name="remise"
                    value="0"
                    min="0"
                    step="1"
                    required
                >
            </div>

            <div class="form-group">
                <label for="mode_paiement">Mode de paiement</label>
                <select id="mode_paiement" name="mode_paiement" required>
                    <option value="">-- Choisir un moyen de paiement --</option>
                    <option value="Orange Money">Orange Money</option>
                    <option value="Wave">Wave</option>
                    <option value="Carte bancaire">Carte bancaire</option>
                    <option value="Espèces">Espèces</option>
                    <option value="Virement">Virement bancaire</option>
                </select>
            </div>

            <button type="submit" class="btn">
                Générer le reçu
            </button>

            <a href="historique.php" class="retour">
                Consulter l'historique
            </a>
        </form>
    </section>
</main>

<script>
const quantites = document.querySelectorAll('.quantite');
const remiseInput = document.getElementById('remise');
const totalElement = document.getElementById('total');

function calculerTotal() {
    let total = 0;

    quantites.forEach(input => {
        const quantite = Math.max(0, Number(input.value) || 0);
        const prix = Number(input.dataset.prix);
        total += quantite * prix;
    });

    const remise = Math.max(0, Number(remiseInput.value) || 0);
    const totalFinal = Math.max(0, total - remise);

    totalElement.textContent =
        totalFinal.toLocaleString('fr-FR') + ' FCFA';
}

quantites.forEach(input => {
    input.addEventListener('input', calculerTotal);
});

remiseInput.addEventListener('input', calculerTotal);
</script>

</body>
</html>