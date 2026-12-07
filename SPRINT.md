# CampusFlow — Plan de sprint et répartition du travail

> **Document de pilotage du binôme**
> Version 1.0 — 7 décembre 2026
> Sources : `Contexte.txt`, `Cahier_des_charges_application.pdf`, `Besoins_fondamentaux_application.pdf`

---

## 0. Comment utiliser ce document

`SPRINT.md` est la **source de vérité** du découpage. Il sert à :

- savoir **qui fait quoi**, sans attendre l'autre ;
- connaître les **fichiers interdits** à modifier pour éviter les conflits Git ;
- vérifier qu'une tâche est vraiment terminée (critères d'acceptation) ;
- préparer la démonstration finale et les livrables du cahier des charges.

Règles d'usage :

1. Chaque tâche `A*` ou `B*` devient une **issue GitHub** avec le template fourni en annexe.
2. On coche les cases au fur et à mesure.
3. On ne change pas le périmètre d'une tâche sans accord des deux membres.
4. Une tâche n'est **pas terminée** parce que « ça marche chez moi » : elle doit respecter la Definition of Done (§ 10.1).
5. Les contrats partagés (§ 4) sont **figés à la fin du Sprint 0**. Toute modification passe par une PR relue par l'autre.

### Hypothèses de travail

- Binôme de 2 développeurs, travail à temps partiel sur environ **4 à 5 semaines**.
- Stack imposée : **PHP 8.2+, FlightPHP 3, SQLite**.
- Application **server-rendered** (vues PHP), avec amélioration progressive en JavaScript vanilla. Pas de framework front, pas de build obligatoire.
- Interface en **français**, code et base en **anglais** (noms de tables, classes, méthodes).
- Les estimations sont indicatives et seront rééquilibrées à chaque revue de sprint.

---

## 1. Objectif du projet et périmètre

CampusFlow est une application web de gestion de la vie universitaire pour trois publics :

- **Étudiant** : consulter les annonces, événements, salles et emploi du temps ; s'inscrire aux événements ; déclarer des problèmes ; faire des demandes administratives ; suivre ses dossiers ; recevoir des notifications ; gérer son profil.
- **Responsable** : publier et gérer les annonces ; créer et gérer les événements et leurs inscriptions ; gérer les salles et les emplois du temps ; traiter les signalements et les demandes administratives ; consulter les historiques.
- **Administrateur** : gérer les comptes, les rôles et les permissions ; superviser l'ensemble ; consulter les statistiques et le journal d'activité ; gérer les paramètres.

### 1.1. Dans le périmètre

- Authentification complète, autorisation par rôle et propriété des données.
- Annonces, événements + inscriptions, salles, emplois du temps.
- Signalements avec priorités, statuts, commentaires et historique.
- Demandes administratives avec affectation, décision, motif et historique.
- Notifications in-app.
- Trois tableaux de bord avec indicateurs et graphiques calculés sur la base réelle.
- Listes avec recherche, filtres, tri et pagination côté serveur.
- Formulaires validés côté serveur, suppression logique, corbeille et restauration.
- Profil, mot de passe, préférences.
- Journal d'audit et paramètres généraux.
- Jeu de données de démonstration, README, maquettes, note de recherche.

### 1.2. Hors périmètre

Conformément au contexte : notes et résultats, examens, paiements, inscriptions pédagogiques complètes, dossiers scolaires, répartition automatique des cours, enseignement à distance, messagerie instantanée, application mobile native, comptabilité, RH et salaires. L'emploi du temps est un simple module de consultation et de gestion de créneaux : **pas de résolution automatique des conflits**.

### 1.3. Niveaux de réalisation

| Niveau | Contenu | Priorité |
|---|---|---|
| **Niveau 1 — socle** | Inscription, connexion, rôles, navigation, gestion des utilisateurs, listes/détails/formulaires/suppression de base | Indispensable |
| **Niveau 2 — complet** | Annonces, événements, salles, emplois du temps, signalements, demandes, recherche/filtres/tri/pagination, tableaux de bord, profil | Cœur du projet |
| **Niveau 3 — avancé** | Mot de passe oublié par e-mail, vérification d'e-mail, corbeille/restauration, journal d'audit, permissions fines, export CSV, pièces jointes, liste d'attente | Bonus / si le temps |

> **Règle de coupe** : si la deadline est courte, on sacrifie d'abord les bonus du niveau 3, jamais la sécurité, l'autorisation, la validation ou la démonstration des 10 besoins.

---

## 2. Correspondance entre le cahier des charges générique et CampusFlow

Le cahier des charges parle de « clients, produits/services, commandes » et laisse le binôme choisir un contexte concret. CampusFlow est ce contexte. La correspondance à assumer devant l'enseignant est la suivante :

| Cahier des charges générique | CampusFlow | Tables / modules |
|---|---|---|
| Visiteur | Visiteur non connecté | Pages publiques, auth |
| Utilisateur | Étudiant | `users`, `student_profiles` |
| Gestionnaire | Responsable | `users.role = manager` |
| Administrateur | Administrateur | `users.role = admin` |
| Client | Étudiant / compte étudiant | `users`, `student_profiles` |
| Catégorie | Catégorie d'annonce, type de demande, catégorie de signalement | `categories` |
| Produit / service | Salle, annonce, événement (ressources gérées) | `rooms`, `announcements`, `events` |
| Commande | Demande administrative | `requests` |
| Ligne de commande | Donnée liée : inscription, commentaire, historique | `event_registrations`, `report_comments`, `request_history` |

**Point à expliciter dans le README** : CampusFlow n'est pas un site marchand ; les notions de « client / produit / commande » sont adaptées au métier universitaire, comme le permet le sujet. Les écrans de liste, détail, formulaire, suppression et tableau de bord sont démontrés sur les entités CampusFlow.

---

## 3. Architecture cible et conventions

### 3.1. Vue d'ensemble

```mermaid
flowchart LR
    B[Navigateur] --> P[public/index.php]
    P --> BOOT[app/config/bootstrap.php]
    BOOT --> R[routeur FlightPHP]
    R --> MW[Middlewares<br/>Auth, Guest, Permission, CSRF, Headers]
    MW --> C[Contrôleurs]
    C --> S[Services<br/>Auth, Notification, Audit, Stats]
    S --> REP[Repositories / PDO]
    REP --> DB[(SQLite)]
    C --> V[Vues PHP + layout]
    V --> B
```

### 3.2. Arborescence cible

```text
CampusFlow/
├── app/
│   ├── config/
│   │   ├── bootstrap.php
│   │   ├── config.php              # local, ignoré par Git
│   │   ├── config_sample.php
│   │   ├── routes.php              # charge uniquement routes/*.php
│   │   ├── routes/
│   │   │   ├── public.php          # B
│   │   │   ├── auth.php            # A
│   │   │   ├── account.php         # A
│   │   │   ├── announcements.php   # B
│   │   │   ├── events.php          # B
│   │   │   ├── rooms.php           # B
│   │   │   ├── schedules.php       # B
│   │   │   ├── reports.php         # A
│   │   │   ├── requests.php        # A
│   │   │   ├── notifications.php   # A
│   │   │   ├── dashboard.php       # B
│   │   │   ├── admin-users.php     # A (utilisateurs)
│   │   │   ├── admin-audit.php     # A (journal)
│   │   │   ├── admin-settings.php  # B (paramètres)
│   │   │   ├── admin-categories.php # B (catégories)
│   │   │   └── errors.php          # B (404)
│   │   ├── permissions.php         # A, matrice des permissions
│   │   └── services.php
│   ├── controllers/
│   │   ├── AuthController.php          # A
│   │   ├── ProfileController.php       # A
│   │   ├── NotificationController.php  # A
│   │   ├── ReportController.php        # A
│   │   ├── RequestController.php       # A
│   │   ├── HomeController.php          # B
│   │   ├── AnnouncementController.php  # B
│   │   ├── EventController.php         # B
│   │   ├── RoomController.php          # B
│   │   ├── ScheduleController.php      # B
│   │   ├── DashboardController.php     # B
│   │   └── Admin/
│   │       ├── UserController.php      # A
│   │       ├── AuditController.php     # A
│   │       ├── SettingController.php   # B
│   │       └── CategoryController.php  # B
│   ├── models/                        # entités simples si utiles
│   ├── repositories/
│   │   ├── UserRepository.php          # A
│   │   ├── ReportRepository.php        # A
│   │   ├── RequestRepository.php       # A
│   │   ├── NotificationRepository.php  # A
│   │   ├── AuditRepository.php         # A
│   │   ├── AnnouncementRepository.php  # B
│   │   ├── EventRepository.php         # B
│   │   ├── RoomRepository.php          # B
│   │   ├── ScheduleRepository.php      # B
│   │   └── StatsRepository.php         # B
│   ├── services/
│   │   ├── AuthService.php             # A
│   │   ├── NotificationService.php     # A
│   │   ├── AuditService.php            # A
│   │   ├── MailService.php             # A
│   │   └── StatsService.php            # B
│   ├── middlewares/
│   │   ├── SecurityHeadersMiddleware.php
│   │   ├── AuthMiddleware.php          # A
│   │   ├── GuestMiddleware.php         # A
│   │   ├── PermissionMiddleware.php    # A
│   │   └── CsrfMiddleware.php          # A
│   ├── utils/
│   │   ├── View.php                    # A (render_page)
│   │   ├── Flash.php                   # A
│   │   ├── Validator.php               # A
│   │   ├── Paginator.php               # A
│   │   ├── Csrf.php                    # A
│   │   └── Str.php                     # A
│   └── views/
│       ├── layouts/app.php             # B
│       ├── partials/                   # B (header, sidebar, footer, flash, pagination, empty)
│       ├── auth/                       # A
│       ├── account/                    # A
│       ├── reports/                    # A
│       ├── requests/                   # A
│       ├── notifications/              # A
│       ├── admin/users/                # A
│       ├── admin/audit/                # A
│       ├── home/                       # B
│       ├── announcements/              # B
│       ├── events/                     # B
│       ├── rooms/                      # B
│       ├── schedules/                  # B
│       ├── dashboard/                  # B
│       ├── admin/settings/             # B
│       └── errors/                     # B
├── database/
│   ├── schema.sql                      # A
│   ├── reset.php                       # A
│   ├── seed.php                        # A
│   ├── seed/
│   │   ├── 01_users.sql                # A
│   │   ├── 02_content.sql              # B
│   │   ├── 03_support.sql              # A
│   │   └── 04_notifications_audit.sql  # A
│   └── campusflow.sqlite               # ignoré par Git
├── public/
│   ├── index.php
│   └── assets/
│       ├── css/
│       │   ├── base.css                # B
│       │   ├── components.css          # B
│       │   ├── layout.css              # B
│       │   ├── content.css             # B (annonces, événements, salles, planning)
│       │   ├── auth.css                # A
│       │   ├── support.css             # A (signalements, demandes, notifications)
│       │   └── admin.css               # A
│       ├── js/
│       │   ├── app.js                  # B
│       │   ├── forms.js                # A
│       │   └── charts.js               # B
│       └── vendor/chart.umd.min.js     # B, copie locale
├── docs/
│   ├── contrat.md                      # A+B, figé fin Sprint 0
│   ├── modele-donnees.md               # A
│   ├── permissions.md                  # A
│   ├── routes.md                       # B
│   ├── ui-kit.md                       # B
│   ├── note-de-recherche.md            # A+B
│   ├── maquettes/                      # B
│   ├── captures/                       # B
│   └── demo.md                         # A+B
├── tests/                              # A (harnais) + chacun ses tests
├── SPRINT.md
└── README.md                           # A technique + B captures/UX
```

### 3.3. Conventions

- **PHP** : `declare(strict_types=1);`, PSR-12, namespaces `app\controllers`, `app\repositories`, etc.
- **Base** : tables au pluriel, colonnes en `snake_case`, clés étrangères `<table_singulier>_id`.
- **Dates** : stockées en UTC au format ISO 8601 (`YYYY-MM-DD HH:MM:SS`), affichées en `Indian/Antananarivo` (`d/m/Y H:i`). SQLite : `PRAGMA foreign_keys = ON;`, `journal_mode = WAL`, `busy_timeout = 5000`.
- **URL** : en français, sans accents (`/annonces`, `/evenements`, `/signalements`, `/demandes`, `/emploi-du-temps`, `/gestion/...`, `/admin/...`).
- **Réponses** : `POST` toujours suivi d'une redirection (PRG) pour éviter le double envoi.
- **Sécurité** : échappement systématique via `e()`, requêtes préparées, CSRF sur tous les `POST`, contrôle d'accès serveur.
- **Front** : aucun CDN externe (CSP), CSS et JS locaux. Les scripts inline sont interdits ; utiliser des fichiers JS et des attributs `data-*`.
- **Erreurs** : Tracy en développement, pages 403/404/500 génériques en production, aucun détail technique affiché à l'utilisateur.

### 3.4. Routes principales

| Méthode | URL | Accès | Contrôleur |
|---|---|---|---|
| GET | `/` | Visiteur+ | `HomeController@index` |
| GET | `/annonces` | Visiteur+ | `AnnouncementController@index` |
| GET | `/annonces/{id}` | Visiteur+ | `AnnouncementController@show` |
| GET | `/evenements` | Visiteur+ | `EventController@index` |
| GET | `/evenements/{id}` | Visiteur+ | `EventController@show` |
| GET | `/salles` | Visiteur+ | `RoomController@index` |
| GET | `/salles/{id}` | Visiteur+ | `RoomController@show` |
| GET/POST | `/connexion` | Visiteur | `AuthController@login` |
| GET/POST | `/inscription` | Visiteur | `AuthController@register` |
| POST | `/deconnexion` | Connecté | `AuthController@logout` |
| GET/POST | `/mot-de-passe-oublie` | Visiteur | `AuthController@forgotPassword` |
| GET/POST | `/reinitialiser/{token}` | Visiteur | `AuthController@resetPassword` |
| GET | `/verifier-email/{token}` | Visiteur | `AuthController@verifyEmail` |
| GET | `/tableau-de-bord` | Connecté | `DashboardController@index` |
| GET/POST | `/profil` | Connecté | `ProfileController@edit` |
| POST | `/profil/mot-de-passe` | Connecté | `ProfileController@password` |
| GET/POST | `/parametres` | Connecté | `ProfileController@preferences` |
| GET | `/notifications` | Connecté | `NotificationController@index` |
| POST | `/notifications/{id}/lire` | Connecté | `NotificationController@read` |
| POST | `/notifications/tout-lire` | Connecté | `NotificationController@readAll` |
| GET | `/emploi-du-temps` | Étudiant | `ScheduleController@mySchedule` |
| GET | `/signalements` | Étudiant | `ReportController@index` |
| GET/POST | `/signalements/nouveau` | Étudiant | `ReportController@create/store` |
| GET | `/signalements/{id}` | Auteur ou responsable | `ReportController@show` |
| POST | `/signalements/{id}/annuler` | Auteur | `ReportController@cancel` |
| POST | `/signalements/{id}/commentaires` | Auteur, responsable | `ReportController@comment` |
| GET | `/demandes` | Étudiant | `RequestController@index` |
| GET/POST | `/demandes/nouvelle` | Étudiant | `RequestController@create/store` |
| GET | `/demandes/{id}` | Étudiant auteur ou responsable | `RequestController@show` |
| POST | `/demandes/{id}/annuler` | Étudiant auteur | `RequestController@cancel` |
| POST | `/evenements/{id}/inscription` | Connecté | `EventController@register` |
| POST | `/evenements/{id}/desinscription` | Connecté | `EventController@unregister` |
| GET | `/gestion/annonces` | Responsable+ | `AnnouncementController@manage` |
| GET/POST | `/gestion/annonces/nouvelle` | Responsable+ | `AnnouncementController@create/store` |
| GET/POST | `/gestion/annonces/{id}/modifier` | Responsable+ | `AnnouncementController@edit/update` |
| POST | `/gestion/annonces/{id}/publier` | Responsable+ | `AnnouncementController@publish` |
| POST | `/gestion/annonces/{id}/supprimer` | Responsable+ | `AnnouncementController@delete` |
| GET | `/gestion/annonces/corbeille` | Responsable+ | `AnnouncementController@trash` |
| POST | `/gestion/annonces/{id}/restaurer` | Responsable+ | `AnnouncementController@restore` |
| GET | `/gestion/evenements` | Responsable+ | `EventController@manage` |
| GET/POST | `/gestion/evenements/nouveau` | Responsable+ | `EventController@create/store` |
| GET/POST | `/gestion/evenements/{id}/modifier` | Responsable+ | `EventController@edit/update` |
| GET | `/gestion/evenements/{id}/participants` | Responsable+ | `EventController@participants` |
| GET | `/gestion/salles` | Responsable+ | `RoomController@manage` |
| GET/POST | `/gestion/salles/nouvelle` | Responsable+ | `RoomController@create/store` |
| GET/POST | `/gestion/salles/{id}/modifier` | Responsable+ | `RoomController@edit/update` |
| GET | `/gestion/emplois-du-temps` | Responsable+ | `ScheduleController@manage` |
| GET/POST | `/gestion/emplois-du-temps/nouveau` | Responsable+ | `ScheduleController@create/store` |
| GET/POST | `/gestion/emplois-du-temps/{id}/modifier` | Responsable+ | `ScheduleController@edit/update` |
| GET | `/gestion/signalements` | Responsable+ | `ReportController@manage` |
| GET | `/gestion/signalements/{id}` | Responsable+ | `ReportController@manageShow` |
| POST | `/gestion/signalements/{id}/assigner` | Responsable+ | `ReportController@assign` |
| POST | `/gestion/signalements/{id}/statut` | Responsable+ | `ReportController@status` |
| POST | `/gestion/signalements/{id}/commentaires` | Responsable+ | `ReportController@comment` |
| GET | `/gestion/demandes` | Responsable+ | `RequestController@manage` |
| GET | `/gestion/demandes/{id}` | Responsable+ | `RequestController@manageShow` |
| POST | `/gestion/demandes/{id}/assigner` | Responsable+ | `RequestController@assign` |
| POST | `/gestion/demandes/{id}/statut` | Responsable+ | `RequestController@status` |
| POST | `/gestion/demandes/{id}/commentaires` | Responsable+ | `RequestController@comment` |
| GET | `/admin/utilisateurs` | Admin | `Admin\UserController@index` |
| GET/POST | `/admin/utilisateurs/nouveau` | Admin | `Admin\UserController@create/store` |
| GET/POST | `/admin/utilisateurs/{id}` | Admin | `Admin\UserController@edit/update` |
| POST | `/admin/utilisateurs/{id}/role` | Admin | `Admin\UserController@role` |
| POST | `/admin/utilisateurs/{id}/statut` | Admin | `Admin\UserController@status` |
| POST | `/admin/utilisateurs/{id}/supprimer` | Admin | `Admin\UserController@delete` |
| POST | `/admin/utilisateurs/{id}/restaurer` | Admin | `Admin\UserController@restore` |
| GET | `/admin/journal` | Admin | `Admin\AuditController@index` |
| GET | `/admin/parametres` | Admin | `Admin\SettingController@index` |
| POST | `/admin/parametres` | Admin | `Admin\SettingController@update` |
| POST | `/admin/categories` | Admin | `Admin\CategoryController@store` |
| POST | `/admin/categories/{id}` | Admin | `Admin\CategoryController@update` |
| GET | `*` inconnu | Tous | `errors/404` |

> Les routes de corbeille et de restauration suivent le même schéma que les annonces pour chaque entité supprimable : `GET /gestion/{entite}/corbeille`, `POST /gestion/{entite}/{id}/supprimer`, `POST /gestion/{entite}/{id}/restaurer`. Elles sont ajoutées dans le fichier de routes du propriétaire de l'entité.

> Les routes exactes peuvent varier légèrement, mais **toute route doit être listée dans `docs/routes.md` avec ses droits** avant d'être codée.

---

## 4. Contrats partagés à figer à la fin du Sprint 0

Ces contrats permettent aux deux personnes de travailler **sans se bloquer**. Ils sont documentés dans `docs/contrat.md` et ne changent plus sans PR commune.

### 4.1. Base de données

- `database/schema.sql` est **la référence unique**. A le maintient.
- Toute évolution passe par un fichier `database/migrations/YYYYMMDD_description.sql` + mise à jour de `schema.sql` + message dans le canal de l'équipe.
- B ne modifie jamais `schema.sql` ; il signale un besoin à A.
- Les données de démo sont séparées par domaine : `01_users.sql` (A), `02_content.sql` (B), `03_support.sql` (A), `04_notifications_audit.sql` (A). `database/seed.php` les exécute dans l'ordre.

### 4.2. Services et helpers

Signatures indicatives à implémenter dans le Sprint 0 :

```php
// Auth / autorisation
AuthService::user(): ?array
AuthService::id(): ?int
AuthService::check(): bool
AuthService::login(string $email, string $password, bool $remember = false): bool
AuthService::logout(): void
Gate::allows(string $permission, ?array $resource = null): bool
Gate::authorize(string $permission, ?array $resource = null): void // 403 si refusé

// Notifications / audit
NotificationService::notify(int $userId, string $type, string $title, string $message, ?string $link = null): void
NotificationService::notifyRole(string $role, string $type, string $title, string $message, ?string $link = null): int
AuditService::log(?int $actorId, string $action, string $entityType, ?int $entityId, array $metadata = []): void

// Vues / formulaires
e(mixed $value): string
old(string $key, mixed $default = ''): mixed
csrf_field(): string
flash(string $type, string $message): void
redirect(string $path): never
render_page(string $view, array $data = [], string $title = ''): void
Paginator::paginate(string $countSql, string $dataSql, array $params, int $page, int $perPage): array
```

Règles :

- A implémente ces helpers/services et les teste.
- B les consomme sans les modifier.
- Si B a besoin d'une variante, il ouvre une issue `contrat` et A l'ajoute.
- `NotificationService` et `AuditService` sont les **seuls** points d'écriture pour notifications et audit. B les appelle depuis ses contrôleurs.

### 4.3. Rendu des pages

- `app/views/layouts/app.php` est le layout unique, possédé par B.
- Chaque page est rendue via `render_page('dossier/vue', $data, 'Titre')`.
- Variables disponibles dans le layout : `$title`, `$content`, `$authUser`, `$unreadCount`, `$currentPath`, `$flashMessages`, `$csrfToken`.
- Les vues métier ne contiennent **pas** de `require` de header/footer : elles sont injectées dans `$content`.
- Les partials communs : `partials/flash.php`, `partials/pagination.php`, `partials/empty.php`, `partials/confirm-modal.php`.
- A utilise les classes CSS de B ; B fournit `docs/ui-kit.md` avec les classes et exemples.

### 4.4. CSS et JS

Pour éviter les conflits, chaque personne possède ses fichiers :

| Fichier | Propriétaire | Contenu |
|---|---|---|
| `base.css`, `components.css`, `layout.css` | B | Tokens, composants, layout, responsive |
| `content.css` | B | Annonces, événements, salles, planning |
| `auth.css`, `support.css`, `admin.css` | A | Auth, profil, signalements, demandes, notifications, admin |
| `app.js` | B | Menu mobile, alertes, modales, confirmations, tables |
| `forms.js` | A | Validation UX, double envoi, affichage mot de passe |
| `charts.js` | B | Graphiques Chart.js |

`layouts/app.php` inclut **tous** les fichiers dans un ordre fixe, même s'ils sont vides au début. Personne ne modifie le fichier de l'autre.

### 4.5. Conventions de nommage et Git

- Branches : `main` (stable), `feat/A-...`, `feat/B-...`, `fix/A-...`, `docs/...`.
- Commits : `feat(auth): inscription et validation`, `fix(reports): controle de propriete`, `docs(sprint): mise a jour`.
- PR obligatoire, relue par l'autre, même pour une petite tâche. Pas de push direct sur `main` après le Sprint 0.
- Avant chaque PR : `git pull --rebase origin main`, lancer l'application, lancer les tests.
- Une PR = une tâche = un domaine. Éviter les PR de plus de 400 lignes.
- Fichiers **partagés interdits** sans PR commune : `app/config/bootstrap.php`, `routes.php`, `services.php`, `composer.json`, `database/schema.sql`, `app/views/layouts/**`, `partials/**`, `README.md`, `SPRINT.md`.

### 4.6. Protocole de communication

- Point quotidien de 15 minutes : ce qui est fait, ce qui bloque, ce qui change dans les contrats.
- Blocage > 30 minutes : demander à l'autre, ne pas rester seul.
- Fin de journée : pousser sa branche, même incomplète.
- Toute décision qui touche l'autre est écrite dans `docs/contrat.md` ou dans l'issue concernée.
- Revue croisée obligatoire : A relit B, B relit A.

---

## 5. Répartition des responsabilités

### 5.1. Vue d'ensemble

| Domaine | Propriétaire | Relecteur | Fichiers principaux |
|---|---|---|---|
| Socle technique, base, sécurité, helpers | **A** | B | `app/config/*`, `database/*`, `app/utils/*`, `app/middlewares/*` |
| UI/UX, design system, layout, navigation | **B** | A | `app/views/layouts/*`, `partials/*`, `public/assets/css/*`, `public/assets/js/app.js` |
| Auth, comptes, profil, préférences | **A** | B | `AuthController`, `ProfileController`, `UserRepository`, vues `auth/`, `account/` |
| Autorisation, rôles, permissions | **A** | B | `permissions.php`, `AuthService`, `Gate`, `PermissionMiddleware` |
| Annonces | **B** | A | `AnnouncementController`, `AnnouncementRepository`, vues `announcements/` |
| Événements + inscriptions | **B** | A | `EventController`, `EventRepository`, vues `events/` |
| Salles | **B** | A | `RoomController`, `RoomRepository`, vues `rooms/` |
| Emplois du temps | **B** | A | `ScheduleController`, `ScheduleRepository`, vues `schedules/` |
| Signalements | **A** | B | `ReportController`, `ReportRepository`, vues `reports/` |
| Demandes administratives | **A** | B | `RequestController`, `RequestRepository`, vues `requests/` |
| Notifications | **A** | B | `NotificationController`, `NotificationService`, `NotificationRepository`, vues `notifications/` |
| Tableaux de bord et statistiques | **B** | A | `DashboardController`, `StatsService`, `StatsRepository`, vues `dashboard/` |
| Admin utilisateurs | **A** | B | `Admin/UserController`, vues `admin/users/` |
| Admin journal d'audit | **A** | B | `Admin/AuditController`, `AuditService`, vues `admin/audit/` |
| Admin paramètres et catégories | **B** | A | `Admin/SettingController`, `Admin/CategoryController`, vues `admin/settings/` |
| Maquettes, captures, note de recherche design | **B** | A | `docs/maquettes/`, `docs/captures/`, `docs/note-de-recherche.md` |
| Note de recherche technique, README technique | **A** | B | `docs/note-de-recherche.md`, `README.md` |
| Tests, sécurité, livrables | **A + B** | — | chacun ses tests + revue croisée |

### 5.2. Ce que chaque personne peut faire sans attendre l'autre

**A peut avancer seul sur** : schéma SQL, helpers, auth, autorisation, utilisateurs, profil, notifications, signalements, demandes, audit.

**B peut avancer seul sur** : design system, layout, navigation, pages publiques, annonces, événements, salles, emplois du temps, tableaux de bord, paramètres, maquettes.

**Points de jonction** (contrats explicites) :

1. B utilise `AuthService`, `Gate`, `render_page`, `Flash`, `Validator`, `Paginator`, `Csrf` fournis par A au Sprint 0.
2. A utilise le layout, les partials et les classes CSS fournis par B au Sprint 0.
3. B appelle `NotificationService::notify()` et `AuditService::log()` pour ses actions (publication d'annonce, inscription, événement, etc.).
4. A crée les notifications destinées aux responsables via `NotificationService::notifyRole('manager', ...)`.
5. B calcule les statistiques en lecture seule sur les tables figées ; il ne modifie pas les données de A.
6. Les seeds sont séparés par domaine ; `seed.php` charge tout dans l'ordre.

### 5.3. Règle d'or anti-conflit

> **On ne modifie jamais un fichier possédé par l'autre sans passer par une PR et un accord écrit.**

Si un besoin manque : ouvrir une issue `contrat` avec le titre, la signature souhaitée et l'impact. A ou B l'ajoute dans son propre fichier. C'est ce qui garantit deux flux de travail indépendants.

---

## 6. Modèle de données

### 6.1. Diagramme entité-relation

```mermaid
erDiagram
    USERS ||--o| STUDENT_PROFILES : possede
    USERS ||--o| USER_PREFERENCES : possede
    USERS ||--o{ ANNOUNCEMENTS : redige
    USERS ||--o{ EVENTS : cree
    USERS ||--o{ EVENT_REGISTRATIONS : sinscrit
    EVENTS ||--o{ EVENT_REGISTRATIONS : accueille
    ROOMS ||--o{ EVENTS : heberge
    ROOMS ||--o{ SCHEDULE_ENTRIES : heberge
    USERS ||--o{ SCHEDULE_ENTRIES : cree
    USERS ||--o{ REPORTS : signale
    USERS ||--o{ REPORTS : traite
    ROOMS ||--o{ REPORTS : concerne
    REPORTS ||--o{ REPORT_COMMENTS : contient
    REPORTS ||--o{ REPORT_HISTORY : historise
    USERS ||--o{ REQUESTS : demande
    USERS ||--o{ REQUESTS : traite
    REQUESTS ||--o{ REQUEST_HISTORY : historise
    CATEGORIES ||--o{ ANNOUNCEMENTS : classe
    CATEGORIES ||--o{ REQUESTS : type
    CATEGORIES ||--o{ REPORTS : classe
    USERS ||--o{ NOTIFICATIONS : recoit
    USERS ||--o{ AUDIT_LOGS : agit
```

### 6.2. Tables

Toutes les tables ont `id INTEGER PRIMARY KEY AUTOINCREMENT`, sauf indication contraire. Les horodatages sont en UTC, format `YYYY-MM-DD HH:MM:SS`. Les suppressions sont logiques via `deleted_at TEXT NULL` pour les entités concernées.

**Ordre de création dans `schema.sql`** (important pour les clés étrangères) : `users`, `student_profiles`, `user_preferences`, `password_reset_tokens`, `email_verification_tokens`, `login_attempts`, `categories`, `rooms`, `announcements`, `events`, `event_registrations`, `schedule_entries`, `reports`, `report_comments`, `report_history`, `requests`, `request_history`, `notifications`, `audit_logs`, `settings`.

#### `users`

| Colonne | Type | Contraintes |
|---|---|---|
| `email` | TEXT | NOT NULL, UNIQUE, COLLATE NOCASE |
| `password_hash` | TEXT | NOT NULL |
| `first_name`, `last_name` | TEXT | NOT NULL |
| `role` | TEXT | NOT NULL, CHECK `student`, `manager`, `admin`, défaut `student` |
| `status` | TEXT | NOT NULL, CHECK `active`, `inactive`, défaut `active` |
| `phone` | TEXT | NULL |
| `email_verified_at` | TEXT | NULL |
| `last_login_at` | TEXT | NULL |
| `created_at`, `updated_at` | TEXT | NOT NULL |
| `deleted_at` | TEXT | NULL |

Index : `email`, `role`, `status`, `deleted_at`.

#### `student_profiles`

| Colonne | Type | Contraintes |
|---|---|---|
| `user_id` | INTEGER | PK, FK `users(id)` ON DELETE CASCADE |
| `student_number` | TEXT | UNIQUE, NULL |
| `program` | TEXT | NULL (filière) |
| `level` | TEXT | NULL (niveau) |
| `created_at`, `updated_at` | TEXT | NOT NULL |

#### `user_preferences`

| Colonne | Type | Contraintes |
|---|---|---|
| `user_id` | INTEGER | PK, FK `users(id)` ON DELETE CASCADE |
| `language` | TEXT | défaut `fr` |
| `theme` | TEXT | CHECK `light`, `dark`, `system`, défaut `system` |
| `email_notifications` | INTEGER | 0/1, défaut 1 |
| `in_app_notifications` | INTEGER | 0/1, défaut 1 |
| `updated_at` | TEXT | NOT NULL |

#### `password_reset_tokens` et `email_verification_tokens`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `user_id` | INTEGER | FK `users(id)` ON DELETE CASCADE |
| `token_hash` | TEXT | NOT NULL, UNIQUE |
| `expires_at` | TEXT | NOT NULL |
| `used_at` | TEXT | NULL |
| `created_at` | TEXT | NOT NULL |

Index : `user_id`, `expires_at`.

#### `login_attempts`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `email` | TEXT | NOT NULL |
| `ip_address` | TEXT | NOT NULL |
| `success` | INTEGER | 0/1 |
| `attempted_at` | TEXT | NOT NULL |

Index : `(email, attempted_at)`, `(ip_address, attempted_at)`.

#### `categories`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `name` | TEXT | NOT NULL |
| `slug` | TEXT | NOT NULL |
| `scope` | TEXT | CHECK `announcement`, `request`, `report` |
| `active` | INTEGER | 0/1, défaut 1 |
| `created_at`, `updated_at` | TEXT | NOT NULL |

Contrainte : UNIQUE `(scope, slug)`.

#### `announcements`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `title` | TEXT | NOT NULL |
| `content` | TEXT | NOT NULL |
| `category_id` | INTEGER | FK `categories(id)` ON DELETE SET NULL |
| `author_id` | INTEGER | FK `users(id)` ON DELETE RESTRICT |
| `status` | TEXT | CHECK `draft`, `published`, `archived` |
| `published_at` | TEXT | NULL |
| `created_at`, `updated_at` | TEXT | NOT NULL |
| `deleted_at` | TEXT | NULL |

Index : `(status, published_at)`, `author_id`, `deleted_at`.

#### `events`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `title` | TEXT | NOT NULL |
| `description` | TEXT | NOT NULL |
| `room_id` | INTEGER | FK `rooms(id)` ON DELETE SET NULL |
| `location_text` | TEXT | NULL (si hors salle) |
| `starts_at`, `ends_at` | TEXT | NOT NULL |
| `capacity` | INTEGER | NOT NULL, CHECK > 0 |
| `status` | TEXT | CHECK `draft`, `published`, `cancelled`, `completed` |
| `created_by` | INTEGER | FK `users(id)` ON DELETE RESTRICT |
| `created_at`, `updated_at` | TEXT | NOT NULL |
| `deleted_at` | TEXT | NULL |

Contrainte : `ends_at > starts_at`. Index : `(status, starts_at)`, `room_id`, `deleted_at`.

#### `event_registrations`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `event_id` | INTEGER | FK `events(id)` ON DELETE CASCADE |
| `user_id` | INTEGER | FK `users(id)` ON DELETE CASCADE |
| `status` | TEXT | CHECK `registered`, `waitlisted`, `cancelled` |
| `registered_at` | TEXT | NOT NULL |
| `cancelled_at` | TEXT | NULL |
| `updated_at` | TEXT | NOT NULL |

Contrainte : UNIQUE `(event_id, user_id)`. Index : `(event_id, status)`, `user_id`.

#### `rooms`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `name` | TEXT | NOT NULL |
| `building` | TEXT | NOT NULL |
| `capacity` | INTEGER | NOT NULL, CHECK > 0 |
| `status` | TEXT | CHECK `available`, `maintenance`, `closed` |
| `notes` | TEXT | NULL |
| `created_at`, `updated_at` | TEXT | NOT NULL |
| `deleted_at` | TEXT | NULL |

Contrainte : UNIQUE `(name, building)`. Index : `(status, building)`, `deleted_at`.

#### `schedule_entries`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `course_name` | TEXT | NOT NULL |
| `room_id` | INTEGER | FK `rooms(id)` ON DELETE SET NULL |
| `program` | TEXT | NULL |
| `level` | TEXT | NULL |
| `teacher_name` | TEXT | NULL |
| `starts_at`, `ends_at` | TEXT | NOT NULL |
| `notes` | TEXT | NULL |
| `created_by` | INTEGER | FK `users(id)` ON DELETE RESTRICT |
| `created_at`, `updated_at` | TEXT | NOT NULL |
| `deleted_at` | TEXT | NULL |

Contrainte : `ends_at > starts_at`. Index : `(starts_at)`, `room_id`, `(program, level)`, `deleted_at`.

#### `reports`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `reference` | TEXT | NOT NULL, UNIQUE (ex. `SIG-2026-0001`) |
| `title` | TEXT | NOT NULL |
| `description` | TEXT | NOT NULL |
| `category_id` | INTEGER | FK `categories(id)` ON DELETE SET NULL |
| `room_id` | INTEGER | FK `rooms(id)` ON DELETE SET NULL |
| `location_text` | TEXT | NULL |
| `priority` | TEXT | CHECK `low`, `medium`, `high`, `urgent` |
| `status` | TEXT | CHECK `new`, `in_progress`, `resolved`, `rejected`, `cancelled` |
| `author_id` | INTEGER | FK `users(id)` ON DELETE RESTRICT |
| `assigned_to` | INTEGER | FK `users(id)` ON DELETE SET NULL |
| `resolution_note` | TEXT | NULL |
| `resolved_at` | TEXT | NULL |
| `created_at`, `updated_at` | TEXT | NOT NULL |
| `deleted_at` | TEXT | NULL |

Contrainte : `room_id IS NOT NULL OR location_text IS NOT NULL`. Index : `(status, priority)`, `author_id`, `assigned_to`, `created_at`, `deleted_at`.

#### `report_comments`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `report_id` | INTEGER | FK `reports(id)` ON DELETE CASCADE |
| `author_id` | INTEGER | FK `users(id)` ON DELETE RESTRICT |
| `body` | TEXT | NOT NULL |
| `visibility` | TEXT | CHECK `public`, `internal`, défaut `public` |
| `created_at`, `updated_at` | TEXT | NOT NULL |
| `deleted_at` | TEXT | NULL |

#### `report_history`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `report_id` | INTEGER | FK `reports(id)` ON DELETE CASCADE |
| `actor_id` | INTEGER | FK `users(id)` ON DELETE SET NULL |
| `action` | TEXT | NOT NULL (`created`, `assigned`, `status_changed`, `commented`, `deleted`, `restored`) |
| `old_status`, `new_status` | TEXT | NULL |
| `note` | TEXT | NULL |
| `created_at` | TEXT | NOT NULL |

#### `requests`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `reference` | TEXT | NOT NULL, UNIQUE (ex. `DEM-2026-0001`) |
| `category_id` | INTEGER | FK `categories(id)` ON DELETE SET NULL (scope `request`) |
| `subject` | TEXT | NOT NULL |
| `description` | TEXT | NOT NULL |
| `student_id` | INTEGER | FK `users(id)` ON DELETE RESTRICT |
| `assigned_to` | INTEGER | FK `users(id)` ON DELETE SET NULL |
| `status` | TEXT | CHECK `pending`, `in_review`, `approved`, `rejected`, `cancelled` |
| `decision_reason` | TEXT | NULL |
| `decided_at` | TEXT | NULL |
| `created_at`, `updated_at` | TEXT | NOT NULL |
| `deleted_at` | TEXT | NULL |

Index : `(status, created_at)`, `student_id`, `assigned_to`, `deleted_at`.

#### `request_history`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `request_id` | INTEGER | FK `requests(id)` ON DELETE CASCADE |
| `actor_id` | INTEGER | FK `users(id)` ON DELETE SET NULL |
| `action` | TEXT | NOT NULL (`created`, `assigned`, `status_changed`, `commented`, `deleted`, `restored`) |
| `old_status`, `new_status` | TEXT | NULL |
| `note` | TEXT | NULL |
| `is_internal` | INTEGER | 0/1, défaut 0 |
| `created_at` | TEXT | NOT NULL |

#### `notifications`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `user_id` | INTEGER | FK `users(id)` ON DELETE CASCADE |
| `type` | TEXT | NOT NULL (ex. `announcement.published`, `event.registered`, `report.status`, `request.decision`) |
| `title` | TEXT | NOT NULL |
| `message` | TEXT | NOT NULL |
| `link` | TEXT | NULL |
| `read_at` | TEXT | NULL |
| `created_at` | TEXT | NOT NULL |

Index : `(user_id, read_at)`, `created_at`.

#### `audit_logs`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | INTEGER | PK |
| `actor_id` | INTEGER | FK `users(id)` ON DELETE SET NULL |
| `action` | TEXT | NOT NULL (ex. `auth.login`, `announcement.published`, `request.approved`) |
| `entity_type` | TEXT | NOT NULL |
| `entity_id` | INTEGER | NULL |
| `metadata` | TEXT | JSON sérialisé, NULL |
| `ip_address` | TEXT | NULL |
| `user_agent` | TEXT | NULL |
| `created_at` | TEXT | NOT NULL |

Index : `actor_id`, `(entity_type, entity_id)`, `action`, `created_at`.

#### `settings`

| Colonne | Type | Contraintes |
|---|---|---|
| `key` | TEXT | PK |
| `value` | TEXT | NOT NULL |
| `updated_at` | TEXT | NOT NULL |
| `updated_by` | INTEGER | FK `users(id)` ON DELETE SET NULL |

Clés prévues : `app_name`, `contact_email`, `per_page`, `maintenance_message`, `allow_registration`.

### 6.3. Règles de suppression et données liées

- **Suppression logique** pour annonces, événements, salles, créneaux, signalements, demandes, utilisateurs (`deleted_at`).
- **Pas de suppression physique** dans l'interface courante, sauf « vider la corbeille » réservé à l'admin (bonus) avec confirmation forte et audit.
- Une salle liée à des événements, créneaux ou signalements ne peut pas être supprimée physiquement : on la passe en `closed` ou on la supprime logiquement.
- Un utilisateur lié à des données ne peut pas être supprimé physiquement : on le désactive (`inactive`) ou on le supprime logiquement ; ses données restent liées.
- Un événement supprimé logiquement conserve ses inscriptions mais n'est plus visible publiquement ; la restauration les rend à nouveau visibles.
- Les commentaires/historiques d'un signalement ou d'une demande sont conservés lors d'une suppression logique.
- Toute suppression/restauration écrit une ligne dans `audit_logs`.

### 6.4. Génération des références

- Signalement : `SIG-YYYY-NNNN` (compteur par année, calculé en transaction).
- Demande : `DEM-YYYY-NNNN`.
- Utiliser une transaction + `MAX(reference)` ou une table de compteurs pour éviter les doublons. En cas de collision, réessayer.
- Les références sont affichées dans les listes et détails, et utilisées dans les notifications.

---

## 7. Rôles, permissions et règles de propriété

### 7.1. Matrice des permissions

Légende : ✅ autorisé, ❌ interdit, ⚠️ selon propriété / affectation.

| Action | Visiteur | Étudiant | Responsable | Admin |
|---|---|---|---|---|
| Voir annonces publiées | ✅ | ✅ | ✅ | ✅ |
| Voir brouillons d'annonces | ❌ | ❌ | ✅ | ✅ |
| Gérer les annonces | ❌ | ❌ | ✅ | ✅ |
| Voir événements publiés | ✅ | ✅ | ✅ | ✅ |
| S'inscrire / se désinscrire à un événement | ❌ | ✅ | ✅ | ✅ |
| Gérer les événements | ❌ | ❌ | ✅ | ✅ |
| Voir les participants | ❌ | ❌ | ✅ | ✅ |
| Voir les salles | ✅ | ✅ | ✅ | ✅ |
| Gérer les salles | ❌ | ❌ | ✅ | ✅ |
| Voir son emploi du temps | ❌ | ✅ | ✅ | ✅ |
| Voir tous les emplois du temps | ❌ | ❌ | ✅ | ✅ |
| Gérer les emplois du temps | ❌ | ❌ | ✅ | ✅ |
| Créer un signalement | ❌ | ✅ | ❌ | ❌ |
| Voir ses signalements | ❌ | ✅ | ✅ | ✅ |
| Voir tous les signalements | ❌ | ❌ | ✅ | ✅ |
| Traiter / affecter un signalement | ❌ | ❌ | ✅ | ✅ |
| Commenter publiquement un signalement | ❌ | ⚠️ auteur | ✅ | ✅ |
| Commenter en interne | ❌ | ❌ | ✅ | ✅ |
| Créer une demande | ❌ | ✅ | ❌ | ❌ |
| Voir ses demandes | ❌ | ✅ | ✅ | ✅ |
| Voir toutes les demandes | ❌ | ❌ | ✅ | ✅ |
| Traiter / affecter une demande | ❌ | ❌ | ✅ | ✅ |
| Voir ses notifications | ❌ | ✅ | ✅ | ✅ |
| Gérer les utilisateurs | ❌ | ❌ | ❌ | ✅ |
| Attribuer un rôle | ❌ | ❌ | ❌ | ✅ |
| Voir le journal d'audit | ❌ | ❌ | ❌ | ✅ |
| Gérer les paramètres | ❌ | ❌ | ❌ | ✅ |
| Restaurer depuis la corbeille | ❌ | ❌ | ✅ (contenus) | ✅ (tout) |

### 7.2. Règles de propriété (IDOR)

- Un étudiant ne peut voir/modifier que **ses** signalements, demandes, notifications et son profil.
- Un étudiant ne peut pas accéder à `/signalements/{id}` d'un autre : le contrôleur vérifie `author_id = AuthService::id()` ou applique `Gate::authorize('reports.view', $report)`.
- Un responsable peut voir tous les signalements/demandes, mais ne peut pas gérer les utilisateurs, les rôles, les paramètres ou l'audit.
- Un admin peut tout, sauf se supprimer lui-même ou retirer le dernier admin actif.
- Les actions de gestion vérifient la permission **et** l'existence de la ressource ; un identifiant inexistant renvoie 404, pas 403.
- Ne jamais faire confiance au rôle envoyé par le client : le rôle vient de la session serveur.
- Masquer un bouton ne suffit pas : chaque route et chaque action est protégée côté serveur.

### 7.3. Contrôles à implémenter

- Middleware `AuthMiddleware` : redirige vers `/connexion` si non connecté, avec `redirect_to`.
- Middleware `GuestMiddleware` : redirige vers `/tableau-de-bord` si déjà connecté.
- Middleware `PermissionMiddleware` : vérifie `Gate::allows($permission)` et renvoie 403.
- `Gate::authorize($permission, $resource)` : vérifie la permission globale puis la propriété si `$resource` est fourni.
- Contrôle des transitions de statut dans les services (pas seulement dans la vue).
- Tests d'autorisation pour chaque route sensible.

---

## 8. Workflows et statuts

### 8.1. Annonces

| Transition | Acteur | Condition | Notification |
|---|---|---|---|
| `draft → published` | Responsable/Admin | Titre + contenu valides | Étudiants : nouvelle annonce |
| `published → archived` | Responsable/Admin | — | — |
| `draft/published → supprimé` | Responsable/Admin | Confirmation | — |
| `supprimé → restauré` | Responsable/Admin | — | — |

Une annonce `draft` n'est jamais visible côté étudiant/visiteur. `published_at` est renseigné à la publication.

### 8.2. Événements et inscriptions

| Transition | Acteur | Condition | Notification |
|---|---|---|---|
| `draft → published` | Responsable/Admin | Dates valides, capacité > 0 | Étudiants : nouvel événement |
| `published → cancelled` | Responsable/Admin | — | Inscrits : événement annulé |
| `published → completed` | Responsable/Admin | Date passée | — |
| `registered → cancelled` | Étudiant | — | — |
| `registered → waitlisted` | Système | Capacité atteinte (bonus) | Étudiant : liste d'attente |

Règles : pas de double inscription ; une inscription annulée peut être réactivée ; la capacité est vérifiée en transaction ; un événement complet refuse l'inscription (sauf liste d'attente).

### 8.3. Signalements

| Transition | Acteur | Condition | Notification |
|---|---|---|---|
| `new → in_progress` | Responsable/Admin | Affectation possible | Auteur : prise en charge |
| `in_progress → resolved` | Responsable/Admin | Note de résolution recommandée | Auteur : résolu |
| `in_progress → rejected` | Responsable/Admin | Motif obligatoire | Auteur : rejeté |
| `new → cancelled` | Auteur | Tant que `new` | — |
| `* → supprimé` | Responsable/Admin | Confirmation | — |
| `supprimé → restauré` | Responsable/Admin | — | — |

L'historique conserve chaque changement avec acteur, ancien statut, nouveau statut, note et date.

### 8.4. Demandes administratives

| Transition | Acteur | Condition | Notification |
|---|---|---|---|
| `pending → in_review` | Responsable/Admin | Affectation | Étudiant : en cours |
| `in_review → approved` | Responsable/Admin | — | Étudiant : acceptée |
| `in_review → rejected` | Responsable/Admin | Motif obligatoire | Étudiant : refusée + motif |
| `pending → cancelled` | Étudiant auteur | Tant que `pending` | — |
| `* → supprimé` | Responsable/Admin | Confirmation | — |
| `supprimé → restauré` | Responsable/Admin | — | — |

### 8.5. Utilisateurs

| Transition | Acteur | Condition |
|---|---|---|
| `active → inactive` | Admin | Ne pas désactiver le dernier admin actif |
| `inactive → active` | Admin | — |
| changement de rôle | Admin | Ne pas retirer le dernier admin actif |
| `supprimé → restauré` | Admin | — |

Un utilisateur `inactive` ou supprimé ne peut pas se connecter. La déconnexion force la destruction de la session.

---

## 9. Découpage en sprints

> **Calendrier indicatif** : Sprint 0 = 4 jours ; Sprints 1 à 3 = 1 semaine chacun ; Sprint 4 = 4 à 5 jours + 1 jour de buffer. À recaler sur la date de remise réelle.

### Sprint 0 — Socle, contrats et design system (J1 à J4)

**Objectif** : avoir une application qui démarre, une base de données complète, un layout et des composants utilisables, et des contrats figés. À la fin, A et B peuvent travailler chacun sur ses modules sans se bloquer.

#### Tâches Dev A — socle technique

- [ ] **A0.1 — Configuration locale et service SQLite** *(≈ 3 h)*
  - Configurer `app/config/config.php` à partir de `config_sample.php` (fichier local ignoré).
  - Activer le service PDO SQLite dans `services.php` avec `PDO::ATTR_ERRMODE`, `FETCH_ASSOC`, `PRAGMA foreign_keys = ON`, `busy_timeout`.
  - Ajouter les variables de config : chemin SQLite, timezone `Indian/Antananarivo`, environnement, e-mail de contact.
  - **Critères** : `composer start` démarre ; la page d'accueil répond ; une requête `SELECT 1` passe ; aucun secret commité.

- [ ] **A0.2 — Schéma SQL v1 et modèle de données** *(≈ 6 h)*
  - Écrire `database/schema.sql` avec toutes les tables du § 6, contraintes, clés étrangères, index et `PRAGMA`.
  - Produire `docs/modele-donnees.md` avec le diagramme Mermaid et les règles de suppression.
  - Vérifier que le schéma se crée sur une base vide.
  - **Critères** : `sqlite3 database/campusflow.sqlite < database/schema.sql` passe ; `PRAGMA foreign_key_check` est vide ; B relit le schéma.

- [ ] **A0.3 — Scripts de base et seeds** *(≈ 3 h)*
  - `database/reset.php` : supprime puis recrée la base.
  - `database/seed.php` : exécute `01_users.sql`, `02_content.sql`, `03_support.sql`, `04_notifications_audit.sql` dans l'ordre.
  - `database/seed/01_users.sql` : admin, responsable, 2 étudiants, 1 compte inactif ; préférences. Les catégories sont dans `02_content.sql` (B).
  - **Critères** : une commande remet la base à zéro et charge les comptes de démo ; les mots de passe sont hachés.

- [ ] **A0.4 — Helpers et conventions** *(≈ 5 h)*
  - `View.php` : `render_page()` avec layout, capture du contenu, titre.
  - `Flash.php` : succès, erreur, info, avertissement.
  - `Validator.php` : champs requis, longueur, email, entier, date, enum, confirmation, messages en français.
  - `Paginator.php` : pagination serveur avec `COUNT` + `LIMIT/OFFSET`, liens préservant la query string.
  - `Csrf.php` + `csrf_field()` + vérification.
  - `e()`, `old()`, `redirect()`.
  - **Critères** : tests unitaires des helpers ; documentation dans `docs/contrat.md`.

- [ ] **A0.5 — Auth, Gate et permissions** *(≈ 4 h)*
  - `app/config/permissions.php` : matrice rôle → permissions du § 7.
  - `AuthService` : lecture de l'utilisateur en session, `check`, `id`, `user`, `login`/`logout` squelettes.
  - `Gate::allows` et `Gate::authorize` ; `AuthMiddleware`, `GuestMiddleware`, `PermissionMiddleware`.
  - Page 403 branchée.
  - **Critères** : test unitaire de la matrice ; une route `/dev/ui` protégée en `manager` renvoie 403 pour un étudiant.

- [ ] **A0.6 — Services Notification et Audit** *(≈ 3 h)*
  - `NotificationService::notify` et `notifyRole`, insertion en base, respect de `in_app_notifications`.
  - `AuditService::log`, insertion avec acteur, action, entité, métadonnées, IP, user-agent.
  - **Critères** : un test insère une notification et une ligne d'audit ; aucune donnée sensible dans les métadonnées.

- [ ] **A0.7 — Harnais de tests et CI** *(≈ 3 h)*
  - Ajouter PHPUnit en dev ; `phpunit.xml` ; base SQLite en mémoire pour les tests.
  - Test de fumée : schéma + seed + requête.
  - Optionnel : workflow GitHub Actions `php -l` + PHPUnit.
  - **Critères** : `vendor/bin/phpunit` passe ; la CI est verte si activée.

- [ ] **A0.8 — Comptes de démo et README technique** *(≈ 2 h)*
  - Documenter l'installation, la configuration, les commandes, les comptes de démo.
  - Vérifier que `app/config/config.php` et `*.sqlite` sont bien ignorés.
  - **Critères** : un nouveau venu peut lancer le projet en suivant le README.

#### Tâches Dev B — design system et navigation

- [ ] **B0.1 — Tokens de design et CSS de base** *(≈ 4 h)*
  - `base.css` : reset léger, variables CSS (couleurs, typographie, espacements, rayons, ombres), focus visible, `prefers-reduced-motion`.
  - `components.css` : boutons, champs, alertes, badges, cartes, tableaux, onglets, modales, pagination, états vides, skeletons, cartes de stats, timeline, avatars.
  - `layout.css` : header, sidebar, contenu, responsive, grille.
  - **Critères** : page `/dev/ui` (style guide) présente tous les composants ; contraste AA vérifié ; navigation clavier.

- [ ] **B0.2 — Layout et navigation** *(≈ 5 h)*
  - `layouts/app.php`, `partials/header.php`, `sidebar.php`, `footer.php`, `flash.php`, `breadcrumbs.php`.
  - Menu adapté au rôle : visiteur, étudiant, responsable, admin.
  - État actif, fil d'Ariane, lien d'évitement, menu mobile, bouton de déconnexion.
  - **Critères** : le layout s'affiche pour les 4 profils ; les liens ne cassent pas ; le menu mobile fonctionne sans JS bloquant.

- [ ] **B0.3 — UI kit et documentation** *(≈ 6 h)*
  - Page de démonstration `/dev/ui` avec tous les composants et leurs états (normal, hover, focus, disabled, erreur, chargement).
  - `docs/ui-kit.md` : classes, exemples d'utilisation, règles d'accessibilité.
  - **Critères** : A peut construire ses formulaires et listes uniquement avec ces classes ; la page est protégée en dev.

- [ ] **B0.4 — Pages d'erreur, accueil et coquilles d'auth** *(≈ 4 h)*
  - `errors/403.php`, `404.php`, `500.php` avec message clair et retour.
  - `home/index.php` : hero, dernières annonces/événements, appels à l'action.
  - `auth/login.php`, `auth/register.php` : coquilles visuelles sans logique.
  - **Critères** : une URL inconnue affiche 404 ; les pages sont accessibles ; aucun détail technique.

- [ ] **B0.5 — Carte des routes et menus** *(≈ 2 h)*
  - `docs/routes.md` : toutes les routes, méthodes, droits, contrôleurs.
  - Vérifier la cohérence avec le § 3.4.
  - **Critères** : chaque écran a une URL ; chaque URL a un droit ; aucun doublon.

- [ ] **B0.6 — JS et Chart.js** *(≈ 4 h)*
  - `app.js` : menu mobile, fermeture des alertes, modale de confirmation, sélection de table, recherche instantanée optionnelle avec délai.
  - `forms.js` : désactivation du bouton à la soumission, affichage/masquage du mot de passe, compteur de caractères.
  - `charts.js` : lecture de données JSON depuis des éléments `data-*`, initialisation Chart.js.
  - Copier Chart.js localement dans `public/assets/vendor/`.
  - **Critères** : aucun script inline ; compatible CSP ; aucun erreur console ; graphique de démo fonctionnel.

- [ ] **B0.7 — Maquettes v1, personas et parcours** *(≈ 5 h)*
  - `docs/maquettes/` : wireframes des écrans clés (accueil, connexion, dashboard étudiant, liste/détail annonce, détail événement, création signalement, détail demande, file responsable, admin utilisateurs).
  - Un persona par rôle et 3 parcours utilisateurs.
  - **Critères** : les maquettes couvrent les 3 rôles et les 10 besoins ; A les relit.

- [ ] **B0.8 — Seeds de contenu** *(≈ 3 h)*
  - `database/seed/02_content.sql` : catégories, 6 salles, 5 annonces publiées + 1 brouillon, 4 événements (à venir/passés), 8 créneaux d'emploi du temps.
  - Utiliser des dates relatives (`date('now', '+3 days')`) pour que les démos restent pertinentes.
  - **Critères** : les données se chargent après le schéma ; les listes et tableaux de bord auront de la matière.

#### Tâches communes du Sprint 0

- [ ] **J0.1 — Figer les contrats** : relire et valider § 4 ; créer `docs/contrat.md` ; noter toute dérogation.
- [ ] **J0.2 — Mettre en place GitHub** : project board (Backlog, Sprint, En cours, Revue, Terminé), labels `A`, `B`, `contrat`, `bug`, `docs`, template d'issue.
- [ ] **J0.3 — Intégration** : chacun relit la PR de l'autre ; lancer l'application ; corriger les incompatibilités de layout/helpers.
- [ ] **J0.4 — Démo de fin de sprint** : l'application démarre, la base est seedée, `/dev/ui` s'affiche, une URL inconnue renvoie 404, le layout change selon le rôle.

**Critère de sortie du Sprint 0** : A et B peuvent créer une branche, ajouter une page et un formulaire avec le layout et les helpers, sans modifier les fichiers de l'autre.

---

### Sprint 1 — Authentification, comptes, annonces et salles (semaine 1)

**Objectif** : un utilisateur peut s'inscrire, se connecter, gérer son profil ; un admin gère les comptes ; un responsable publie des annonces ; les salles existent. C'est le socle démontrable du niveau 1 + début du niveau 2.

#### Tâches Dev A — auth, utilisateurs, profil, notifications

- [ ] **A1.1 — Inscription** *(≈ 5 h)*
  - Routes `GET/POST /inscription` ; contrôleur `AuthController`.
  - Champs : prénom, nom, email, mot de passe, confirmation, numéro étudiant optionnel, filière/niveau optionnels.
  - Validation serveur : email valide et unique, mot de passe ≥ 8 caractères avec lettre et chiffre, confirmation, champs requis.
  - Hachage avec `password_hash(PASSWORD_DEFAULT)` ; création `users` + `student_profiles` + `user_preferences` en transaction.
  - Jeton de vérification d'e-mail (hash en base, expiration 24 h) ; e-mail simulé dans `app/log/mail.log`.
  - `POST/Redirect/GET`, flash de succès, conservation des valeurs en cas d'erreur.
  - **Critères** : doublon refusé ; mot de passe faible refusé ; CSRF ; aucun mot de passe en clair ; lien de vérification fonctionnel.

- [ ] **A1.2 — Connexion, déconnexion, sessions** *(≈ 5 h)*
  - `GET/POST /connexion`, `POST /deconnexion`.
  - Erreur générique « Identifiants incorrects » ; pas d'indication « e-mail inconnu ».
  - Limitation : 5 tentatives / 15 minutes par couple email + IP ; journalisation dans `login_attempts`.
  - `session_regenerate_id(true)` à la connexion ; destruction complète à la déconnexion ; cookie `HttpOnly`, `SameSite=Lax`, `Secure` en production.
  - Compte `inactive` ou supprimé refusé ; mise à jour `last_login_at` ; audit `auth.login` / `auth.logout`.
  - Redirection vers l'URL demandée (`redirect_to`) ou `/tableau-de-bord`.
  - **Critères** : mauvais mot de passe générique ; compte inactif bloqué ; session régénérée ; limitation effective ; déconnexion propre.

- [ ] **A1.3 — Mot de passe oublié, réinitialisation, vérification d'e-mail** *(≈ 4 h)*
  - Routes `/mot-de-passe-oublie` et `/reinitialiser/{token}`.
  - Réponse générique « Si un compte existe, un e-mail a été envoyé ».
  - Jeton aléatoire, stocké haché, expiration 1 h, usage unique.
  - Formulaire de nouveau mot de passe avec la même politique ; invalidation des jetons après usage.
  - Vérification d'e-mail : `/verifier-email/{token}`, renseigne `email_verified_at`.
  - **Critères** : jeton expiré/invalide refusé ; jeton réutilisé refusé ; e-mail vérifié ; audit.

- [ ] **A1.4 — Autorisation serveur et pages 403** *(≈ 4 h)*
  - Brancher `AuthMiddleware` et `PermissionMiddleware` sur les groupes de routes.
  - `Gate::authorize` avec contrôle de propriété pour les ressources.
  - Vérifier que toutes les routes de gestion sont protégées.
  - Tests : étudiant → `/admin/utilisateurs` = 403 ; étudiant → `/gestion/annonces` = 403 ; responsable → `/admin/journal` = 403 ; admin = 200.
  - **Critères** : aucune route sensible accessible par URL directe ; 403 propre ; tests d'autorisation verts.

- [ ] **A1.5 — Profil et préférences** *(≈ 4 h)*
  - `GET/POST /profil` : prénom, nom, téléphone, numéro étudiant, filière, niveau.
  - `POST /profil/mot-de-passe` : ancien mot de passe obligatoire, nouveau + confirmation, politique, invalidation éventuelle des autres sessions.
  - `GET/POST /parametres` : langue, thème, notifications in-app/email.
  - Changement d'e-mail : soit désactivé au niveau 2, soit avec vérification par e-mail (niveau 3).
  - **Critères** : le rôle n'est pas modifiable depuis le profil ; ancien mot de passe requis ; préférences persistées ; validation et flash.

- [ ] **A1.6 — Admin : gestion des utilisateurs** *(≈ 6 h)*
  - `/admin/utilisateurs` : liste avec recherche (nom/email), filtres (rôle, statut), tri (nom, email, date), pagination serveur, état vide.
  - Détail utilisateur : informations, rôle, statut, données liées (signalements, demandes, inscriptions) sans requête N+1.
  - Création, modification, attribution de rôle, désactivation/réactivation, suppression logique/restauration.
  - Interdictions : se supprimer soi-même, retirer le dernier admin actif, modifier son propre rôle.
  - Audit de chaque action ; pas d'exposition du hash.
  - **Critères** : toutes les actions fonctionnent ; les garde-fous aussi ; les listes préservent les filtres dans l'URL.

- [ ] **A1.7 — Notifications : socle et centre** *(≈ 3 h)*
  - `NotificationRepository` + `NotificationService` finalisés.
  - `/notifications` : liste paginée, filtre lu/non lu, tri date, état vide.
  - `POST /notifications/{id}/lire`, `POST /notifications/tout-lire`.
  - Badge de compteur non lu dans le header (valeur passée au layout).
  - **Critères** : une notification créée par le service apparaît ; le marquage met à jour le badge ; pas de notification pour un autre utilisateur.

- [ ] **A1.8 — Seeds et tests du sprint** *(≈ 3 h)*
  - Compléter `03_support.sql` avec quelques signalements/demandes de démo (même s'ils seront affinés au Sprint 2/3).
  - Tests d'inscription, connexion, autorisation, admin utilisateurs, profil.
  - **Critères** : tests verts ; scénario manuel de bout en bout.

#### Tâches Dev B — annonces et salles

- [ ] **B1.1 — Annonces : CRUD responsable** *(≈ 6 h)*
  - `/gestion/annonces` : liste de gestion avec recherche, filtre statut/catégorie, tri, pagination.
  - Création/édition : titre, contenu, catégorie, statut (`draft`, `published`, `archived`), date de publication.
  - Aperçu avant publication ; validation serveur ; auteur = utilisateur connecté.
  - Actions : publier, archiver, supprimer (logique), restaurer.
  - Audit et notification aux étudiants à la publication (via `NotificationService`).
  - **Critères** : un brouillon n'est pas visible publiquement ; publication visible ; validation ; auteur correct ; audit.

- [ ] **B1.2 — Annonces : liste et détail publics** *(≈ 5 h)*
  - `/annonces` : cartes ou tableau, recherche titre/contenu, filtre catégorie, tri date/titre, pagination serveur, état vide.
  - `/annonces/{id}` : contenu complet, auteur, date, catégorie, annonces liées, fil d'Ariane, lien partageable.
  - Seules les annonces `published` et non supprimées sont visibles publiquement.
  - **Critères** : 100 annonces ne chargent que la page courante ; filtres conservés dans l'URL ; identifiant inexistant = 404 ; XSS échappé.

- [ ] **B1.3 — Annonces : corbeille et restauration** *(≈ 3 h)*
  - `/gestion/annonces/corbeille` : liste des supprimées, date, auteur, action restaurer.
  - Confirmation avant suppression ; suppression logique ; restauration ; audit.
  - **Critères** : l'annonce supprimée disparaît des listes publiques ; restauration visible ; pas de données orphelines.

- [ ] **B1.4 — Accueil public dynamique** *(≈ 3 h)*
  - Dernières annonces publiées, prochains événements, lien vers les listes, appels à l'action selon le rôle.
  - **Critères** : uniquement des données publiées ; liens valides ; état vide si aucune donnée.

- [ ] **B1.5 — Salles : CRUD, liste, détail, corbeille** *(≈ 6 h)*
  - `/gestion/salles` : liste avec recherche (nom/bâtiment), filtre statut, tri capacité/nom, pagination.
  - Formulaire : nom, bâtiment, capacité, statut (`available`, `maintenance`, `closed`), notes.
  - Contrainte d'unicité `(name, building)` ; validation ; audit.
  - Détail : informations + événements, créneaux et signalements liés (lecture seule pour l'instant).
  - Suppression logique/restauration ; une salle liée ne doit pas être supprimée physiquement.
  - **Critères** : doublon refusé ; capacité > 0 ; données liées visibles ; suppression/restauration.

- [ ] **B1.6 — Salles : consultation étudiant/visiteur** *(≈ 3 h)*
  - `/salles` : recherche, filtre bâtiment/statut, tri, pagination, cartes ou tableau.
  - `/salles/{id}` : capacité, bâtiment, statut, notes, prochains créneaux/événements si disponibles.
  - **Critères** : état vide ; 404 ; responsive ; accessible.

- [ ] **B1.7 — Seeds, tests et finition du sprint** *(≈ 4 h)*
  - Compléter les annonces et salles de démo avec des dates relatives.
  - Tests des listes/filtres/tri/pagination et du CRUD.
  - Vérifier la cohérence avec les composants du UI kit.
  - **Critères** : tests verts ; aucune erreur console ; captures pour le README.

#### Intégration et démo du Sprint 1

- [ ] **J1.1** — A vérifie que les notifications de publication d'annonce arrivent bien.
- [ ] **J1.2** — B vérifie que l'admin utilisateurs et le profil utilisent correctement le layout.
- [ ] **J1.3** — Démo : inscription → connexion → profil → admin crée un compte → responsable publie une annonce → étudiant la voit → étudiant tente `/admin/utilisateurs` → 403.

**Critère de sortie** : un parcours complet visiteur → étudiant → responsable → admin est démontrable, avec autorisation serveur et données réelles.

---

### Sprint 2 — Événements, emplois du temps et signalements (semaine 2)

**Objectif** : mettre en place les activités du campus et le premier circuit de support complet. À la fin, un étudiant s'inscrit à un événement, consulte son emploi du temps et déclare un problème qu'un responsable traite jusqu'à la résolution.

#### Tâches Dev A — signalements

- [ ] **A2.1 — Signalements : création et suivi étudiant** *(≈ 6 h)*
  - `/signalements` : mes signalements, recherche, filtres statut/priorité, tri date, pagination, état vide.
  - `/signalements/nouveau` : titre, description, catégorie, salle (liste recherchable) ou localisation libre, priorité.
  - Validation : titre 5–150, description 20–5000, salle ou localisation obligatoire, priorité dans l'enum.
  - Génération de `reference` (`SIG-YYYY-NNNN`) en transaction.
  - Notification aux responsables à la création ; audit `report.created`.
  - `/signalements/{id}` : détail, statut, priorité, salle, auteur, historique, commentaires publics, actions autorisées.
  - `POST /signalements/{id}/annuler` : uniquement si `new` et auteur.
  - **Critères** : un étudiant ne voit que ses signalements ; référence unique ; validation ; notification ; 404/403 corrects.

- [ ] **A2.2 — Signalements : traitement responsable** *(≈ 7 h)*
  - `/gestion/signalements` : tous les signalements, recherche, filtres (statut, priorité, salle, responsable affecté, période), tri, pagination.
  - Détail : informations, historique complet, commentaires publics et internes, actions.
  - Affectation à soi-même ou à un autre responsable ; statut `new → in_progress → resolved/rejected`.
  - Motif obligatoire pour `rejected` ; note de résolution recommandée pour `resolved` ; `resolved_at` renseigné.
  - Commentaire public (visible étudiant) ou interne (responsables/admin) ; l'étudiant ne voit jamais l'interne.
  - Notification à l'auteur à chaque changement ; audit de chaque action.
  - **Critères** : transitions invalides refusées ; motif obligatoire ; commentaire interne masqué côté étudiant ; historique complet.

- [ ] **A2.3 — Signalements : corbeille et restauration** *(≈ 2 h)*
  - Suppression logique par un responsable/admin, confirmation, restauration, audit.
  - Les commentaires et l'historique sont conservés.
  - **Critères** : disparition des listes, restauration, pas d'orphelins.

- [ ] **A2.4 — Seeds et tests signalements** *(≈ 3 h)*
  - `03_support.sql` : 5 signalements avec statuts/priorités variés, commentaires et historiques.
  - Tests : création, accès propriétaire, accès interdit, transitions, commentaire interne, corbeille.
  - **Critères** : tests verts ; données de démo cohérentes avec les salles de B.

#### Tâches Dev B — événements et emplois du temps

- [ ] **B2.1 — Événements : CRUD responsable** *(≈ 6 h)*
  - `/gestion/evenements` : liste de gestion, recherche, filtres statut/période/salle, tri date, pagination.
  - Formulaire : titre, description, salle ou lieu libre, début, fin, capacité, statut (`draft`, `published`, `cancelled`, `completed`).
  - Validation : fin > début, capacité 1–500, salle existante, dates cohérentes ; avertissement si salle déjà occupée (pas de blocage automatique).
  - Publication, annulation, clôture ; suppression logique/restauration (corbeille) ; audit ; notifications aux étudiants à la publication/annulation.
  - **Critères** : brouillon invisible ; validation ; notification ; audit ; suppression/restauration.

- [ ] **B2.2 — Événements : liste et détail publics** *(≈ 5 h)*
  - `/evenements` : à venir/passés, recherche, filtre salle, tri date, pagination, cartes.
  - `/evenements/{id}` : description, dates, lieu, capacité, places restantes, statut, bouton d'inscription, lien partageable.
  - **Critères** : seuls les publiés sont visibles ; événement annulé signalé ; 404 ; responsive.

- [ ] **B2.3 — Inscriptions et participants** *(≈ 6 h)*
  - `POST /evenements/{id}/inscription` et `/desinscription`.
  - Vérification de capacité en transaction ; pas de double inscription ; réactivation possible ; événement annulé/complet refusé.
  - Notification de confirmation/annulation ; audit.
  - `/gestion/evenements/{id}/participants` : liste des inscrits, recherche, tri, pagination, compteur, état vide.
  - Optionnel : liste d'attente si complet.
  - **Critères** : capacité respectée ; doublon refusé ; désinscription ; participants corrects.

- [ ] **B2.4 — Emplois du temps : CRUD responsable** *(≈ 6 h)*
  - `/gestion/emplois-du-temps` : liste, recherche cours, filtres salle/filière/niveau/période, tri date, pagination.
  - Formulaire : intitulé, salle, filière, niveau, enseignant, début, fin, notes.
  - Validation : fin > début, salle existante ; avertissement de chevauchement de salle ou de groupe (pas de résolution automatique).
  - Suppression logique/restauration ; audit.
  - **Critères** : validation ; avertissement ; pas de conflit bloquant ; audit.

- [ ] **B2.5 — Emploi du temps étudiant** *(≈ 4 h)*
  - `/emploi-du-temps` : vue semaine et liste, filtres date/filière, affichage salle et enseignant, état vide.
  - Filtrer selon la filière/niveau du profil étudiant ; si non renseigné, afficher un message ou tout.
  - **Critères** : données réelles ; navigation semaine ; responsive ; accessible ; pas de fuite de créneaux d'autres filières si le profil est renseigné.

- [ ] **B2.6 — Intégration salles/événements/planning** *(≈ 3 h)*
  - Vérifier que les salles de B1.5 sont utilisables dans les formulaires d'événements et de créneaux.
  - Mettre à jour le détail salle avec les événements/créneaux liés.
  - **Critères** : aucune requête N+1 sur le détail salle ; liens corrects.

- [ ] **B2.7 — Seeds, tests et finition** *(≈ 4 h)*
  - `02_content.sql` : événements, créneaux, inscriptions de démo.
  - Tests des événements, inscriptions, planning ; captures.
  - **Critères** : tests verts ; données cohérentes ; démo possible.

#### Intégration et démo du Sprint 2

- [ ] **J2.1** — A vérifie que les signalements référencent correctement les salles de B.
- [ ] **J2.2** — B vérifie que les notifications d'inscription/annulation passent par le service de A.
- [ ] **J2.3** — Démo : responsable crée un événement → étudiant s'inscrit → participant visible → étudiant déclare un signalement → responsable l'affecte, le passe en cours, commente, résout → étudiant reçoit les notifications et voit l'historique.

**Critère de sortie** : le circuit événement + signalement est complet, avec capacité, statuts, historique et notifications.

---

### Sprint 3 — Demandes, tableaux de bord, notifications et audit (semaine 3)

**Objectif** : terminer le deuxième circuit de support (demandes administratives), livrer les trois tableaux de bord avec graphiques réels, finaliser les notifications et le journal d'audit. C'est le sprint qui rend l'application « complète » pour la démonstration.

#### Tâches Dev A — demandes, notifications, audit

- [ ] **A3.1 — Demandes : création et suivi étudiant** *(≈ 6 h)*
  - `/demandes` : mes demandes, recherche, filtres type/statut, tri date, pagination, état vide.
  - `/demandes/nouvelle` : type (catégorie `request`), objet, description.
  - Validation : type existant, objet 5–150, description 20–5000.
  - Référence `DEM-YYYY-NNNN` en transaction ; notification aux responsables ; audit.
  - Détail : statut, type, dates, responsable affecté, historique, motif de décision, commentaires publics.
  - `POST /demandes/{id}/annuler` : uniquement si `pending` et auteur.
  - **Critères** : accès propriétaire uniquement ; référence unique ; validation ; notification ; annulation.

- [ ] **A3.2 — Demandes : traitement responsable** *(≈ 7 h)*
  - `/gestion/demandes` : toutes les demandes, recherche, filtres type/statut/étudiant/responsable/période, tri, pagination.
  - Détail : informations, historique, commentaires, actions.
  - Affectation ; transitions `pending → in_review → approved/rejected`.
  - Motif obligatoire pour `rejected` ; `decided_at` renseigné ; notification à l'étudiant.
  - Commentaires internes/publics ; audit de chaque action.
  - **Critères** : transitions valides ; motif ; notification ; historique ; commentaire interne masqué.

- [ ] **A3.3 — Demandes : corbeille et tests** *(≈ 3 h)*
  - Suppression logique/restauration, conservation de l'historique, audit.
  - `03_support.sql` : 5 demandes avec types/statuts variés.
  - Tests : création, propriété, transitions, motif, corbeille.
  - **Critères** : tests verts ; données de démo.

- [ ] **A3.4 — Notifications : déclencheurs complets** *(≈ 5 h)*
  - Vérifier et compléter les déclencheurs :
    - annonce publiée (B) ;
    - événement publié/modifié/annulé (B) ;
    - inscription/désinscription (B) ;
    - signalement créé/affecté/changé/commenté (A) ;
    - demande créée/affectée/acceptée/refusée/commentée (A) ;
    - compte désactivé/réactivé (A).
  - Types normalisés, liens vers le détail, pas de doublon.
  - Respect de `in_app_notifications` ; filtre lu/non lu ; badge ; état vide.
  - **Critères** : chaque action produit la notification attendue ; lien correct ; marquage lu ; pas de notification à un autre utilisateur.

- [ ] **A3.5 — Admin : journal d'audit** *(≈ 4 h)*
  - `/admin/journal` : liste, recherche acteur/action/entité, filtre date, tri, pagination.
  - Détail : acteur, action, entité, métadonnées JSON lisibles, IP, user-agent, date.
  - Lecture seule ; aucune suppression ; données sensibles exclues.
  - **Critères** : les actions critiques sont tracées ; filtres ; pagination ; admin uniquement.

- [ ] **A3.6 — Finalisation auth/comptes** *(≈ 3 h)*
  - Vérifier le changement d'e-mail (si activé), la désactivation, la restauration, les sessions.
  - Corriger les bugs remontés par B ; compléter les tests.
  - **Critères** : parcours compte complet ; tests verts.

#### Tâches Dev B — tableaux de bord, statistiques, paramètres

- [ ] **B3.1 — Tableau de bord étudiant** *(≈ 5 h)*
  - `/tableau-de-bord` : prochains événements, dernières annonces, mes demandes ouvertes, mes signalements ouverts, mes inscriptions, raccourcis.
  - Chaque carte renvoie vers la liste filtrée correspondante.
  - États vides et chargement.
  - **Critères** : données réelles ; liens filtrés ; pas de N+1 ; responsive.

- [ ] **B3.2 — Tableau de bord responsable** *(≈ 6 h)*
  - Indicateurs : signalements par statut, demandes par statut, événements à venir, inscriptions, annonces récentes.
  - Graphiques : barres (demandes par statut), donut (signalements par priorité), ligne (activité sur 7/30/90 jours).
  - Filtre de période ; raccourcis vers les files de traitement.
  - **Critères** : chiffres cohérents avec les listes ; graphiques lisibles ; fallback tableau ; période.

- [ ] **B3.3 — Tableau de bord admin** *(≈ 4 h)*
  - Utilisateurs par rôle/statut, contenus, demandes/signalements, activité récente, journal récent.
  - Raccourcis vers gestion des utilisateurs, audit, paramètres.
  - **Critères** : données réelles ; pas de calcul lourd ; responsive.

- [ ] **B3.4 — StatsService et performance** *(≈ 5 h)*
  - Requêtes agrégées (`COUNT`, `GROUP BY`) avec index ; éviter les boucles de requêtes.
  - Un maximum de 8 requêtes pour un dashboard ; cache fichier optionnel dans `app/cache/`.
  - Vérifier que les totaux des dashboards correspondent aux listes filtrées.
  - **Critères** : dashboard < 200 ms avec le jeu de démo ; pas de N+1 ; tests de cohérence.

- [ ] **B3.5 — Admin : paramètres et catégories** *(≈ 5 h)*
  - `/admin/parametres` : nom de l'application, e-mail de contact, éléments par page, message de maintenance, autorisation d'inscription.
  - CRUD des catégories par scope (`announcement`, `request`, `report`) : nom, slug, actif.
  - Validation ; audit ; impossible de supprimer une catégorie utilisée (désactivation).
  - **Critères** : paramètres persistés ; catégories disponibles dans les formulaires ; audit.

- [ ] **B3.6 — Finition UI et tests dashboards** *(≈ 4 h)*
  - Vérifier les états loading/empty/error sur les dashboards ; responsive ; accessibilité des graphiques.
  - Seeds volumineux (optionnel) pour tester la pagination et les stats.
  - **Critères** : tests verts ; captures ; aucune erreur console.

#### Intégration et démo du Sprint 3

- [ ] **J3.1** — Vérifier les déclencheurs de notifications entre modules A/B.
- [ ] **J3.2** — Vérifier que les chiffres des dashboards correspondent aux listes.
- [ ] **J3.3** — Démo : étudiant crée une demande → responsable l'affecte, la passe en revue, l'accepte/refuse avec motif → étudiant reçoit la notification → admin consulte le journal et les stats.

**Critère de sortie** : les trois tableaux de bord sont alimentés par de vraies données, les deux circuits de support sont complets, et l'audit est consultable.

---

### Sprint 4 — Qualité, livrables et démonstration (semaine 4 + buffer)

**Objectif** : ne plus ajouter de fonctionnalité majeure. On stabilise, on sécurise, on teste, on documente et on prépare la démonstration. C'est aussi le sprint où l'on vérifie que les **10 besoins fondamentaux** sont démontrables.

#### Tâches Dev A — sécurité, tests, documentation technique

- [ ] **A4.1 — Revue de sécurité et corrections** *(≈ 6 h)*
  - Checklist OWASP : injection SQL, XSS, CSRF, contrôle d'accès, IDOR, sessions, rate limiting, headers, fuite d'erreurs, secrets.
  - Vérifier tous les `POST` : jeton CSRF, validation serveur, autorisation, redirection.
  - Vérifier toutes les sorties : `e()` sur les données utilisateur, y compris dans les attributs HTML.
  - Vérifier les accès directs par URL et par identifiant (IDOR) sur signalements, demandes, notifications, profil, admin.
  - Vérifier les cookies, `session_regenerate_id`, expiration, déconnexion.
  - Vérifier que `config.php`, la base SQLite et les logs ne sont pas commités.
  - **Critères** : checklist signée ; tests d'attaque simples (payload XSS, `' OR 1=1`, accès à l'ID d'autrui) sans effet.

- [ ] **A4.2 — Suite de tests finale** *(≈ 5 h)*
  - Tests unitaires : Validator, permissions, helpers, génération de références.
  - Tests d'intégration : inscription/connexion, CRUD utilisateurs, signalements, demandes, accès interdits, suppression/restauration.
  - Tests de cohérence : les listes filtrées et les compteurs des dashboards.
  - Optionnel : workflow GitHub Actions (PHP + SQLite).
  - **Critères** : `vendor/bin/phpunit` vert ; scénarios critiques couverts ; CI verte.

- [ ] **A4.3 — Vérification corbeille, audit et données liées** *(≈ 3 h)*
  - Parcourir toutes les entités supprimables : annonce, événement, salle, créneau, signalement, demande, utilisateur.
  - Vérifier la restauration, la conservation des données liées, l'absence d'orphelins.
  - Vérifier que chaque action critique écrit dans `audit_logs`.
  - **Critères** : tableau de vérification complet ; aucun lien mort ; audit cohérent.

- [ ] **A4.4 — README technique et note de recherche backend** *(≈ 5 h)*
  - README : description, stack, prérequis, installation, config, base, seeds, comptes de démo, tests, structure, sécurité, limites.
  - Note de recherche : sections authentification, autorisation, navigation, listes, détail, formulaire, suppression, dashboard (calculs), profil, retour utilisateur.
  - Chaque réponse : 3 à 5 lignes + au moins une source fiable + date de consultation.
  - **Critères** : un correcteur peut installer et lancer le projet ; toutes les pistes techniques ont une réponse sourcée.

- [ ] **A4.5 — Schéma SQL, seeds et déploiement final** *(≈ 3 h)*
  - Vérifier `schema.sql` + `seed.php` sur une base vierge.
  - Documenter la procédure de déploiement local (composer, Docker, permissions).
  - Vérifier les `.htaccess` / racine `public/`.
  - **Critères** : installation propre en < 5 minutes ; données de démo complètes.

#### Tâches Dev B — UX, accessibilité, maquettes et démonstration

- [ ] **B4.1 — Audit UX et accessibilité** *(≈ 6 h)*
  - Contraste AA : 4,5:1 pour le texte normal, 3:1 pour le grand texte et les composants.
  - Navigation clavier complète, focus visible, ordre logique, pas de piège au clavier.
  - Labels de formulaires, messages d'erreur liés (`aria-describedby`), `aria-live` pour les flashs.
  - Zones tactiles ≥ 44 × 44 px ; responsive 360 px, 768 px, 1280 px ; zoom 200 %.
  - `prefers-reduced-motion`, alternatives aux graphiques, textes alternatifs.
  - **Critères** : checklist WCAG 2.2 AA remplie ; corrections appliquées ; captures avant/après.

- [ ] **B4.2 — Audit des états et du retour utilisateur** *(≈ 4 h)*
  - Pour chaque écran : chargement, succès, erreur, vide, désactivé, non autorisé.
  - Messages de succès/erreur clairs, sans détail technique, assez longtemps visibles.
  - Confirmation avant toute action destructive ; bouton désactivé pendant l'envoi.
  - **Critères** : aucun écran sans état vide ; aucune action sans retour ; aucun message technique exposé.

- [ ] **B4.3 — Maquettes finales et captures** *(≈ 5 h)*
  - Finaliser les maquettes hi-fi des écrans clés, version desktop + mobile.
  - Exporter en PDF/PNG dans `docs/maquettes/`.
  - Captures réelles dans `docs/captures/` pour le README.
  - **Critères** : maquettes cohérentes avec l'application ; captures à jour ; lien Figma/Penpot documenté.

- [ ] **B4.4 — Note de recherche design** *(≈ 4 h)*
  - Répondre aux pistes : persona, parcours, menu, cartes, charte graphique, grille/espacement/typographie, contraste, zone tactile, design system, états de composants, outils de maquette, test utilisateur.
  - 3 à 5 lignes par réponse + source fiable.
  - Documenter un mini-test avec 3 personnes (étudiant, responsable, admin) et les ajustements.
  - **Critères** : toutes les pistes design traitées ; sources citées ; retours de test intégrés.

- [ ] **B4.5 — Performance et finition front** *(≈ 4 h)*
  - Vérifier le nombre de requêtes SQL des pages clés ; éliminer les N+1 restants.
  - Vérifier la taille CSS/JS, les images, le chargement des graphiques.
  - Tester sans JavaScript (les parcours critiques doivent rester utilisables).
  - **Critères** : pages < 200 ms en local avec le seed ; aucune erreur console ; dégradation gracieuse.

- [ ] **B4.6 — Script de démonstration et support de présentation** *(≈ 4 h)*
  - `docs/demo.md` : scénario pas à pas, comptes, données à réinitialiser, points à montrer.
  - Support de présentation : architecture, modèle de données, sécurité, 10 besoins, difficultés, pistes d'amélioration.
  - Répétition chronométrée.
  - **Critères** : démo de 10–12 minutes sans blocage ; chaque membre sait présenter l'ensemble.

#### Tâches communes du Sprint 4

- [ ] **J4.1 — Bug bash croisé** : chacun teste les parcours de l'autre avec un œil neuf ; consigner les bugs ; corriger les bloquants.
- [ ] **J4.2 — Démo finale** : base réinitialisée, parcours complet, vérification des livrables, tag `v1.0.0`.
- [ ] **J4.3 — Buffer** : 1 jour pour les imprévus, la soutenance ou les corrections de dernière minute.

**Critère de sortie** : application stable, sécurisée, documentée, démontrable, avec tous les livrables du cahier des charges.

---

## 10. Qualité, Definition of Done et couverture des 10 besoins

### 10.1. Definition of Done (DoD) globale

Une tâche n'est terminée que si :

- [ ] Le code est relu par l'autre membre (PR).
- [ ] La route est protégée côté serveur (auth + permission + propriété).
- [ ] Les données sont validées côté serveur ; les erreurs sont affichées champ par champ ; les valeurs sont conservées.
- [ ] Tous les `POST` ont un jeton CSRF vérifié.
- [ ] Toutes les sorties sont échappées (`e()`), y compris dans les attributs.
- [ ] Les requêtes SQL sont préparées ; aucun SQL dynamique non contrôlé.
- [ ] La page affiche les états : succès, erreur, vide, chargement si pertinent.
- [ ] Les listes ont recherche, filtres, tri et pagination côté serveur, avec état dans l'URL.
- [ ] Les formulaires utilisent PRG et empêchent le double envoi.
- [ ] Les suppressions sont logiques, avec confirmation, corbeille et restauration si applicable.
- [ ] Les notifications et l'audit sont déclenchés si la tâche le prévoit.
- [ ] Les données de démo existent.
- [ ] Les tests pertinents passent.
- [ ] Le responsive 360 px et le clavier fonctionnent.
- [ ] La documentation (`docs/routes.md`, `docs/ui-kit.md`, README) est à jour.

### 10.2. Couverture des 10 besoins fondamentaux

| Besoin | Où c'est démontré | Critère de vérification |
|---|---|---|
| **1. Authentification** | Inscription, connexion, déconnexion, mot de passe oublié, vérification e-mail | Mot de passe haché, session régénérée, limitation des tentatives, erreurs génériques |
| **2. Autorisation** | Rôles, middlewares, `Gate`, propriété des données | URL directe interdite → 403 ; accès à l'ID d'autrui → 403/404 ; rôle non modifiable côté client |
| **3. Navigation** | Menu par rôle, fil d'Ariane, page 404, liens de retour | Chaque écran a une URL ; aucun lien mort ; 404 personnalisée |
| **4. Listes** | Utilisateurs, annonces, événements, salles, créneaux, signalements, demandes, audit | Recherche + filtres + tri + pagination serveur ; filtres conservés au retour |
| **5. Détail** | Annonce, événement, salle, signalement, demande, utilisateur | Données liées, historique, actions selon droits, retour liste, 404 si ID inconnu |
| **6. Formulaire** | Inscription, profil, annonces, événements, salles, créneaux, signalements, demandes, admin | Validation serveur, messages clairs, valeurs conservées, anti-double envoi |
| **7. Suppression** | Annonces, événements, salles, créneaux, signalements, demandes, utilisateurs | Confirmation, suppression logique, corbeille, restauration, données liées conservées |
| **8. Tableau de bord** | 3 dashboards | Indicateurs réels, graphiques adaptés, période, cohérence avec les listes, pas de N+1 |
| **9. Profil et paramètres** | Profil, mot de passe, préférences, paramètres admin | Ancien mot de passe requis, rôle non modifiable, préférences persistées, e-mail vérifié |
| **10. Retour utilisateur** | Flashs, états vides, chargements, erreurs, notifications | Succès/erreur visibles, pas de détail technique, états vides, chargement, `aria-live` |

### 10.3. Tests minimum par module

| Module | Tests obligatoires |
|---|---|
| Auth | Inscription valide/invalide, doublon, connexion, mauvais mot de passe, compte inactif, rate limit, reset token, déconnexion |
| Autorisation | Matrice rôle → route, accès IDOR, 403, rôle forgé côté client |
| Utilisateurs | Liste/filtres/pagination, création/édition, rôle, désactivation, dernier admin, suppression/restauration |
| Annonces | CRUD, brouillon invisible, publication, recherche/filtre/tri/pagination, 404, corbeille |
| Événements | CRUD, dates, capacité, inscription, doublon, complet, désinscription, participants |
| Salles | CRUD, unicité, capacité, salle liée, suppression/restauration |
| Créneaux | CRUD, dates, salle, avertissement de conflit, filtre étudiant |
| Signalements | Création, référence, propriété, transitions, motif, commentaire interne, corbeille |
| Demandes | Création, référence, propriété, transitions, motif, historique, corbeille |
| Notifications | Déclencheurs, lien, marquage lu, badge, préférences |
| Dashboard | Totaux = listes, période, graphiques, fallback, performance |
| Audit | Actions tracées, filtres, lecture seule, admin uniquement |

### 10.4. Checklist sécurité

- [ ] Mots de passe hachés (`password_hash`), jamais affichés ni loggés.
- [ ] Requêtes préparées partout ; aucun `query` avec concaténation.
- [ ] CSRF sur tous les `POST`, y compris suppression, affectation, statut, notifications.
- [ ] XSS : `e()` sur toutes les sorties, y compris titres, attributs, JSON.
- [ ] IDOR : contrôle de propriété sur chaque ressource.
- [ ] Sessions : cookie `HttpOnly`, `SameSite=Lax`, `Secure` en prod, régénération, expiration.
- [ ] Rate limiting connexion et mot de passe oublié.
- [ ] Erreurs génériques côté utilisateur ; logs détaillés côté serveur.
- [ ] En-têtes de sécurité (CSP, X-Frame-Options, nosniff, Referrer-Policy) actifs.
- [ ] Secrets et base SQLite non commités ; `.env`/`config.php` ignorés.
- [ ] Audit des actions sensibles ; pas de données sensibles dans les métadonnées.
- [ ] Suppression logique par défaut ; pas de cascade non maîtrisée.

### 10.5. Checklist accessibilité (WCAG 2.2 AA)

- [ ] Contraste texte ≥ 4,5:1 ; grand texte et composants ≥ 3:1.
- [ ] Zones tactiles ≥ 44 × 44 px.
- [ ] Navigation clavier complète ; focus visible ; pas de piège.
- [ ] Labels explicites ; erreurs liées aux champs ; `aria-live` pour les messages.
- [ ] Structure sémantique : titres hiérarchisés, `nav`, `main`, `table` avec `caption`.
- [ ] Pas d'information par la couleur seule.
- [ ] Textes alternatifs pour les images et graphiques (tableau de données).
- [ ] `prefers-reduced-motion` respecté.
- [ ] Responsive 360/768/1280 px ; zoom 200 % sans perte de contenu.
- [ ] Lien d'évitement vers le contenu principal.

---

## 11. Livrables du cahier des charges

| Livrable | Contenu attendu | Propriétaire | Échéance |
|---|---|---|---|
| **Dépôt Git + README** | Code, historique de commits, README d'installation, comptes de démo, captures | A (technique) + B (captures/UX) | Sprint 4 |
| **Script SQL du schéma** | `database/schema.sql` complet, contraintes, index, clés étrangères | A | Sprint 0 |
| **Jeu de données de démonstration** | `database/seed/*.sql` + `seed.php`, données réalistes et datées relativement | A + B (contenus) | Sprint 3 |
| **Maquettes de l'interface** | Wireframes + hi-fi desktop/mobile, persona, parcours | B | Sprint 0 puis Sprint 4 |
| **Application fonctionnelle** | Tous les modules du périmètre, démontrable | A + B | Sprint 4 |
| **Note de recherche** | Une réponse courte par piste, avec sources | A + B | Sprint 4 |
| **Script de démonstration** | `docs/demo.md`, scénario chronométré | A + B | Sprint 4 |

### 11.1. Contenu minimum du README

- Nom, description, contexte universitaire.
- Stack et prérequis (PHP 8.2+, Composer, extensions).
- Installation : `composer install`, copie de config, création de la base, seed.
- Lancement : `composer start` ou Docker.
- Comptes de démonstration.
- Structure du projet.
- Fonctionnalités par rôle.
- Sécurité et choix techniques.
- Tests : commande et couverture.
- Limites connues et pistes d'amélioration.
- Captures d'écran.
- Crédits et sources.

### 11.2. Note de recherche — répartition des pistes

Fichier : `docs/note-de-recherche.md`. Chaque réponse fait **3 à 5 lignes**, avec **au moins une source fiable** et la date de consultation. On reformule, on ne copie-colle pas.

| # | Piste | Question | Owner |
|---|---|---|---|
| 1 | Authentification | Comment stocker un mot de passe en sécurité ? | A |
| 2 | Authentification | Session ou jeton : quelle différence ? | A |
| 3 | Autorisation | Authentification et autorisation : quelle différence ? | A |
| 4 | Autorisation | Où vérifier les droits ? | A |
| 5 | Navigation | Que désigne une route ? Comment traiter une adresse inexistante ? | B |
| 6 | Listes | Pagination côté client ou côté serveur ? | A |
| 7 | Listes | Comment trier et filtrer sans tout charger ? | A |
| 8 | Détail | En quoi consiste le problème N+1 ? | A |
| 9 | Détail | Comment réagir à un identifiant inexistant ? | A |
| 10 | Formulaire | Où valider les données ? | A |
| 11 | Formulaire | Comment éviter le double envoi ? | A + B |
| 12 | Suppression | Suppression logique ou définitive ? | A |
| 13 | Suppression | Que devient une donnée liée ? | A |
| 14 | Dashboard | Quels indicateurs pour ce métier ? | B |
| 15 | Dashboard | Quel graphique pour quelle donnée ? | B |
| 16 | Profil | Quelles modifications demandent une vérification supplémentaire ? | A |
| 17 | Retour utilisateur | Quels états prévoir pour chaque écran ? | B |
| 18 | Retour utilisateur | Comment présenter une erreur sans détail technique ? | A + B |
| 19 | Design | Que désigne un persona ? Que désigne un parcours utilisateur ? | B |
| 20 | Design | Comment organiser un menu ? Que montre un tri par cartes ? | B |
| 21 | Design | Que contient une charte graphique ? | B |
| 22 | Design | Grille, échelle d'espacement, hiérarchie typographique : quelles pratiques ? | B |
| 23 | Design | Quel contraste minimal recommande-t-on ? Quelle taille pour une zone tactile ? | B |
| 24 | Design | Que désigne un design system ? | B |
| 25 | Design | Quels états faut-il dessiner pour un composant ? | B |
| 26 | Design | Quels outils de maquette existent ? Comment mener un test avec peu d'utilisateurs ? | B |

**Sources de départ conseillées** (à citer précisément, avec URL et date) :

- PHP Manual : `password_hash`, `password_verify`, sessions.
- OWASP Cheat Sheets : Password Storage, Session Management, Authorization, CSRF Prevention, Input Validation.
- MDN Web Docs : cookies, `SameSite`, formulaires, `aria-live`, `fetch`.
- FlightPHP Documentation : routing, views, sessions, error handling.
- SQLite Documentation : `PRAGMA foreign_keys`, WAL, indexes, `EXPLAIN QUERY PLAN`.
- W3C WCAG 2.2 : contraste (1.4.3), focus (2.4.7), taille des cibles (2.5.8), erreurs (3.3.1).
- Nielsen Norman Group : personas, empty states, form design, dashboard design, chart selection.
- Material Design 3 / Apple Human Interface Guidelines : espacement, touch targets, états.
- Refactoring UI : hiérarchie, espacement, couleurs.
- Data-to-Viz ou NNG : choix du type de graphique.
- PHPUnit Documentation, GitHub Actions Documentation.

### 11.3. Plan de démonstration (10–12 minutes)

1. **Préparation** : base réinitialisée, comptes de démo prêts, serveur lancé.
2. **Visiteur** : accueil, annonces publiées, événements, salles, URL inconnue → 404.
3. **Inscription** : créer un étudiant, montrer la validation (mot de passe faible, doublon), vérifier l'e-mail via le lien simulé, se connecter.
4. **Étudiant** : dashboard, consulter une annonce, s'inscrire à un événement, créer un signalement, créer une demande, voir ses notifications.
5. **Responsable** : publier une annonce, traiter le signalement (affectation, commentaire, résolution), traiter la demande (revue, acceptation/refus avec motif), créer un événement, une salle, un créneau.
6. **Notifications** : vérifier que l'étudiant a reçu les notifications et que le badge est à jour.
7. **Admin** : gérer un utilisateur, changer un rôle, désactiver/réactiver, consulter le journal d'audit, les paramètres et les statistiques.
8. **Sécurité** : tentative d'accès étudiant à `/admin/utilisateurs` → 403 ; tentative d'accès au signalement d'un autre étudiant → 403/404 ; suppression avec confirmation puis restauration.
9. **Tableau de bord** : montrer que les chiffres correspondent aux listes filtrées.
10. **Conclusion** : architecture, 10 besoins, difficultés, améliorations.

**À ne pas oublier** : le cahier des charges demande explicitement de démontrer « s'inscrire, créer un client et une commande, filtrer une liste, tenter une action interdite, supprimer avec confirmation, consulter le tableau de bord ». Dans CampusFlow : s'inscrire, créer un **compte étudiant** et une **demande**, filtrer une liste, tenter une action interdite, supprimer une annonce avec confirmation, consulter le dashboard.

---

## 12. Planning indicatif, risques et décisions

### 12.1. Planning

| Semaine | Sprint | Focus | Sortie attendue |
|---|---|---|---|
| Semaine 1 | Sprint 0 | Socle, schéma, design system, contrats | Application qui démarre, UI kit, base seedée |
| Semaine 2 | Sprint 1 | Auth, comptes, profil, annonces, salles | Parcours auth + annonces + salles |
| Semaine 3 | Sprint 2 | Événements, planning, signalements | Circuit événement + signalement |
| Semaine 4 | Sprint 3 | Demandes, dashboards, notifications, audit | Application complète |
| Semaine 5 | Sprint 4 | Sécurité, tests, docs, maquettes, démo | Livrables + soutenance |

Si la date de remise est plus proche, fusionner Sprint 3 et Sprint 4 et couper les bonus du niveau 3. Ne jamais couper : auth, autorisation, validation, listes, détails, formulaires, suppression, dashboard, profil, retours utilisateur.

### 12.2. Rééquilibrage

Les estimations sont indicatives. À la fin de chaque sprint :

- Si A est en retard, B prend une tâche isolée de A (ex. salles, annonces) **avec transfert officiel de propriété** dans ce document.
- Si B est en retard, A prend les paramètres admin ou l'audit.
- On ne prend jamais une tâche qui touche les fichiers de l'autre sans accord.
- On privilégie une fonctionnalité terminée à deux fonctionnalités à moitié faites.

### 12.3. Risques et parades

| Risque | Impact | Parade |
|---|---|---|
| Périmètre trop large | Retard, fonctionnalités incomplètes | Prioriser niveau 1 + 2, couper les bonus, livrer par tranches verticales |
| Conflits Git sur les fichiers partagés | Perte de temps, régressions | Contrats figés, propriété des fichiers, petites PR, rebase quotidien |
| Schéma qui change tard | Modules bloqués | Figer le schéma fin Sprint 0 ; migrations annoncées |
| E-mail non disponible | Mot de passe oublié impossible à démontrer | `MailService` qui écrit dans `app/log/mail.log` ; lien affiché en dev ; Mailpit en bonus |
| SQLite et concurrence | Blocages en démo | WAL, `busy_timeout`, pas de transactions longues |
| Graphiques et CSP | Graphiques cassés | Chart.js local, données JSON, `charts.js` externe, fallback tableau |
| Failles d'autorisation | Note compromise | Tests de matrice, contrôle serveur, revue croisée, checklist OWASP |
| Données de démo incohérentes | Dashboards faux | Seeds datés relativement, vérification des totaux, reset avant démo |
| Manque de temps pour les maquettes | Livrable incomplet | Produire les wireframes dès le Sprint 0, les raffiner ensuite |
| Un membre absent | Blocage | Contrats et documentation à jour, code lisible, transfert de tâche |

### 12.4. Décisions à confirmer avec l'enseignant

- Le contexte CampusFlow est-il accepté comme adaptation de « clients/produits/commandes » ?
- L'envoi d'e-mail peut-il être simulé (log) ou faut-il un vrai SMTP ?
- Les visiteurs peuvent-ils consulter les annonces/événements/salles sans compte ? (Choix proposé : oui.)
- Les responsables ont-ils tous les droits de gestion, ou faut-il des permissions par module ?
- Le niveau 3 (corbeille, audit, mot de passe oublié) est-il obligatoire ou bonus ?
- Faut-il une API JSON en plus des vues serveur ? (Choix proposé : non, sauf pour les graphiques.)
- Faut-il des pièces jointes aux demandes/signalements ? (Choix proposé : bonus.)

---

## 13. Annexes

### 13.1. Template d'issue GitHub

```markdown
## [ID] Titre de la tâche

**Owner** : A ou B
**Sprint** : 0/1/2/3/4
**Estimation** : X h
**Dépend de** : #issue ou aucune

### Objectif
...

### Routes / écrans
- ...

### Tables / données
- ...

### Fichiers à créer / modifier
- ...

### Règles métier et validation
- ...

### Critères d'acceptation
- [ ] ...
- [ ] ...

### Tests
- [ ] ...

### Notes
...
```

### 13.2. Commandes utiles

```bash
# Installation
composer install

# Configuration locale
cp app/config/config_sample.php app/config/config.php

# Base de données
php database/reset.php
php database/seed.php

# Lancement
composer start
# ou
docker compose up -d

# Tests
vendor/bin/phpunit

# Vérification syntaxe PHP
find app public database -name '*.php' -print0 | xargs -0 -n1 php -l
```

### 13.3. Comptes de démonstration

| Rôle | E-mail | Mot de passe | Usage |
|---|---|---|---|
| Admin | `admin@campusflow.test` | `Admin123!` | Gestion des comptes, audit, paramètres |
| Responsable | `responsable@campusflow.test` | `Responsable123!` | Annonces, événements, salles, planning, support |
| Étudiant 1 | `etudiant1@campusflow.test` | `Etudiant123!` | Parcours étudiant complet |
| Étudiant 2 | `etudiant2@campusflow.test` | `Etudiant123!` | Tests d'accès croisé / IDOR |
| Inactif | `inactif@campusflow.test` | `Etudiant123!` | Test de connexion refusée |

> Ces comptes sont uniquement pour la démonstration. Ne jamais les utiliser en production.

### 13.4. Checklist finale avant remise

- [ ] `composer install` fonctionne sur une machine vierge.
- [ ] `php database/reset.php && php database/seed.php` fonctionne.
- [ ] L'application démarre et la page d'accueil s'affiche.
- [ ] Les 5 comptes de démo fonctionnent.
- [ ] Les 3 rôles ont des menus et des droits corrects.
- [ ] Toutes les routes sensibles renvoient 403 pour un rôle non autorisé.
- [ ] Les listes ont recherche, filtres, tri, pagination et état vide.
- [ ] Les détails gèrent les identifiants inexistants (404).
- [ ] Les formulaires sont validés côté serveur et conservent les valeurs.
- [ ] Les suppressions demandent confirmation et sont restaurables.
- [ ] Les dashboards affichent des données réelles et cohérentes.
- [ ] Les notifications fonctionnent et le badge se met à jour.
- [ ] Le journal d'audit est consultable par l'admin.
- [ ] Le profil et le mot de passe sont modifiables en sécurité.
- [ ] Les pages 403/404/500 sont propres.
- [ ] Le responsive 360/768/1280 est vérifié.
- [ ] L'accessibilité de base est vérifiée (contraste, clavier, labels).
- [ ] Les tests passent ; la CI est verte si activée.
- [ ] Le README est à jour avec captures et comptes.
- [ ] `schema.sql` et les seeds sont à jour.
- [ ] Les maquettes sont exportées dans `docs/maquettes/`.
- [ ] La note de recherche couvre toutes les pistes avec sources.
- [ ] Le script de démo est prêt et répété.
- [ ] Aucun secret, aucune base SQLite, aucun log n'est commité.
- [ ] Le tag `v1.0.0` est créé.

### 13.5. Ordre de coupe en cas de retard

1. Liste d'attente des événements.
2. Export CSV des participants.
3. Pièces jointes aux demandes/signalements.
4. Édition dynamique des permissions.
5. Recherche globale.
6. Thème sombre.
7. Vérification d'e-mail avancée / changement d'e-mail.
8. Graphiques avancés (garder un graphique par dashboard).

**Ne jamais couper** : authentification, autorisation, validation, CRUD principal, listes/détails, suppression/restauration, dashboards de base, profil, notifications, README, seeds, démo.

---

## 14. Résumé en une page

- **A** possède : socle, base, sécurité, auth, utilisateurs, profil, notifications, signalements, demandes, audit.
- **B** possède : design system, layout, navigation, annonces, événements, salles, planning, dashboards, paramètres, maquettes.
- **Contrats figés fin Sprint 0** : schéma SQL, services/helpers, layout, CSS/JS séparés, routes séparées, seeds séparés.
- **5 sprints** : socle → auth/annonces/salles → événements/planning/signalements → demandes/dashboards/audit → qualité/livrables/démo.
- **Règle d'or** : chacun travaille dans ses fichiers, l'autre relit, et tout changement de contrat est écrit.
- **Objectif final** : une application CampusFlow fonctionnelle, sécurisée, cohérente, démontrable, qui couvre les 10 besoins fondamentaux et tous les livrables du cahier des charges.
