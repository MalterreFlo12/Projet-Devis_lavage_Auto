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

$prestations = $pdo->query('SELECT * FROM prestations ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Prestations - Autoluxe</title>
  <link rel="icon" href="../Back/illustrations/autoluxe-symbole.png">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
  <link rel="stylesheet" href="produits.css">      <!-- cartes, prix, grille : partagés avec la page produits -->
  <link rel="stylesheet" href="prestations.css">   <!-- ajouts propres aux prestations -->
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
            <li><a href="prestations.php" class="active" aria-current="page">Prestations</a></li>
            <li><a href="produits.php">Produits</a></li>
            <li><a href="devis.php">Faire un devis</a></li>
        </ul>
    </nav>

</header>

    <!-- ===== Cartes prestations ===== -->
    <div class="carte_position">
    <?php foreach ($prestations as $p):
        // Durée : 120 -> "2 h", 90 -> "1 h 30", 45 -> "45 min"
        $h = intdiv($p['temps_estime_minutes'], 60);
        $m = $p['temps_estime_minutes'] % 60;
        $duree = $h === 0 ? $m . ' min' : ($m === 0 ? $h . ' h' : $h . ' h ' . sprintf('%02d', $m));
    ?>
        <article class="carte_produit">

            <div class="carte__media">
                <img src="..<?= htmlspecialchars($p['img_prest']) ?>" alt="<?= htmlspecialchars($p['nom']) ?>" loading="lazy">
            </div>
            <div class="carte__trait"></div>

            <div class="carte__texte">
                <h3><?= htmlspecialchars($p['nom']) ?></h3>

                <div class="carte__infos">
                    <span class="badge"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M12 7v5l3.5 2" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>Durée : <?= $duree ?></span>
                    <?php if ($p['rdv_necessaire']): ?>
                    <span class="badge"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="3" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M3.5 10h17M8 3v4M16 3v4" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>Sur rendez-vous</span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($p['prerequis'])): ?>
                <div class="carte__prerequis"><?= htmlspecialchars($p['prerequis']) ?></div>
                <?php endif; ?>

                <div class="carte__bas">
                    <div class="prix">
                        <span class="prix__label">Prix</span>
                        <span class="prix__montant"><?= number_format($p['prix'], 2, ',', ' ') ?>&nbsp;€</span>
                    </div>
                    <a href="devis.php" class="bouton">Faire un devis</a>
                </div>
            </div>

        </article>
    <?php endforeach; ?>
    </div>

</body>
</html>