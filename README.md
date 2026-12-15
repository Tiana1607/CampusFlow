# CampusFlow

CampusFlow est une application web de gestion de vie universitaire développée avec **PHP 8** et le micro-framework **FlightPHP 3**. Elle centralise les annonces, les événements, la vente de services et de billets, les notifications et l’administration des comptes.

L’application fonctionne avec **SQLite** : aucune installation de serveur de base de données n’est nécessaire.

---

## Sommaire

- [Fonctionnalités](#fonctionnalités)
- [Prérequis](#prérequis)
- [Lancement](#lancement)
- [Mot de passe oublié et Mailpit](#mot-de-passe-oublié-et-mailpit)
- [Comptes de démonstration](#comptes-de-démonstration)
- [Parcours de démonstration conseillé](#parcours-de-démonstration-conseillé)
- [Paramètres généraux](#paramètres-généraux)
- [Structure du projet](#structure-du-projet)
- [Sécurité](#sécurité)
- [Réinitialiser les données](#réinitialiser-les-données)
- [Technologies](#technologies)

---

## Fonctionnalités

### Visiteur

- Connexion et déconnexion.
- Inscription avec confirmation de l’adresse e-mail (lien valable 24 h, à usage unique, renvoi limité).
- Le compte est activé après confirmation ; l’administrateur peut ensuite modifier son rôle.
- Réinitialisation de mot de passe par lien envoyé par e-mail (simulé avec Mailpit).

### Étudiant

- Tableau de bord personnalisé.
- Consultation des annonces publiées.
- Consultation des événements, de leur détail et des participants.
- Commande de services et de billets, puis suivi de ses commandes.
- Notifications et profil personnel.
- Changement d’e-mail confirmé par un lien envoyé à la nouvelle adresse.
- Demande de changement de mot de passe traitée par l’administration.

### Responsable

- Tableau de bord avec statistiques et activités récentes.
- Gestion des annonces : création, modification, suppression logique, corbeille et restauration.
- Gestion des événements.
- Traitement des commandes : prise en charge, paiement en espèces au guichet, finalisation ou refus.
- Consultation des notifications et du profil.

### Administrateur

- Tableau de bord global avec statistiques et graphiques CSS.
- Gestion du catalogue de services et de catégories.
- Gestion des comptes :
  - consultation des inscriptions en attente de confirmation e-mail ;
  - approbation ou refus des comptes déjà confirmés ;
  - changement de rôle après activation ;
  - activation et désactivation ;
  - suppression logique, corbeille et restauration ;
  - consultation en lecture seule : aucun mot de passe n’est jamais affiché.
- Blocage d’adresses e-mail : une adresse bloquée ne peut plus s’inscrire, confirmer son adresse, changer d’e-mail ni se connecter.
- Traitement des demandes de mot de passe et de réinitialisation.
- Journal d’activité filtrable et paginé (inscriptions, confirmations, changements d’e-mail, blocages, rôles…).
- Paramètres généraux de l’application.

---

## Prérequis

| Outil | Version minimale |
|---|---|
| PHP | 8.0 ou supérieur (testé avec PHP 8.3) |
| Composer | 2.x |
| SQLite | fourni avec PHP |
| Docker | 24+ (pour Mailpit, facultatif hors démonstration e-mail) |

Extensions PHP nécessaires :

- `pdo_sqlite`
- `sqlite3`
- `mbstring`
- `json`
- `openssl`

Vérification rapide :

```bash
php -v
php -m | grep -E "pdo_sqlite|sqlite3|mbstring|json|openssl"
composer --version
```

---

## Lancement

Avec le serveur intégré à PHP :

```bash
php -S localhost:8000 -t public
```

Ou avec le script Composer :

```bash
composer start
```

Ouvrir ensuite :

```text
http://localhost:8000
```

### Envoi des e-mails (Mailpit)

La vérification d’adresse et le changement d’e-mail envoient de vrais messages via SMTP.
En développement, utilisez **Mailpit** pour les intercepter :

```bash
docker compose up -d mailpit
```

- SMTP : `127.0.0.1:1025`
- Interface web : [http://localhost:8025](http://localhost:8025)

Si PHP tourne dans le conteneur `flight`, remplacez `MAIL_HOST` par `mailpit` dans
`app/config/config.php`. Les valeurs par défaut sont reportées dans
`app/config/config_sample.php`.

### Mise à jour d’une base existante

Pour ajouter la vérification e-mail à une base déjà initialisée :

```bash
php app/database/migrate_email_verification.php
```

Le script est idempotent et marque les comptes déjà approuvés comme vérifiés afin
d’éviter de les bloquer.

Pour rendre l’application accessible depuis une autre machine du réseau :

```bash
php -S 0.0.0.0:8000 -t public
```

---

## Mot de passe oublié et Mailpit

Le flux de réinitialisation utilise **PHPMailer** et un serveur SMTP local **Mailpit**. Aucun e-mail réel n’est envoyé.

Lancer Mailpit avec Docker :

```bash
docker compose up -d mailpit
```

- SMTP : `127.0.0.1:1025`
- Interface web : `http://localhost:8025`

La configuration se trouve dans `app/config/config.php` :

```php
'mail' => [
    'host' => '127.0.0.1',
    'port' => 1025,
    'from' => 'no-reply@campusflow.test',
    'from_name' => 'CampusFlow',
],
```

Démonstration :

1. Ouvrir `/mot-de-passe-oublie`.
2. Saisir l’adresse d’un compte approuvé, par exemple `etudiant1@campusflow.test`.
3. Ouvrir Mailpit et cliquer sur le lien reçu.
4. Choisir un nouveau mot de passe, puis se connecter.

Le lien expire au bout de **30 minutes** et ne peut être utilisé qu’une seule fois. Les jetons sont stockés hachés et les demandes sont limitées à **3 par adresse** sur une période de **15 minutes**.

---

## Comptes de démonstration

Tous les comptes utilisent le mot de passe :

```text
password123
```

| Rôle | E-mail | Statut | Particularité |
|---|---|---|---|
| Administrateur | `admin@campusflow.test` | Approuvé | Accès complet à l’administration |
| Responsable | `responsable@campusflow.test` | Approuvé | Traitement des commandes au guichet |
| Étudiant | `etudiant1@campusflow.test` | Approuvé | Groupe `L2-G1` |
| Étudiant | `etudiant2@campusflow.test` | Approuvé | Groupe `L2-G1` |
| Compte en attente | `enattente@campusflow.test` | En attente | E-mail déjà confirmé, à approuver par un administrateur |

Le compte `enattente@campusflow.test` permet de démontrer la validation manuelle d’une inscription depuis l’espace administrateur.

---

## Parcours de démonstration conseillé

### 1. Administrateur

1. Se connecter avec `admin@campusflow.test`.
2. Consulter le tableau de bord : statistiques, graphiques, comptes et demandes en attente.
3. Ouvrir **Inscriptions en attente** puis approuver le compte `enattente@campusflow.test`.
4. Consulter le **Journal d’activité** et tester les filtres par utilisateur, action et date.
5. Ouvrir **Paramètres** et modifier le nom de l’établissement ou la taille de pagination.
6. Vérifier qu’un compte peut être désactivé, supprimé logiquement puis restauré depuis la corbeille.
7. Depuis **E-mails bloqués**, bloquer puis débloquer une adresse et vérifier la trace dans le journal.

### 2. Responsable

1. Se connecter avec `responsable@campusflow.test`.
2. Créer une annonce et un événement.
3. Ouvrir **Commandes**, confirmer le paiement en espèces au guichet puis prendre en charge la commande.
4. Vérifier que les actions sur les commandes apparaissent dans le journal d’activité.

### 3. Étudiant

1. Se connecter avec `etudiant1@campusflow.test`.
2. Consulter le tableau de bord et les annonces.
3. Depuis le **Catalogue**, commander un service et un billet d’événement, puis suivre la commande.
4. Consulter le détail d’un événement et la liste des participants.
5. Consulter les notifications et le profil.
6. Depuis le profil, envoyer un lien de confirmation vers une nouvelle adresse e-mail puis ouvrir le lien reçu dans Mailpit.
7. Depuis le profil, envoyer une demande de changement de mot de passe.

### 4. Retour administrateur

1. Traiter la demande de mot de passe envoyée par l’étudiant depuis **Demandes de compte**.
2. Constater que les confirmations d’e-mail, changements d’adresse et actions d’administration sont enregistrés dans le journal.

---

## Paramètres généraux

Les paramètres sont modifiables depuis `/parametres` avec un compte administrateur.

| Paramètre | Valeur par défaut | Effet |
|---|---|---|
| `nom_etablissement` | `CampusFlow University` | Affiché dans le pied de page |
| `taille_page` | `10` | Nombre d’entrées par page dans le journal (5 à 50) |
| `tentatives_max` | `5` | Nombre de tentatives de connexion avant blocage (3 à 20) |
| `duree_blocage_min` | `10` | Durée du blocage en minutes (1 à 120) |

---

## Structure du projet

```text
CampusFlow/
├── app/
│   ├── config/           Configuration, routes, bootstrap et services
│   ├── controllers/      Contrôleurs des modules
│   ├── database/         Schéma SQL, données de test et script d’initialisation
│   ├── middlewares/      En-têtes de sécurité
│   ├── models/           Accès aux données (DAO)
│   ├── utils/            Session, helpers et utilitaires
│   └── views/            Vues PHP et layouts
├── public/
│   ├── assets/           CSS, images et ressources statiques
│   ├── js/               Scripts front-end
│   └── index.php         Point d’entrée de l’application
├── composer.json
├── composer.lock
└── README.md
```

Fichiers générés localement et non versionnés :

- `app/config/config.php`
- `app/database/database.sqlite`
- `app/cache/`
- `app/log/`
- `vendor/`

---

## Sécurité

- Mots de passe hachés avec `password_hash()` et vérifiés avec `password_verify()`.
- Requêtes SQL préparées avec PDO.
- Protection CSRF sur tous les formulaires sensibles.
- Validation côté serveur des données envoyées.
- Sessions régénérées après connexion.
- Jetons de vérification e-mail à usage unique, stockés hachés (SHA-256), expirant après 24 h.
- Renvoi d’e-mail limité (1 toutes les 30 secondes, 5 par heure) avec compte à rebours sur la page de renvoi et réponses neutres anti-énumération.
- En-têtes de sécurité et politique de contenu (CSP) avec nonce.
- Limitation des tentatives de connexion configurable.
- Jetons de réinitialisation aléatoires, stockés hachés, expirants et à usage unique.
- Limitation des demandes de réinitialisation par adresse et par période.
- Suppression logique et corbeille pour les comptes, produits et commandes.
- Blocage d’adresses e-mail avec désactivation du compte associé.
- L’administrateur ne voit jamais les mots de passe : il valide ou refuse uniquement les demandes.

---

## Réinitialiser les données

Pour créer la base de démonstration si elle n’existe pas encore :

```bash
php app/database/init.php
```

Si une base existe déjà, ce script s’arrête sans la modifier. Pour lui appliquer les migrations incrémentales sans supprimer ses données :

```bash
php app/database/migrate.php
```

La migration du catalogue, des commandes et des billets est enregistrée dans `schema_migrations` et ne s'applique qu'une fois. Elle conserve les tables et inscriptions existantes.

Les modules « emploi du temps » et « salles » ont été retirés du schéma et de l'interface. Une base existante est nettoyée par une migration dédiée, idempotente :

```bash
php app/database/migrate_remove_emploi_du_temps.php
```

Elle supprime les tables `cours` et `salles`, la colonne `users.peut_gerer_planning`, la colonne `signalements.salle_id` et les traces du journal liées aux cours.

Pour supprimer explicitement la base locale et recréer toutes les données de démonstration, il faut passer l'option destructive :

```bash
php app/database/init.php --reset
```

Cette dernière commande efface `app/database/database.sqlite` ainsi que ses fichiers SQLite `-wal` et `-shm`, puis recrée le schéma, les comptes et les données de démonstration. Ne l'utilisez pas pour mettre à jour une base contenant des données à conserver.

---

## Technologies

- **PHP 8**
- **FlightPHP 3**
- **SQLite**
- **PHPMailer** avec **Mailpit** en développement (réinitialisation et confirmation d’e-mail)
- **HTML / CSS / JavaScript natifs**
- Graphiques du tableau de bord réalisés en CSS, sans bibliothèque externe (compatible CSP)
- **Composer** pour les dépendances

---