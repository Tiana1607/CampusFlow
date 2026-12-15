CREATE TABLE categories_services (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nom         TEXT    NOT NULL UNIQUE,
    description TEXT,
    statut      TEXT    NOT NULL DEFAULT 'actif'
                CHECK (statut IN ('actif', 'inactif')),
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT,
    deleted_at  TEXT
);
CREATE INDEX idx_categories_services_statut
    ON categories_services(statut, deleted_at);

CREATE TABLE produits (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_id  INTEGER NOT NULL REFERENCES categories_services(id) ON DELETE RESTRICT,
    nom           TEXT    NOT NULL,
    description   TEXT,
    type          TEXT    NOT NULL CHECK (type IN ('service', 'billet')),
    evenement_id  INTEGER REFERENCES evenements(id) ON DELETE RESTRICT,
    prix          INTEGER NOT NULL CHECK (prix >= 0),
    statut        TEXT    NOT NULL DEFAULT 'actif'
                  CHECK (statut IN ('actif', 'inactif')),
    created_at    TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at    TEXT,
    deleted_at    TEXT,
    CHECK (
        (type = 'service' AND evenement_id IS NULL)
        OR (type = 'billet' AND evenement_id IS NOT NULL)
    ),
    UNIQUE (categorie_id, nom)
);
CREATE INDEX idx_produits_categorie_statut
    ON produits(categorie_id, statut, deleted_at);
CREATE INDEX idx_produits_evenement
    ON produits(evenement_id);
CREATE UNIQUE INDEX idx_produits_billet_evenement
    ON produits(evenement_id)
    WHERE type = 'billet';

CREATE TABLE commandes (
    id                    INTEGER PRIMARY KEY AUTOINCREMENT,
    etudiant_id           INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    statut                TEXT    NOT NULL DEFAULT 'en_attente'
                          CHECK (statut IN ('en_attente', 'en_cours', 'terminee', 'annulee', 'refusee')),
    statut_paiement       TEXT    NOT NULL DEFAULT 'a_payer'
                          CHECK (statut_paiement IN ('a_payer', 'paye', 'annule')),
    mode_paiement         TEXT    NOT NULL DEFAULT 'guichet_especes'
                          CHECK (mode_paiement = 'guichet_especes'),
    paiement_confirme_par INTEGER REFERENCES users(id) ON DELETE SET NULL,
    paye_at               TEXT,
    created_at            TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at            TEXT,
    deleted_at            TEXT
);
CREATE INDEX idx_commandes_etudiant_date
    ON commandes(etudiant_id, created_at);
CREATE INDEX idx_commandes_statut_paiement
    ON commandes(statut, statut_paiement, deleted_at);
CREATE INDEX idx_commandes_paiement_confirme_par
    ON commandes(paiement_confirme_par);

CREATE TABLE lignes_commande (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id    INTEGER NOT NULL REFERENCES commandes(id) ON DELETE CASCADE,
    produit_id     INTEGER NOT NULL REFERENCES produits(id) ON DELETE RESTRICT,
    quantite       INTEGER NOT NULL DEFAULT 1 CHECK (quantite > 0),
    prix_unitaire  INTEGER NOT NULL CHECK (prix_unitaire >= 0),
    created_at     TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE (commande_id, produit_id)
);
CREATE INDEX idx_lignes_commande_produit
    ON lignes_commande(produit_id);

CREATE TRIGGER trg_lignes_commande_billet_quantite_insert
BEFORE INSERT ON lignes_commande
WHEN (SELECT type FROM produits WHERE id = NEW.produit_id) = 'billet'
     AND NEW.quantite <> 1
BEGIN
    SELECT RAISE(ABORT, 'Un billet par étudiant et par événement.');
END;

CREATE TRIGGER trg_lignes_commande_billet_quantite_update
BEFORE UPDATE OF produit_id, quantite ON lignes_commande
WHEN (SELECT type FROM produits WHERE id = NEW.produit_id) = 'billet'
     AND NEW.quantite <> 1
BEGIN
    SELECT RAISE(ABORT, 'Un billet par étudiant et par événement.');
END;

ALTER TABLE inscriptions
    ADD COLUMN ligne_commande_id INTEGER
    REFERENCES lignes_commande(id) ON DELETE SET NULL;
ALTER TABLE inscriptions
    ADD COLUMN code_billet TEXT;
CREATE UNIQUE INDEX idx_inscriptions_ligne_commande
    ON inscriptions(ligne_commande_id)
    WHERE ligne_commande_id IS NOT NULL;
CREATE UNIQUE INDEX idx_inscriptions_code_billet
    ON inscriptions(code_billet)
    WHERE code_billet IS NOT NULL;
CREATE INDEX idx_inscriptions_evenement
    ON inscriptions(evenement_id);

INSERT OR IGNORE INTO categories_services (nom, description, statut) VALUES
    ('Scolarité', 'Prestations et documents du service de scolarité.', 'actif'),
    ('Vie étudiante', 'Services pratiques proposés aux étudiants.', 'actif'),
    ('Événements', 'Billetterie des événements du campus.', 'actif');

INSERT OR IGNORE INTO produits (categorie_id, nom, description, type, prix, statut)
SELECT id, 'Attestation de scolarité', 'Demande de document de scolarité.', 'service', 5000, 'actif'
FROM categories_services WHERE nom = 'Scolarité';

INSERT OR IGNORE INTO produits (categorie_id, nom, description, type, prix, statut)
SELECT id, 'Certificat numérique gratuit', 'Version numérique gratuite du certificat.', 'service', 0, 'actif'
FROM categories_services WHERE nom = 'Scolarité';

INSERT OR IGNORE INTO produits (categorie_id, nom, description, type, prix, statut)
SELECT id, 'Carte étudiante de remplacement', 'Remplacement d’une carte étudiante perdue.', 'service', 10000, 'actif'
FROM categories_services WHERE nom = 'Vie étudiante';

INSERT OR IGNORE INTO produits (categorie_id, nom, description, type, evenement_id, prix, statut)
SELECT c.id, 'Billet - ' || e.titre, 'Billet de démonstration ; tarif à confirmer par l’établissement.',
       'billet', e.id, 5000, 'actif'
FROM evenements e
JOIN categories_services c ON c.nom = 'Événements'
WHERE e.statut = 'publie'
  AND e.deleted_at IS NULL
  AND e.date_fin >= datetime('now')
  AND NOT EXISTS (
      SELECT 1 FROM produits p
      WHERE p.evenement_id = e.id AND p.type = 'billet'
  );
