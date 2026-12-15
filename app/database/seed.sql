-- ============================================================
-- CampusFlow : données de test
-- Les utilisateurs (ids 1 à 4) sont créés par init.php avec
-- password_hash() avant l'exécution de ce fichier :
--   1 admin        2 responsable   3 et 4 étudiants (groupe L2-G1)
-- Les dates sont relatives à la date du jour.
-- ============================================================

PRAGMA foreign_keys = ON;

-- Salles
INSERT INTO salles (nom, batiment, capacite, statut) VALUES
    ('A101',        'Bâtiment A', 40,  'disponible'),
    ('A102',        'Bâtiment A', 35,  'disponible'),
    ('B201',        'Bâtiment B', 60,  'maintenance'),
    ('Salle info 1','Bâtiment C', 30,  'disponible'),
    ('Amphi 1',     'Bâtiment B', 200, 'disponible');

-- Annonces
INSERT INTO annonces (titre, contenu, auteur_id, statut, published_at) VALUES
    ('Bienvenue sur CampusFlow',
     'La plateforme est ouverte. Retrouvez ici les annonces, événements et emplois du temps.',
     2, 'publie', datetime('now', '-5 days')),
    ('Maintenance de la salle B201',
     'La salle B201 est fermée pour travaux jusqu''à nouvel ordre. Les cours sont déplacés en Amphi 1.',
     2, 'publie', datetime('now', '-1 day')),
    ('Calendrier des vacances (brouillon)',
     'Le calendrier sera publié après validation de la direction.',
     2, 'brouillon', NULL);

-- Événements
INSERT INTO evenements (titre, description, date_debut, date_fin, lieu, capacite, statut, createur_id) VALUES
    ('Conférence sur l''intelligence artificielle',
     'Conférence ouverte à tous les étudiants.',
     datetime('now', '+3 days', 'start of day', '+14 hours'),
     datetime('now', '+3 days', 'start of day', '+16 hours'),
     'Amphi 1', 150, 'publie', 2),
    ('Atelier PHP et FlightPHP',
     'Atelier pratique, places limitées.',
     datetime('now', '+7 days', 'start of day', '+9 hours'),
     datetime('now', '+7 days', 'start of day', '+12 hours'),
     'Salle info 1', 2, 'publie', 2),
    ('Réunion de rentrée',
     'Réunion terminée.',
     datetime('now', '-10 days', 'start of day', '+10 hours'),
     datetime('now', '-10 days', 'start of day', '+11 hours'),
     'Amphi 1', 100, 'termine', 2),
    ('Soirée CampusFlow - billetterie de démonstration',
     'Événement de test pour parcourir l’achat et la confirmation manuelle d’un billet.',
     datetime('now', '+14 days', 'start of day', '+18 hours'),
     datetime('now', '+14 days', 'start of day', '+20 hours'),
     'Amphi 1', 50, 'publie', 2);

-- Catalogue de démonstration. Les tarifs sont fictifs et à valider par l'établissement.
INSERT INTO categories_services (nom, description, statut) VALUES
    ('Scolarité', 'Prestations et documents du service de scolarité.', 'actif'),
    ('Vie étudiante', 'Services pratiques proposés aux étudiants.', 'actif'),
    ('Événements', 'Billetterie des événements du campus.', 'actif');

INSERT INTO produits (categorie_id, nom, description, type, prix, statut)
SELECT id, 'Attestation de scolarité', 'Demande de document de scolarité.', 'service', 5000, 'actif'
FROM categories_services WHERE nom = 'Scolarité';

INSERT INTO produits (categorie_id, nom, description, type, prix, statut)
SELECT id, 'Certificat numérique gratuit', 'Version numérique gratuite du certificat.', 'service', 0, 'actif'
FROM categories_services WHERE nom = 'Scolarité';

INSERT INTO produits (categorie_id, nom, description, type, prix, statut)
SELECT id, 'Carte étudiante de remplacement', 'Remplacement d’une carte étudiante perdue.', 'service', 10000, 'actif'
FROM categories_services WHERE nom = 'Vie étudiante';

INSERT INTO produits (categorie_id, nom, description, type, evenement_id, prix, statut)
SELECT c.id, 'Billet - Soirée CampusFlow', 'Billet de démonstration ; tarif à confirmer par l’établissement.',
       'billet', e.id, 5000, 'actif'
FROM categories_services c
CROSS JOIN evenements e
WHERE c.nom = 'Événements'
  AND e.titre = 'Soirée CampusFlow - billetterie de démonstration';

INSERT INTO inscriptions (evenement_id, user_id) VALUES
    (1, 3),
    (2, 3),
    (2, 4);   -- l'atelier (capacité 2) est complet

-- Commandes de démonstration : un billet payé au guichet et un service à payer.
INSERT INTO commandes
    (id, etudiant_id, statut, statut_paiement, mode_paiement, paiement_confirme_par, paye_at)
VALUES
    (1, 4, 'en_cours', 'paye', 'guichet_especes', 2, datetime('now', '-1 hour')),
    (2, 3, 'en_attente', 'a_payer', 'guichet_especes', NULL, NULL);

INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire)
SELECT 1, p.id, 1, p.prix
FROM produits p
JOIN evenements e ON e.id = p.evenement_id
WHERE p.type = 'billet'
  AND e.titre = 'Soirée CampusFlow - billetterie de démonstration';

INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire)
SELECT 2, p.id, 1, p.prix
FROM produits p
WHERE p.type = 'service'
  AND p.nom = 'Attestation de scolarité';

INSERT INTO inscriptions (evenement_id, user_id, ligne_commande_id, code_billet)
SELECT e.id, 4, lc.id, 'CF-DEMO-ETU4-001'
FROM lignes_commande lc
JOIN produits p ON p.id = lc.produit_id
JOIN evenements e ON e.id = p.evenement_id
WHERE lc.commande_id = 1
  AND p.type = 'billet';

-- Emplois du temps (groupe L2-G1)
INSERT INTO cours (intitule, date, heure_debut, heure_fin, salle_id, groupe, infos) VALUES
    ('Programmation web',  date('now', '+1 day'), '08:00', '10:00', 4, 'L2-G1', 'Apporter un ordinateur portable'),
    ('Base de données',    date('now', '+1 day'), '10:15', '12:15', 1, 'L2-G1', NULL),
    ('Génie logiciel',     date('now', '+2 days'), '08:00', '10:00', 2, 'L2-G1', NULL),
    ('Anglais technique',  date('now', '+3 days'), '14:00', '16:00', 1, 'L2-G1', 'Contrôle continu'),
    ('Algorithmique',      date('now', '+1 day'), '08:00', '10:00', 1, 'L2-G2', NULL);

-- Signalements
INSERT INTO signalements (titre, description, salle_id, localisation, priorite, statut, auteur_id, responsable_id, resolution) VALUES
    ('Vidéoprojecteur en panne',
     'Le vidéoprojecteur de la salle A101 ne s''allume plus.',
     1, NULL, 'haute', 'en_cours', 3, 2, NULL),
    ('Ampoule grillée dans le couloir',
     'Plusieurs ampoules sont grillées au premier étage.',
     NULL, 'Bâtiment A, 1er étage', 'basse', 'nouveau', 4, NULL, NULL),
    ('Fuite d''eau',
     'Une fuite d''eau au plafond de la salle B201.',
     3, NULL, 'urgente', 'resolu', 3, 2, 'Fuite réparée par le service technique.');

INSERT INTO historique (objet_type, objet_id, ancien_statut, nouveau_statut, auteur_id, commentaire, created_at) VALUES
    ('signalement', 1, 'nouveau',  'en_cours', 2, 'Pris en charge, technicien prévenu.', datetime('now', '-1 day')),
    ('signalement', 3, 'nouveau',  'en_cours', 2, 'Intervention programmée.',            datetime('now', '-3 days')),
    ('signalement', 3, 'en_cours', 'resolu',   2, 'Fuite réparée par le service technique.', datetime('now', '-2 days'));

-- Demandes administratives
INSERT INTO demandes (type, objet, description, etudiant_id, responsable_id, statut, motif) VALUES
    ('attestation',       'Attestation de scolarité', 'Besoin d''une attestation pour un dossier de bourse.', 3, NULL, 'en_attente', NULL),
    ('changement_groupe', 'Changement de groupe',     'Je souhaite passer du groupe L2-G1 au groupe L2-G2.',  4, 2,    'refusee',    'Le groupe L2-G2 est complet.'),
    ('certificat',        'Certificat de scolarité',  'Certificat pour un stage.',                            4, 2,    'acceptee',   NULL);

INSERT INTO historique (objet_type, objet_id, ancien_statut, nouveau_statut, auteur_id, commentaire, created_at) VALUES
    ('demande', 2, 'en_attente', 'refusee',  2, 'Le groupe L2-G2 est complet.', datetime('now', '-2 days')),
    ('demande', 3, 'en_attente', 'acceptee', 2, NULL,                            datetime('now', '-1 day'));

-- Notifications
INSERT INTO notifications (user_id, message, lien, lu, created_at) VALUES
    (3, 'Nouvelle annonce : Maintenance de la salle B201', '/annonces/2', 0, datetime('now', '-1 day')),
    (3, 'Votre inscription à « Conférence sur l''intelligence artificielle » est confirmée.', '/evenements/1', 1, datetime('now', '-2 days')),
    (4, 'Votre demande « Changement de groupe » a été refusée.', '/demandes/2', 0, datetime('now', '-2 days')),
    (4, 'Votre demande « Certificat de scolarité » a été acceptée.', '/demandes/3', 0, datetime('now', '-1 day')),
    (3, 'Votre signalement « Vidéoprojecteur en panne » est pris en charge.', '/signalements/1', 0, datetime('now', '-1 day'));

-- Journal d'activité
INSERT INTO journaux (user_id, action, objet_type, objet_id, details) VALUES
    (1, 'creation_compte',   'user',     2, 'Compte responsable créé'),
    (2, 'publication',       'annonce',  1, 'Annonce publiée'),
    (2, 'changement_statut', 'demande',  2, 'en_attente -> refusee');

-- Paramètres généraux
INSERT INTO parametres (cle, valeur) VALUES
    ('nom_etablissement', 'CampusFlow University'),
    ('taille_page',       '10'),
    ('tentatives_max',    '5'),
    ('duree_blocage_min', '10');
