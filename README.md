# CampusFlow

CampusFlow est une application web de gestion de vie universitaire développée avec **PHP 8** et le micro-framework **FlightPHP 3**. Elle centralise les annonces, les événements, les emplois du temps, les salles, les notifications et l’administration des comptes.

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
- Inscription avec validation obligatoire par un administrateur.
- Réinitialisation de mot de passe par lien envoyé par e-mail (simulé avec Mailpit).

### Étudiant

- Tableau de bord personnalisé.
- Consultation des annonces publiées.
- Consultation des événements, de leur détail et des participants.
- Emploi du temps de son groupe.
- Consultation des salles.
- Notifications et profil personnel.
- Demande de modification d’e-mail ou de mot de passe.

### Responsable

- Tableau de bord avec statistiques et activités récentes.
- Gestion des annonces : création, modification, suppression logique, corbeille et restauration.
- Gestion des événements.
- Gestion de l’emploi du temps lorsqu’il dispose du droit `peut_gerer_planning`.
- Gestion des salles.
- Consultation des notifications et du profil.

### Administrateur

- Tableau de bord global avec statistiques et graphiques CSS.
- Gestion des salles et bâtiments.
- Gestion des comptes :
  - validation ou refus des inscriptions ;
  - activation et désactivation ;
  - suppression logique, corbeille et restauration ;
  - consultation en lecture seule : aucun mot de passe n’est jamais affiché.
- Traitement des demandes de compte (e-mail, mot de passe, réinitialisation).
- Journal d’activité filtrable et paginé.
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
| Responsable | `responsable@campusflow.test` | Approuvé | Droit de gestion de l’emploi du temps |
| Étudiant | `etudiant1@campusflow.test` | Approuvé | Groupe `L2-G1` |
| Étudiant | `etudiant2@campusflow.test` | Approuvé | Groupe `L2-G1` |
| Compte en attente | `enattente@campusflow.test` | En attente | Ne peut pas se connecter avant validation |

Le compte `enattente@campusflow.test` permet de démontrer la validation d’inscription depuis l’espace administrateur.

---

## Parcours de démonstration conseillé

### 1. Administrateur

1. Se connecter avec `admin@campusflow.test`.
2. Consulter le tableau de bord : statistiques, graphiques, comptes et demandes en attente.
3. Ouvrir **Utilisateurs en attente** puis approuver le compte `enattente@campusflow.test`.
4. Consulter le **Journal d’activité** et tester les filtres par utilisateur, action et date.
5. Ouvrir **Paramètres** et modifier le nom de l’établissement ou la taille de pagination.
6. Vérifier qu’un compte peut être désactivé, supprimé logiquement puis restauré depuis la corbeille.

### 2. Responsable

1. Se connecter avec `responsable@campusflow.test`.
2. Créer une annonce et un événement.
3. Gérer l’emploi du temps : création, modification, suppression puis restauration d’un cours.
4. Vérifier que les actions de gestion des cours apparaissent dans le journal d’activité.

### 3. Étudiant

1. Se connecter avec `etudiant1@campusflow.test`.
2. Consulter le tableau de bord et les annonces.
3. Ouvrir l’emploi du temps du groupe `L2-G1`.
4. Consulter le détail d’un événement et la liste des participants.
5. Consulter les notifications et le profil.
6. Depuis le profil, envoyer une demande de changement d’e-mail ou de mot de passe.

### 4. Retour administrateur

1. Traiter la demande envoyée par l’étudiant depuis **Demandes de compte**.
2. Constater que l’action est enregistrée dans le journal.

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
- En-têtes de sécurité et politique de contenu (CSP) avec nonce.
- Limitation des tentatives de connexion configurable.
- Jetons de réinitialisation aléatoires, stockés hachés, expirants et à usage unique.
- Limitation des demandes de réinitialisation par adresse et par période.
- Suppression logique et corbeille pour les comptes et les cours.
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
- **PHPMailer** pour l’envoi des liens de réinitialisation
- **Mailpit** avec Docker pour simuler la réception des e-mails
- **HTML / CSS / JavaScript natifs**
- Graphiques du tableau de bord réalisés en CSS, sans bibliothèque externe (compatible CSP)
- **Composer** pour les dépendances

---