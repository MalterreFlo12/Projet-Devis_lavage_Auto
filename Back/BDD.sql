-- ============================================================
-- Base de données : lavage automobile (prestations et produits)
-- Compatible MySQL / MariaDB
-- ============================================================

DROP DATABASE IF EXISTS lavage_auto;
CREATE DATABASE lavage_auto
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE lavage_auto;

-- ------------------------------------------------------------
-- Table 1 : prestations (document "Nos prestations")
-- ------------------------------------------------------------
CREATE TABLE prestations (
    id                   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nom                  VARCHAR(100)  NOT NULL,
    description_devis    TEXT          NOT NULL,
    temps_estime_minutes SMALLINT UNSIGNED NOT NULL,
    rdv_necessaire       TINYINT(1)    NOT NULL DEFAULT 1,
    prerequis            VARCHAR(255)  NULL,
    prix                 DECIMAL(8,2)  NOT NULL,
    img_prest            VARCHAR(100)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_prestations_nom (nom)
) ENGINE=InnoDB;

INSERT INTO prestations
    (nom, description_devis, temps_estime_minutes, rdv_necessaire, prerequis, prix, img_prest)
VALUES
('Lavage extérieur',
 'Prise de rendez-vous nécessaire.',
 120, 1, NULL, 69.00, '/Back/illustrations/lvg exte.jpg'),

('Lavage intérieur',
 'Prise de rendez-vous nécessaire.',
 60, 1, NULL, 59.00, '/Back/illustrations/lvg inte.jpg'),

('Lavage extérieur et intérieur',
 'Prise de rendez-vous nécessaire.',
 180, 1, NULL, 109.00, '/Back/illustrations/lvg inté exté.png'),

('Traitement céramique',
 'Prise de rendez-vous nécessaire. NB : Nécessite un lavage extérieur au préalable.',
 60, 1, 'Nécessite un lavage extérieur au préalable.', 39.00, '/Back/illustrations/céramic.jpg'),

('Lustrage intégral',
 'Prise de rendez-vous nécessaire. NB : Nécessite un lavage extérieur au préalable.',
 120, 1, 'Nécessite un lavage extérieur au préalable.', 49.00, '/Back/illustrations/lustrage.jpg');

-- ------------------------------------------------------------
-- Table 2 : produits (document "Nos produits")
-- ------------------------------------------------------------
CREATE TABLE produits (
    id                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nom               VARCHAR(100)  NOT NULL,
    description_devis TEXT          NOT NULL,
    prix              DECIMAL(8,2)  NOT NULL,
    img_prod          VARCHAR(100)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_produits_nom (nom)
) ENGINE=InnoDB;

INSERT INTO produits (nom, description_devis, prix, img_prod)
VALUES
('Coffret lavage normal',
 'Sous réserve de stock disponible. Pas de livraison possible, passez en magasin.',
 12.00, '/Back/illustrations/Coffret lavage normal.jpg'),

('Coffret lavage prémium',
 'Sous réserve de stock disponible. Pas de livraison possible, passez en magasin.',
 21.00, '/Back/illustrations/produit.jpg'),

('Coffret lavage exclusif',
 'Sous réserve de stock disponible. Pas de livraison possible, passez en magasin.',
 35.00, '/Back/illustrations/Coffret lavage exclusif.jpg'),

('Bouteille de savon ultra moussant',
 'Sous réserve de stock disponible. Pas de livraison possible, passez en magasin.',
 6.90, '/Back/illustrations/Bouteille de savon ultra moussant.jpg'),

('Pulvérisateur lustrant déperlant',
 'Sous réserve de stock disponible. Pas de livraison possible, passez en magasin.',
 4.90, '/Back/illustrations/Pulvérisateur lustrant déperlant.jpg'),

('Cire lustrante',
 'Sous réserve de stock disponible. Pas de livraison possible, passez en magasin.',
 16.90, '/Back/illustrations/Cire lustrante.jpg');