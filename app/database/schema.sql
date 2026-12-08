-- ============================================================
-- CampusFlow : schéma SQLite
-- Dates stockées en TEXT au format 'YYYY-MM-DD HH:MM:SS'
-- Booléens : INTEGER 0/1
-- Suppression logique : colonne deleted_at (NULL = actif)
-- ============================================================

PRAGMA foreign_keys = ON;

-- ------------------------------------------------------------
-- Utilisateurs
-- ------------------------------------------------------------
CREATE TABLE users (
    id                   INTEGER PRIMARY KEY AUTOINCREMENT,
    nom                  TEXT    NOT NULL,
    prenom               TEXT    NOT NULL,
    email                TEXT    NOT NULL UNIQUE,
    mot_de_passe_hash    TEXT    NOT NULL,
    role                 TEXT    NOT NULL DEFAULT 'etudiant'
                         CHECK (role IN ('etudiant', 'responsable', 'admin')),
    groupe               TEXT,
    actif                INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    statut               TEXT    NOT NULL DEFAULT 'en_attente'
                         CHECK (statut IN ('en_attente', 'approuve', 'refuse')),
    peut_gerer_planning  INTEGER NOT NULL DEFAULT 0 CHECK (peut_gerer_planning IN (0, 1)),
    langue               TEXT    NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications_actives INTEGER NOT NULL DEFAULT 1 CHECK (notifications_actives IN (0, 1)),
    created_at           TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at           TEXT,
    deleted_at           TEXT
);
CREATE INDEX idx_users_role    ON users(role);
CREATE INDEX idx_users_statut  ON users(statut);
CREATE INDEX idx_users_deleted ON users(deleted_at);

-- Demandes de modification des identifiants (e-mail, mot de passe)
CREATE TABLE demandes_compte (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id           INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    type              TEXT    NOT NULL
                      CHECK (type IN ('email', 'mot_de_passe', 'reinitialisation')),
    email_actuel      TEXT,
    email_demande     TEXT,
    mot_de_passe_hash TEXT,
    statut            TEXT    NOT NULL DEFAULT 'en_attente'
                      CHECK (statut IN ('en_attente', 'acceptee', 'refusee')),
    motif             TEXT,
    traite_par        INTEGER REFERENCES users(id) ON DELETE SET NULL,
    traite_at         TEXT,
    created_at        TEXT    NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX idx_demandes_compte_user ON demandes_compte(user_id, statut);
CREATE UNIQUE INDEX idx_demandes_compte_pending
    ON demandes_compte(user_id, type)
    WHERE statut = 'en_attente';

-- Tentatives de connexion (limite de tentatives)
CREATE TABLE login_attempts (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    email      TEXT NOT NULL,
    ip         TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX idx_login_attempts ON login_attempts(email, created_at);

-- ------------------------------------------------------------
-- Annonces
-- ------------------------------------------------------------
CREATE TABLE annonces (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    titre        TEXT    NOT NULL,
    contenu      TEXT    NOT NULL,
    auteur_id    INTEGER NOT NULL REFERENCES users(id),
    statut       TEXT    NOT NULL DEFAULT 'brouillon' CHECK (statut IN ('brouillon', 'publie')),
    published_at TEXT,
    created_at   TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at   TEXT,
    deleted_at   TEXT
);
CREATE INDEX idx_annonces_statut  ON annonces(statut, deleted_at);
CREATE INDEX idx_annonces_auteur  ON annonces(auteur_id);

-- ------------------------------------------------------------
-- Salles
-- ------------------------------------------------------------
CREATE TABLE salles (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    nom        TEXT    NOT NULL,
    batiment   TEXT    NOT NULL,
    capacite   INTEGER NOT NULL CHECK (capacite > 0),
    statut     TEXT    NOT NULL DEFAULT 'disponible'
               CHECK (statut IN ('disponible', 'indisponible', 'maintenance')),
    created_at TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT,
    deleted_at TEXT
);
CREATE INDEX idx_salles_batiment ON salles(batiment);

-- ------------------------------------------------------------
-- Événements et inscriptions
-- ------------------------------------------------------------
CREATE TABLE evenements (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    titre       TEXT    NOT NULL,
    description TEXT,
    date_debut  TEXT    NOT NULL,
    date_fin    TEXT    NOT NULL,
    lieu        TEXT    NOT NULL,
    capacite    INTEGER NOT NULL CHECK (capacite > 0),
    statut      TEXT    NOT NULL DEFAULT 'brouillon'
                CHECK (statut IN ('brouillon', 'publie', 'annule', 'termine')),
    createur_id INTEGER NOT NULL REFERENCES users(id),
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT,
    deleted_at  TEXT,
    CHECK (date_fin >= date_debut)
);
CREATE INDEX idx_evenements_date   ON evenements(date_debut);
CREATE INDEX idx_evenements_statut ON evenements(statut, deleted_at);

CREATE TABLE inscriptions (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    evenement_id INTEGER NOT NULL REFERENCES evenements(id) ON DELETE CASCADE,
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_at   TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE (evenement_id, user_id)
);
CREATE INDEX idx_inscriptions_user ON inscriptions(user_id);

-- ------------------------------------------------------------
-- Emplois du temps (cours)
-- ------------------------------------------------------------
CREATE TABLE cours (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    intitule    TEXT    NOT NULL,
    date        TEXT    NOT NULL,   -- 'YYYY-MM-DD'
    heure_debut TEXT    NOT NULL,   -- 'HH:MM'
    heure_fin   TEXT    NOT NULL,   -- 'HH:MM'
    salle_id    INTEGER REFERENCES salles(id),
    groupe      TEXT    NOT NULL,
    infos       TEXT,
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT,
    deleted_at  TEXT,
    CHECK (heure_fin > heure_debut)
);
CREATE INDEX idx_cours_groupe_date ON cours(groupe, date);
CREATE INDEX idx_cours_salle       ON cours(salle_id);

-- ------------------------------------------------------------
-- Signalements
-- ------------------------------------------------------------
CREATE TABLE signalements (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    titre          TEXT    NOT NULL,
    description    TEXT    NOT NULL,
    salle_id       INTEGER REFERENCES salles(id),
    localisation   TEXT,
    priorite       TEXT    NOT NULL DEFAULT 'normale'
                   CHECK (priorite IN ('basse', 'normale', 'haute', 'urgente')),
    statut         TEXT    NOT NULL DEFAULT 'nouveau'
                   CHECK (statut IN ('nouveau', 'en_cours', 'resolu', 'rejete')),
    auteur_id      INTEGER NOT NULL REFERENCES users(id),
    responsable_id INTEGER REFERENCES users(id),
    resolution     TEXT,
    created_at     TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at     TEXT,
    deleted_at     TEXT
);
CREATE INDEX idx_signalements_statut ON signalements(statut, deleted_at);
CREATE INDEX idx_signalements_auteur ON signalements(auteur_id);

-- ------------------------------------------------------------
-- Demandes administratives
-- ------------------------------------------------------------
CREATE TABLE demandes (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    type           TEXT    NOT NULL
                   CHECK (type IN ('attestation', 'certificat', 'changement_groupe', 'autre')),
    objet          TEXT    NOT NULL,
    description    TEXT    NOT NULL,
    etudiant_id    INTEGER NOT NULL REFERENCES users(id),
    responsable_id INTEGER REFERENCES users(id),
    statut         TEXT    NOT NULL DEFAULT 'en_attente'
                   CHECK (statut IN ('en_attente', 'en_cours', 'acceptee', 'refusee')),
    motif          TEXT,
    created_at     TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at     TEXT,
    deleted_at     TEXT
);
CREATE INDEX idx_demandes_statut   ON demandes(statut, deleted_at);
CREATE INDEX idx_demandes_etudiant ON demandes(etudiant_id);

-- ------------------------------------------------------------
-- Historique générique (signalements et demandes)
-- ------------------------------------------------------------
CREATE TABLE historique (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    objet_type     TEXT    NOT NULL CHECK (objet_type IN ('signalement', 'demande')),
    objet_id       INTEGER NOT NULL,
    ancien_statut  TEXT,
    nouveau_statut TEXT,
    auteur_id      INTEGER NOT NULL REFERENCES users(id),
    commentaire    TEXT,
    created_at     TEXT    NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX idx_historique_objet ON historique(objet_type, objet_id);

-- ------------------------------------------------------------
-- Notifications
-- ------------------------------------------------------------
CREATE TABLE notifications (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    message    TEXT    NOT NULL,
    lien       TEXT,
    lu         INTEGER NOT NULL DEFAULT 0 CHECK (lu IN (0, 1)),
    created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX idx_notifications_user ON notifications(user_id, lu);

-- ------------------------------------------------------------
-- Journal d'activité
-- ------------------------------------------------------------
CREATE TABLE journaux (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER REFERENCES users(id) ON DELETE SET NULL,
    action     TEXT    NOT NULL,
    objet_type TEXT,
    objet_id   INTEGER,
    details    TEXT,
    created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX idx_journaux_date ON journaux(created_at);

-- ------------------------------------------------------------
-- Paramètres généraux
-- ------------------------------------------------------------
CREATE TABLE parametres (
    cle    TEXT PRIMARY KEY,
    valeur TEXT
);
