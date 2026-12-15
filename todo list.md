# TODO — Adapter CampusFlow au cahier des charges « commandes »

## Objectif

Faire évoluer CampusFlow sans repartir de zéro : un étudiant devient le client, le catalogue représente les services du campus et une demande de service devient une commande. Les annonces, événements, emplois du temps, salles et notifications restent en place comme modules complémentaires.

Le cahier demande des commandes et des lignes de commande, mais ne demande pas de paiement en ligne. Les frais peuvent être à zéro pour un service gratuit ; ne pas ajouter de paiement réel sans validation de l'enseignant.

## Correspondance avec CampusFlow

| Entité du cahier | Correspondance proposée |
|---|---|
| User | `users` existante : authentification et rôles |
| Customer | Étudiant lié à son compte `users` ; créer un profil `clients` avec `user_id` unique seulement si une entité/table Client distincte est exigée |
| Category | Nouvelle table de catégories de services, par exemple `categories_services` |
| Product | Service demandé dans le catalogue, par exemple `services` ; expliquer dans la documentation que cela correspond à Product |
| Order | Table `demandes` existante, à faire évoluer en commande de services plutôt que de créer un second workflow concurrent |
| OrderLine | Nouvelle table `lignes_demande`, pour associer plusieurs services à une demande |
| AuditLog (avancé) | `journaux` existante, à réutiliser pour tracer les actions importantes |

> À valider ensemble avant de coder : le nom français des tables est-il accepté si leur rôle dans le modèle correspond bien aux entités du cahier ? Si les noms exacts sont imposés, décider d'une migration de `demandes` vers `commandes` avant de commencer.

## Rôles retenus

| Rôle du cahier | Rôle CampusFlow | Droits à appliquer côté serveur |
|---|---|---|
| Visiteur | Non connecté | Voir les pages publiques et les services publiés, sans créer de commande |
| Utilisateur | Étudiant | Consulter le catalogue, passer des commandes et consulter les siennes uniquement |
| Gestionnaire | Responsable | Gérer les services autorisés et traiter les commandes |
| Administrateur | Admin | Gérer les comptes, les rôles et les paramètres ; superviser le catalogue et les commandes |

---

## Sprint 0 — Cadrage commun et contrat de données

**À faire ensemble — prérequis des autres sprints**

- [ ] Relire le cahier et confirmer que « commande de services universitaires » est une adaptation acceptable du contexte commercial.
- [ ] Confirmer que le projet ne traite pas de paiement en ligne ; décider si les services ont des frais, et documenter la devise si oui.
- [ ] Choisir les noms finaux : conserver `demandes` comme commandes ou la migrer vers `commandes`.
- [ ] Décider si `users` suffit pour représenter le client ou si une table `clients` liée 1:1 est nécessaire pour le rendu.
- [ ] Dessiner le modèle relationnel : client/étudiant → commandes → lignes → services → catégories.
- [ ] Définir les statuts et transitions : brouillon, en attente, en cours, terminée/acceptée, annulée/refusée.
- [ ] Définir les champs requis, contraintes et règles de suppression des données liées.
- [ ] Répartir les fichiers et les routes entre les développeurs, puis convenir des noms de champs avant l'intégration.

**Résultat attendu :** un modèle de données validé et une courte matrice des permissions, pour éviter de développer deux versions incompatibles.

---

## Sprint 1 — Schéma, migration et catalogue de services

### Développeur 1 — Données et modèles

- [ ] Ajouter une migration SQLite incrémentale : ne pas effacer la base de développement ni les tables existantes.
- [ ] Ajouter les catégories de services : nom requis, description facultative, statut actif/inactif.
- [ ] Ajouter le catalogue de services : catégorie, nom, description, frais éventuels, statut actif/inactif.
- [ ] Ajouter les contraintes : clés étrangères, nom requis, frais non négatifs et index utiles.
- [ ] Relier les clients aux comptes étudiants sans recopier les mots de passe ni les données d'authentification.
- [ ] Mettre à jour `schema.sql`, `seed.sql` et le script d'initialisation pour une base neuve.
- [ ] Ajouter quelques catégories et services de démonstration (attestation, certificat, changement de groupe, autre).

### Développeur 2 — Catalogue et interface

- [ ] Définir les écrans du catalogue : liste, détail et formulaire de création/modification réservé aux rôles autorisés.
- [ ] Ajouter les routes et vues du catalogue selon les conventions FlightPHP déjà utilisées.
- [ ] Ajouter recherche, filtre par catégorie/statut, tri et pagination côté serveur.
- [ ] Ajouter les états vides, retours de succès/erreur et confirmations de suppression.
- [ ] Prévoir l'affichage mobile et des libellés accessibles.

### Ensemble — intégration

- [ ] Vérifier qu'un étudiant peut consulter un service actif, mais ne peut pas modifier le catalogue.
- [ ] Vérifier qu'un service désactivé n'est plus commandable, tout en restant visible dans l'historique des anciennes commandes.

---

## Sprint 2 — Commandes et lignes de commande

### Développeur 1 — Modèle et règles métier

- [ ] Faire évoluer `demandes` en commande de services, ou effectuer la migration convenue vers `commandes`.
- [ ] Ajouter les lignes : commande, service, quantité, frais unitaire enregistré au moment de la commande.
- [ ] Vérifier les contraintes : quantité strictement positive, service existant, commande liée au bon étudiant.
- [ ] Calculer le total à partir des lignes (`quantité × frais unitaire`) ; ne jamais faire confiance à un total envoyé par le navigateur.
- [ ] Enregistrer la création de commande et de toutes ses lignes dans une transaction SQLite.
- [ ] Ajouter les méthodes de liste, détail, création, modification et annulation nécessaires ; conserver les requêtes préparées.
- [ ] Valider les données côté serveur dans une logique réutilisable par le formulaire et les futurs appels API éventuels.

### Développeur 2 — Parcours étudiant et responsable

- [ ] Créer le formulaire étudiant permettant de choisir un ou plusieurs services et leurs quantités.
- [ ] Créer la liste des commandes de l'étudiant connecté ; aucune commande d'un autre étudiant ne doit apparaître.
- [ ] Créer le détail d'une commande avec client, lignes, services, quantités, frais enregistrés, total, statut et historique.
- [ ] Créer la liste responsable de toutes les commandes avec recherche, filtres, tri et pagination.
- [ ] Ajouter messages de validation par champ et conserver les saisies si le formulaire échoue.

### Ensemble — tests d'isolation

- [ ] Tester qu'un étudiant ne peut ni consulter ni modifier une commande appartenant à un autre.
- [ ] Tester une commande avec au moins deux lignes et vérifier le calcul du total.
- [ ] Vérifier qu'une modification ultérieure du tarif du service ne modifie pas le prix déjà enregistré dans la ligne.

---

## Sprint 3 — Traitement, permissions, historique et tableau de bord

### Développeur 1 — Traitement métier

- [ ] Ajouter les actions du responsable : prendre en charge, passer en cours, terminer/valider, refuser ou annuler selon les statuts retenus.
- [ ] Refuser les transitions de statut invalides côté serveur.
- [ ] Enregistrer chaque changement important dans `historique` ou `journaux`, avec auteur, date, ancien/nouveau statut et commentaire si nécessaire.
- [ ] Envoyer une notification à l'étudiant lors d'un changement important de sa commande.
- [ ] Appliquer la suppression logique et la restauration aux éléments qui doivent rester traçables.
- [ ] Empêcher la suppression d'un service encore référencé par des commandes ; proposer plutôt sa désactivation.

### Développeur 2 — Administration et tableaux de bord

- [ ] Ajouter les actions d'administration nécessaires au catalogue et à la supervision des commandes.
- [ ] Ajouter des indicateurs réels : commandes en attente/en cours/terminées, volume par période et services les plus demandés.
- [ ] Vérifier que les filtres du tableau de bord et des listes portent sur les mêmes données.
- [ ] Harmoniser les boutons, badges de statut, confirmations, états vides et retours utilisateur avec le design existant.

### Ensemble — permissions et parcours

- [ ] Vérifier chaque rôle : visiteur, étudiant, responsable et administrateur.
- [ ] Vérifier que masquer un bouton ne remplace jamais le contrôle d'accès côté serveur.
- [ ] Tester le parcours complet : consulter le catalogue → commander plusieurs services → traitement responsable → notification étudiant.

---

## Sprint 4 — Vérification, documentation et livraison

### Développeur 1 — Vérifications techniques

- [ ] Tester une création, modification, validation invalide et suppression/restauration de service.
- [ ] Tester une commande vide, quantité invalide, service désactivé, identifiant inexistant et tentative d'accès à la commande d'un autre.
- [ ] Vérifier l'intégrité SQLite et les clés étrangères après suppression/restauration.
- [ ] Vérifier que les listes volumineuses restent paginées et que les requêtes sont préparées.

### Développeur 2 — Démonstration et documentation

- [ ] Mettre à jour le README avec le nouveau périmètre, le modèle client/services/commandes et les comptes de démonstration.
- [ ] Ajouter le schéma relationnel et les règles de rôles au dépôt.
- [ ] Préparer le scénario de démonstration demandé par le cahier.
- [ ] Rassembler une source fiable par piste de recherche et compléter la note de recherche.
- [ ] Documenter les limites : pas de paiement en ligne si celui-ci n'est pas implémenté.

### Ensemble — recette finale

- [ ] Recréer une base de test depuis zéro et vérifier les données de démonstration.
- [ ] Parcourir le scénario avec les deux membres du binôme ; chacun doit pouvoir expliquer le modèle et les permissions.
- [ ] Vérifier les pages aux formats desktop et mobile, au clavier et avec les états vides/erreurs.
- [ ] Relire les commits et confirmer qu'aucune donnée de configuration sensible n'est versionnée.
- [ ] Faire une sauvegarde de la base locale avant toute opération de réinitialisation.

---

## Définition de « terminé »

Une tâche est terminée quand le code est intégré, les permissions sont contrôlées côté serveur, les données sont validées, le cas nominal et au moins un cas d'erreur ont été testés, et la documentation utile est mise à jour.

## Hors périmètre pour garder le projet maîtrisable

- Paiement en ligne ou stockage de données bancaires.
- Stock physique et gestion d'inventaire, sauf demande explicite de l'enseignant.
- Réécriture des modules CampusFlow déjà fonctionnels.
- Ajout d'une API REST versionnée : à traiter séparément si le TP Webservice est également demandé.
