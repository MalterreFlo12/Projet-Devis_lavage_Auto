<?php
// ===== Connexion à la base (adaptez les identifiants) =====
try {
    $pdo = new PDO('mysql:host=localhost;dbname=lavage_auto;charset=utf8mb4', 'root', 'floflo12', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    exit('Le site est momentanément indisponible. Réessayez dans quelques minutes.');
}

$produits = $pdo->query('SELECT * FROM produits ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Autoluxe</title>
  <link rel="icon" href="Back/illustrations/autoluxe-symbole.png">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
  <link rel="stylesheet" href="produits.css">
</head>
<body>
 
  <!-- ===== Barre de navigation ===== -->
<header class="navbar">
    <nav class="navbar__inner" aria-label="Navigation principale">
 
        <a href="../index.html" class="logo">
            <img src="../Back/illustrations/autoluxe-symbole.png" alt="">
            <span class="logo__nom">Auto<span>luxe</span></span>
        </a>
 
        <!-- Menu burger (mobile) -->
        <input type="checkbox" id="burger-toggle" class="burger-toggle" aria-label="Ouvrir le menu">
        <label for="burger-toggle" class="burger" aria-hidden="true">
            <span></span><span></span><span></span>
        </label>
 
        <ul class="navbar__links">
            <li><a href="../index.html">Accueil</a></li>
            <li><a href="prestations.php">Prestations</a></li>
            <li><a href="produits.php" class="active" aria-current="page">Produits</a></li>
            <li><a href="devis.php">Faire un devis</a></li>
        </ul>
    </nav>
 
</header>
 
    <!-- ===== Cartes produits ===== -->
    <div class="carte_position">
    <?php foreach ($produits as $p): ?>
        <article class="carte_produit">
 
            <div class="carte__media">
                <img src="..<?= htmlspecialchars($p['img_prod']) ?>" alt="<?= htmlspecialchars($p['nom']) ?>" loading="lazy">
            </div>
            <div class="carte__trait"></div>
 
            <div class="carte__texte">
                <h3><?= htmlspecialchars($p['nom']) ?></h3>
                <p><?= htmlspecialchars($p['description_devis']) ?></p><br>
 
                <div class="carte__bas">
                    <div class="prix">
                        <span class="prix__label">Prix</span>
                        <span class="prix__montant"><?= number_format($p['prix'], 2, ',', ' ') ?>&nbsp;€</span>
                    </div>
                    <a href="/Front/devis.php" class="bouton">Faire un devis</a>
                </div>
            </div>
 
        </article>
    <?php endforeach; ?>
    </div>
 
</body>
</html>