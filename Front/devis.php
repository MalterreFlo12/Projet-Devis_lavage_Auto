<?php
// ---- Connexion à la base : à adapter ----
$dsn  = 'mysql:host=localhost;dbname=lavage_auto;charset=utf8mb4';
$user = 'root';
$pass = 'floflo12';

// ---- Petites fonctions d'affichage ----
function h($texte) {
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

function euros($montant) {
    return number_format((float) $montant, 2, ',', ' ') . "\u{00A0}€";
}

function duree($minutes) {
    $heures = intdiv((int) $minutes, 60);
    $reste  = (int) $minutes % 60;
    if ($heures === 0) return $reste . ' min';
    return $heures . ' h' . ($reste ? ' ' . $reste . ' min' : '');
}

// ---- Lecture des tarifs ----
$prestations = [];
$produits    = [];
$erreurBase  = '';

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $prestations = $pdo->query('SELECT id, nom, temps_estime_minutes, prerequis, prix FROM prestations ORDER BY id')->fetchAll();
    $produits    = $pdo->query('SELECT id, nom, prix FROM produits ORDER BY id')->fetchAll();
} catch (PDOException $e) {
    $erreurBase = "Les tarifs ne sont pas disponibles pour le moment. Merci de réessayer plus tard.";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Faire un devis - Autoluxe</title>
  <link rel="icon" href="../Back/illustrations/autoluxe-symbole.png">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
  <link rel="stylesheet" href="devis.css">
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
        <li><a href="produits.php">Produits</a></li>
        <li><a href="devis.php" class="active" aria-current="page">Faire un devis</a></li>
      </ul>
    </nav>
  </header>

  <!-- ===== Formulaire de devis ===== -->
  <main class="devis">

    <div class="devis__intro">
      <h1>Faire un devis</h1>
      <p>Choisissez vos prestations et vos produits, renseignez vos coordonnées, puis téléchargez votre devis en PDF.</p>
    </div>

    <?php if ($erreurBase): ?>
      <p class="message message--erreur"><?= h($erreurBase) ?></p>
    <?php else: ?>

    <form id="devis-form" class="devis__grille">

      <div class="devis__champs">

        <!-- 1. Coordonnées -->
        <section class="panneau">
          <h2><span class="num">1</span> Vos coordonnées</h2>
          <div class="champs">
            <div class="champ">
              <label for="prenom">Prénom</label>
              <input type="text" id="prenom" autocomplete="given-name" required>
            </div>
            <div class="champ">
              <label for="nom">Nom</label>
              <input type="text" id="nom" autocomplete="family-name" required>
            </div>
            <div class="champ">
              <label for="email">Adresse e-mail</label>
              <input type="email" id="email" autocomplete="email" required>
            </div>
            <div class="champ">
              <label for="tel">Téléphone</label>
              <input type="tel" id="tel" autocomplete="tel" required>
            </div>
          </div>
        </section>

        <!-- 2. Véhicule -->
        <section class="panneau">
          <h2><span class="num">2</span> Votre véhicule</h2>
          <div class="champs">
            <div class="champ">
              <label for="marque">Marque</label>
              <input type="text" id="marque" placeholder="Renault" required>
            </div>
            <div class="champ">
              <label for="modele">Modèle</label>
              <input type="text" id="modele" placeholder="Clio" required>
            </div>
            <div class="champ">
              <label for="immat">Immatriculation <small>(facultatif)</small></label>
              <input type="text" id="immat" placeholder="AB-123-CD">
            </div>
          </div>
        </section>

        <!-- 3. Prestations (table prestations) -->
        <section class="panneau">
          <h2><span class="num">3</span> Prestations <small>sur rendez-vous</small></h2>
          <div class="choix-liste">
            <?php foreach ($prestations as $p): ?>
              <label class="choix">
                <input type="checkbox" name="prestations[]" value="<?= (int) $p['id'] ?>"
                       data-nom="<?= h($p['nom']) ?>"
                       data-prix="<?= h($p['prix']) ?>"
                       data-prerequis="<?= $p['prerequis'] ? '1' : '0' ?>"
                       data-lavage="<?= strpos($p['nom'], 'Lavage extérieur') === 0 ? '1' : '0' ?>">
                <span class="choix__corps">
                  <span class="choix__nom"><?= h($p['nom']) ?></span>
                  <span class="choix__info">Durée estimée : <?= h(duree($p['temps_estime_minutes'])) ?></span>
                  <?php if ($p['prerequis']): ?>
                    <span class="choix__alerte"><?= h($p['prerequis']) ?></span>
                  <?php endif; ?>
                </span>
                <span class="choix__prix"><?= euros($p['prix']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
          <p id="note-prerequis" class="message message--attention" hidden></p>

          <div class="champ champ--date">
            <label for="date_rdv">Date souhaitée du rendez-vous</label>
            <input type="date" id="date_rdv">
          </div>
        </section>

        <!-- 4. Produits (table produits) -->
        <section class="panneau">
          <h2><span class="num">4</span> Produits <small>à retirer en magasin</small></h2>
          <div class="choix-liste">
            <?php foreach ($produits as $p): ?>
              <div class="choix choix--produit">
                <span class="choix__corps">
                  <span class="choix__nom"><?= h($p['nom']) ?></span>
                  <span class="choix__info"><?= euros($p['prix']) ?> l'unité</span>
                </span>
                <label class="qte">
                  <span>Qté</span>
                  <input type="number" class="js-produit" min="0" max="20" value="0" inputmode="numeric"
                         data-nom="<?= h($p['nom']) ?>"
                         data-prix="<?= h($p['prix']) ?>">
                </label>
              </div>
            <?php endforeach; ?>
          </div>
          <p class="aide">Sous réserve de stock disponible. Pas de livraison possible, passez en magasin.</p>
        </section>

        <!-- 5. Commentaire -->
        <section class="panneau">
          <h2><span class="num">5</span> Un message ? <small>facultatif</small></h2>
          <div class="champ">
            <label for="commentaire">Précisions pour votre devis</label>
            <textarea id="commentaire" rows="4"></textarea>
          </div>
        </section>

      </div>

      <!-- Récapitulatif -->
      <aside class="recap" aria-live="polite">
        <h2>Votre devis</h2>
        <ul id="recap-lignes" class="recap__lignes"></ul>
        <div class="recap__total">
          <span>Total</span>
          <strong id="recap-total">0,00&nbsp;€</strong>
        </div>
        <p id="erreur" class="message message--erreur" role="alert" hidden></p>
        <button type="submit" id="btn-pdf" class="bouton bouton--plein">Télécharger le devis (PDF)</button><br>
        <button type="button" id="btnVider" class="bouton bouton--plein">Vider</button>
      </aside>

    </form>

    <?php endif; ?>
  </main>

  <!-- Bibliothèques PDF (jsPDF + tableau) -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
  <script src="devis.js"></script>
</body>
</html>