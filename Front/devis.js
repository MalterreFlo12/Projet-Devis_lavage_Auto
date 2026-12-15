/* ============================================================
   Autoluxe : formulaire de devis
   - met à jour le récapitulatif et le total en direct
   - vérifie le formulaire
   - génère le devis en PDF avec jsPDF (dans le navigateur)
   - permet de vider le formulaire (bouton + après le téléchargement)
   ============================================================ */
(function () {
  'use strict';

  var form        = document.getElementById('devis-form');
  if (!form) return;                                   // base de données indisponible

  var zoneLignes  = document.getElementById('recap-lignes');
  var zoneTotal   = document.getElementById('recap-total');
  var notePrereq  = document.getElementById('note-prerequis');
  var zoneErreur  = document.getElementById('erreur');
  var boutonPdf   = document.getElementById('btn-pdf');
  var boutonVider = document.getElementById('btnVider');
  var champDate   = document.getElementById('date_rdv');

  // Couleurs de la charte (RVB) pour le PDF
  var NUIT   = [11, 37, 69];
  var AZUR   = [12, 123, 192];
  var EAU    = [23, 180, 232];
  var ECUME  = [233, 246, 252];
  var CITRON = [255, 201, 51];
  var GRIS   = [107, 122, 143];

  /* ---------- Outils ---------- */

  // Les montants sont calculés en centimes pour éviter les erreurs d'arrondi
  function enCentimes(prix) {
    return Math.round(parseFloat(prix) * 100);
  }

  function formatEuros(centimes) {
    return (centimes / 100).toFixed(2).replace('.', ',') + ' €';
  }

  // Dans le PDF, le symbole € n'existe pas dans la police standard : on écrit EUR
  function formatEurosPdf(centimes) {
    return (centimes / 100).toFixed(2).replace('.', ',') + ' EUR';
  }

  function deuxChiffres(n) {
    return (n < 10 ? '0' : '') + n;
  }

  function dateISO(d) {
    return d.getFullYear() + '-' + deuxChiffres(d.getMonth() + 1) + '-' + deuxChiffres(d.getDate());
  }

  function valeur(id) {
    return document.getElementById(id).value.trim();
  }

  function majuscule(texte) {
    return texte.charAt(0).toUpperCase() + texte.slice(1);
  }

  // La date du rendez-vous ne peut pas être dans le passé
  champDate.min = dateISO(new Date());

  /* ---------- Lecture de la sélection ---------- */

  function lireSelection() {
    var lignes = [];

    // Prestations cochées (quantité : 1)
    form.querySelectorAll('input[name="prestations[]"]:checked').forEach(function (c) {
      lignes.push({
        type: 'Prestation',
        nom: c.dataset.nom,
        qte: 1,
        pu: enCentimes(c.dataset.prix),
        avecPrerequis: c.dataset.prerequis === '1',
        estLavage: c.dataset.lavage === '1'
      });
    });

    // Produits avec une quantité supérieure à 0
    form.querySelectorAll('.js-produit').forEach(function (champ) {
      var qte = parseInt(champ.value, 10);
      if (isNaN(qte) || qte < 1) return;
      if (qte > 20) qte = 20;
      lignes.push({
        type: 'Produit',
        nom: champ.dataset.nom,
        qte: qte,
        pu: enCentimes(champ.dataset.prix),
        avecPrerequis: false,
        estLavage: false
      });
    });

    return lignes;
  }

  // Le traitement céramique et le lustrage demandent un lavage extérieur
  function messagePrerequis(lignes) {
    var concernees = lignes.filter(function (l) { return l.avecPrerequis; });
    var aUnLavage  = lignes.some(function (l) { return l.estLavage; });
    if (concernees.length === 0 || aUnLavage) return '';

    var noms = concernees.map(function (l) { return '« ' + l.nom + ' »'; }).join(' et ');
    var verbe = concernees.length > 1 ? 'nécessitent' : 'nécessite';
    return noms + ' ' + verbe + ' un lavage extérieur au préalable : ajoutez « Lavage extérieur » ou « Lavage extérieur et intérieur ».';
  }

  /* ---------- Récapitulatif en direct ---------- */

  function mettreAJourRecap() {
    var lignes = lireSelection();
    var total = 0;

    zoneLignes.innerHTML = '';

    if (lignes.length === 0) {
      var vide = document.createElement('li');
      vide.className = 'recap__vide';
      vide.textContent = 'Aucune sélection pour le moment.';
      zoneLignes.appendChild(vide);
    }

    lignes.forEach(function (l) {
      var sousTotal = l.pu * l.qte;
      total += sousTotal;

      var li = document.createElement('li');
      var gauche = document.createElement('span');
      var droite = document.createElement('span');
      gauche.textContent = (l.qte > 1 ? l.qte + ' × ' : '') + l.nom;
      droite.textContent = formatEuros(sousTotal);
      li.appendChild(gauche);
      li.appendChild(droite);
      zoneLignes.appendChild(li);
    });

    zoneTotal.textContent = formatEuros(total);

    // Avertissement immédiat si le lavage extérieur manque
    var msg = messagePrerequis(lignes);
    notePrereq.textContent = msg;
    notePrereq.hidden = (msg === '');
  }

  form.addEventListener('change', function () {
    effacerErreur();                // le message disparaît dès que l'on corrige
    mettreAJourRecap();
  });
  form.addEventListener('input', function (e) {
    if (e.target.classList.contains('js-produit')) {
      effacerErreur();
      mettreAJourRecap();
    }
  });

  /* ---------- Messages d'erreur ---------- */

  function afficherErreur(texte) {
    zoneErreur.textContent = texte;
    zoneErreur.hidden = false;
  }

  function effacerErreur() {
    zoneErreur.textContent = '';
    zoneErreur.hidden = true;
  }

  mettreAJourRecap();

  /* ---------- Vider le formulaire ---------- */

  function viderFormulaire() {
    form.reset();          // décoche les prestations, remet les quantités à 0, vide les textes et la date
    effacerErreur();       // efface un éventuel message d'erreur
    mettreAJourRecap();    // remet le récapitulatif et le total à zéro
  }

  boutonVider.addEventListener('click', function () {
    viderFormulaire();
    document.getElementById('prenom').focus();   // retour au premier champ
  });

  /* ---------- Chargement du logo pour le PDF ---------- */

  function chargerImage(src) {
    return new Promise(function (resolve) {
      var img = new Image();
      img.onload = function () {
        try {
          var canvas = document.createElement('canvas');
          canvas.width = img.naturalWidth;
          canvas.height = img.naturalHeight;
          canvas.getContext('2d').drawImage(img, 0, 0);
          resolve({ data: canvas.toDataURL('image/png'), w: img.naturalWidth, h: img.naturalHeight });
        } catch (e) {
          resolve(null);                               // le PDF se fait quand même, sans logo
        }
      };
      img.onerror = function () { resolve(null); };
      img.src = src;
    });
  }

  /* ---------- Génération du PDF ---------- */

  async function genererPDF(lignes) {
    var jsPDF = window.jspdf.jsPDF;
    var doc = new jsPDF({ unit: 'mm', format: 'a4' });

    var G = 15;            // marge gauche
    var D = 195;           // bord droit
    var maintenant = new Date();

    var reference = 'DV-' + maintenant.getFullYear() + deuxChiffres(maintenant.getMonth() + 1) +
                    deuxChiffres(maintenant.getDate()) + '-' + deuxChiffres(maintenant.getHours()) +
                    deuxChiffres(maintenant.getMinutes());
    var dateEmission = maintenant.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });

    /* --- Bandeau du haut --- */
    doc.setFillColor(NUIT[0], NUIT[1], NUIT[2]);
    doc.rect(0, 0, 210, 36, 'F');

    var logo = await chargerImage('../Back/illustrations/autoluxe-symbole.png');
    var xTitre = G;
    if (logo) {
      var hauteurLogo = 20;
      var largeurLogo = hauteurLogo * logo.w / logo.h;
      doc.addImage(logo.data, 'PNG', G, 8, largeurLogo, hauteurLogo);
      xTitre = G + largeurLogo + 4;
    }

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(24);
    doc.setTextColor(255, 255, 255);
    doc.text('Auto', xTitre, 23);
    doc.setTextColor(EAU[0], EAU[1], EAU[2]);
    doc.text('luxe', xTitre + doc.getTextWidth('Auto'), 23);

    doc.setTextColor(255, 255, 255);
    doc.setFontSize(22);
    doc.text('DEVIS', D, 17, { align: 'right' });
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(9);
    doc.setTextColor(191, 227, 245);
    doc.text('N° ' + reference, D, 24, { align: 'right' });
    doc.text('Émis le ' + dateEmission, D, 29, { align: 'right' });

    /* --- Blocs client et véhicule --- */
    function bloc(titre, textes, x, y, largeur) {
      doc.setFillColor(ECUME[0], ECUME[1], ECUME[2]);
      doc.roundedRect(x, y, largeur, 34, 3, 3, 'F');
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(10);
      doc.setTextColor(AZUR[0], AZUR[1], AZUR[2]);
      doc.text(titre.toUpperCase(), x + 5, y + 8);
      doc.setFont('helvetica', 'normal');
      doc.setTextColor(NUIT[0], NUIT[1], NUIT[2]);
      textes.forEach(function (t, i) {
        doc.text(doc.splitTextToSize(t, largeur - 10)[0], x + 5, y + 16 + i * 6);
      });
    }

    var vehicule = [valeur('marque') + ' ' + valeur('modele')];
    if (valeur('immat')) vehicule.push('Immatriculation : ' + valeur('immat'));

    bloc('Client', [valeur('prenom') + ' ' + valeur('nom'), valeur('email'), valeur('tel')], G, 46, 88);
    bloc('Véhicule', vehicule, 107, 46, 88);

    /* --- Tableau des lignes --- */
    var total = 0;
    var corps = lignes.map(function (l) {
      var sousTotal = l.pu * l.qte;
      total += sousTotal;
      return [l.nom, l.type, String(l.qte), formatEurosPdf(l.pu), formatEurosPdf(sousTotal)];
    });

    doc.autoTable({
      startY: 90,
      head: [['Désignation', 'Type', 'Qté', 'Prix unitaire', 'Total']],
      body: corps,
      theme: 'grid',
      margin: { left: G, right: 15, bottom: 20 },
      styles: { font: 'helvetica', fontSize: 10, cellPadding: 3, textColor: NUIT, lineColor: [214, 228, 238] },
      headStyles: { fillColor: NUIT, textColor: [255, 255, 255], fontStyle: 'bold' },
      alternateRowStyles: { fillColor: [244, 248, 251] },
      columnStyles: {
        1: { cellWidth: 28 },
        2: { cellWidth: 16, halign: 'center' },
        3: { cellWidth: 32, halign: 'right' },
        4: { cellWidth: 30, halign: 'right' }
      }
    });

    var y = doc.lastAutoTable.finalY + 8;

    // Passe à une nouvelle page s'il ne reste pas assez de place
    function assurerPlace(hauteur) {
      if (y + hauteur > 275) {
        doc.addPage();
        y = 20;
      }
    }

    /* --- Total --- */
    assurerPlace(16);
    doc.setFillColor(CITRON[0], CITRON[1], CITRON[2]);
    doc.roundedRect(D - 80, y, 80, 14, 3, 3, 'F');
    doc.setFont('helvetica', 'bold');
    doc.setTextColor(NUIT[0], NUIT[1], NUIT[2]);
    doc.setFontSize(11);
    doc.text('TOTAL', D - 76, y + 9);
    doc.setFontSize(14);
    doc.text(formatEurosPdf(total), D - 4, y + 9.5, { align: 'right' });
    y += 24;

    /* --- Rendez-vous souhaité --- */
    var aPrestation = lignes.some(function (l) { return l.type === 'Prestation'; });
    var aProduit    = lignes.some(function (l) { return l.type === 'Produit'; });

    if (champDate.value) {
      assurerPlace(16);
      var dateRdv = new Date(champDate.value + 'T12:00:00');
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(10);
      doc.setTextColor(AZUR[0], AZUR[1], AZUR[2]);
      doc.text('RENDEZ-VOUS SOUHAITÉ', G, y);
      doc.setFont('helvetica', 'normal');
      doc.setTextColor(NUIT[0], NUIT[1], NUIT[2]);
      doc.text(majuscule(dateRdv.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })), G, y + 6);
      y += 16;
    }

    /* --- Commentaire --- */
    if (valeur('commentaire')) {
      var texteCommentaire = doc.splitTextToSize(valeur('commentaire'), D - G);
      assurerPlace(10 + texteCommentaire.length * 5);
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(10);
      doc.setTextColor(AZUR[0], AZUR[1], AZUR[2]);
      doc.text('MESSAGE', G, y);
      doc.setFont('helvetica', 'normal');
      doc.setTextColor(NUIT[0], NUIT[1], NUIT[2]);
      doc.text(texteCommentaire, G, y + 6);
      y += 10 + texteCommentaire.length * 5;
    }

    /* --- Mentions (tirées de la base de données) --- */
    var mentions = [];
    if (aPrestation) mentions.push('Prestations réalisées sur rendez-vous.');
    if (aProduit)    mentions.push('Produits sous réserve de stock disponible. Pas de livraison possible, passez en magasin.');

    assurerPlace(6 + mentions.length * 5);
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(9);
    doc.setTextColor(GRIS[0], GRIS[1], GRIS[2]);
    mentions.forEach(function (m, i) {
      doc.text(m, G, y + i * 5);
    });

    /* --- Pied de page sur toutes les pages --- */
    var nbPages = doc.getNumberOfPages();
    for (var p = 1; p <= nbPages; p++) {
      doc.setPage(p);
      doc.setDrawColor(214, 228, 238);
      doc.line(G, 284, D, 284);
      doc.setFont('helvetica', 'normal');
      doc.setFontSize(8);
      doc.setTextColor(GRIS[0], GRIS[1], GRIS[2]);
      doc.text('Autoluxe · Devis ' + reference, G, 289);
      doc.text('Page ' + p + ' / ' + nbPages, D, 289, { align: 'right' });
    }

    /* --- Téléchargement --- */
    var nomFichier = (valeur('nom') + '-' + valeur('prenom'))
      .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-zA-Z0-9]+/g, '-').replace(/^-+|-+$/g, '').toLowerCase();
    doc.save('devis-autoluxe-' + (nomFichier || 'client') + '-' + dateISO(maintenant) + '.pdf');
  }

  /* ---------- Envoi du formulaire ---------- */

  form.addEventListener('submit', async function (e) {
    e.preventDefault();             // rien n'est envoyé au serveur : le PDF est créé ici
    effacerErreur();

    var lignes = lireSelection();

    if (lignes.length === 0) {
      afficherErreur('Sélectionnez au moins une prestation ou un produit.');
      return;
    }

    var msg = messagePrerequis(lignes);
    if (msg) {
      afficherErreur(msg);
      return;
    }

    var aPrestation = lignes.some(function (l) { return l.type === 'Prestation'; });
    if (aPrestation && !champDate.value) {
      afficherErreur('Choisissez une date souhaitée pour le rendez-vous.');
      champDate.focus();
      return;
    }

    if (!window.jspdf) {
      afficherErreur("Le générateur de PDF n'a pas pu se charger. Vérifiez votre connexion et rechargez la page.");
      return;
    }

    boutonPdf.disabled = true;
    try {
      await genererPDF(lignes);
      viderFormulaire();            // tous les champs sont vidés après le téléchargement
    } catch (err) {
      console.error(err);
      afficherErreur('Une erreur est survenue pendant la création du PDF.');
    } finally {
      boutonPdf.disabled = false;
    }
  });

})();