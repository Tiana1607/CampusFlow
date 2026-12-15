# TODO — Adapter CampusFlow au cahier des charges « commandes »

## Objectif

Faire évoluer CampusFlow sans repartir de zéro : un étudiant devient le client, le catalogue représente les services payants du campus, une inscription à un événement peut devenir un billet, et une demande d'achat devient une commande. Les annonces, emplois du temps, salles et notifications restent en place comme modules complémentaires.

La vente reste volontairement simple : paiement en espèces au guichet, puis confirmation manuelle par un responsable. Il n'y a ni portefeuille, ni solde utilisateur, ni passerelle bancaire. Les montants sont en Ariary (MGA) ; les tarifs du jeu de démonstration sont fictifs et à valider par l'établissement.

## Correspondance avec CampusFlow

| Entité du cahier | Correspondance proposée |
|---|---|
| User | `users` existante : authentification et rôles |
| Customer | Étudiant ayant un compte `users` ; `commandes.etudiant_id` le relie sans recopier ses données d'authentification |
| Category | Nouvelle table `categories_services` pour les catégories de produits |
| Product | Élément vendable du catalogue dans `produits` : service du campus ou billet lié à un événement |
| Order | Nouvelle table `commandes`, séparée de `demandes` qui garde son sens de démarche administrative |
| OrderLine | Nouvelle table `lignes_commande`, pour associer plusieurs services et/ou billets à une commande |
| AuditLog (avancé) | `journaux` existante, à réutiliser pour tracer les actions importantes |

> Les tables `commandes` et `lignes_commande` sont distinctes des demandes administratives. Un billet est lié à un événement et sa vente confirmée crée une inscription ; `inscriptions` reste la source de vérité pour le nombre de places prises.

## Rôles retenus

| Rôle du cahier | Rôle CampusFlow | Droits à appliquer côté serveur |
|---|---|---|
| Visiteur | Non connecté | Voir les pages publiques et les services publiés, sans créer de commande |
| Utilisateur | Étudiant | Consulter le catalogue, acheter des services/billets et consulter ses commandes et billets uniquement |
| Gestionnaire | Responsable | Gérer les services autorisés, confirmer les paiements reçus et traiter les commandes |
| Administrateur | Admin | Gérer les comptes, les rôles et les paramètres ; superviser le catalogue, les billets et les commandes |

---

## Sprint 0 — Cadrage commun et contrat de données

**À faire ensemble — prérequis des autres sprints**

- [x] Relire le cahier et confirmer que « commande de services universitaires » est une adaptation acceptable du contexte commercial.
- [x] Confirmer le périmètre : vente de billets d'événement et frais sur les services, sans portefeuille utilisateur.
- [x] Choisir le mode de paiement : paiement en espèces au guichet, confirmé manuellement par un responsable.
- [x] Séparer le statut de la commande du statut du paiement ; le paiement passe de `a_payer` à `paye` après confirmation.
- [x] Réserver la place seulement à la confirmation du paiement ; vérifier la capacité dans une transaction.
- [x] Limiter la billetterie à un billet par étudiant et par événement ; l'étudiant est le participant.
- [x] Relier le billet payé à `inscriptions`, qui reste la seule source du nombre de places occupées.
- [x] Utiliser des montants entiers en Ariary (MGA) et conserver le prix unitaire payé sur chaque ligne.
- [x] Créer `commandes` sans modifier la table `demandes` administrative.
- [x] Utiliser le compte étudiant existant comme client, sans dupliquer les informations de compte.
- [x] Dessiner le modèle relationnel : étudiant → commandes → lignes → services/billets → catégories, avec lien billet-événement.
- [x] Définir les statuts et transitions de commande et de paiement séparément.
- [x] Définir les champs requis, contraintes et règles de suppression des données liées.
- [ ] Répartir les fichiers et les routes entre les développeurs, puis convenir des noms de champs avant l'intégration.

**Résultat obtenu :** modèle de données et rôles visés documentés. Le paiement se fait au guichet en espèces ; un responsable le confirme dans l'application, sans portefeuille ni passerelle.

---

## Sprint 1 — Schéma, migration et catalogue de services

### Développeur 1 — Données et modèles

- [x] Ajouter une migration SQLite incrémentale : ne pas effacer la base de développement ni les tables existantes.
- [x] Ajouter les catégories : nom requis, description facultative, statut actif/inactif.
- [x] Ajouter le catalogue des articles vendables : catégorie, nom, description, type (service ou billet), prix non négatif et statut actif/inactif.
- [x] Lier les produits de type billet à un événement et prévoir les données nécessaires pour afficher le billet acheté.
- [x] Ajouter les champs nécessaires au paiement simplifié : mode choisi, statut de paiement, date et responsable ayant confirmé ; ne stocker aucune donnée bancaire.
- [x] Ajouter les contraintes : clés étrangères, nom requis, prix non négatif, quantité positive et index utiles.
- [x] Relier les commandes aux comptes étudiants sans recopier les mots de passe ni les données d'authentification.
- [x] Prévoir le lien entre billet vendu, commande et inscription à l'événement ; garder une seule source fiable pour la capacité restante.
- [x] Mettre à jour `schema.sql`, `seed.sql` et le script d'initialisation pour une base neuve.
- [x] Ajouter quelques catégories, services payants/gratuits et événements avec billets de démonstration.

### Développeur 2 — Catalogue et interface

- [x] Définir les écrans du catalogue : liste, détail et formulaire de création/modification réservé aux rôles autorisés ; distinguer clairement services et billets.
- [x] Ajouter les routes et vues du catalogue selon les conventions FlightPHP déjà utilisées.
- [x] Ajouter recherche, filtre par catégorie/statut, tri et pagination côté serveur.
- [x] Ajouter les états vides, retours de succès/erreur et confirmations de suppression.
- [x] Prévoir l'affichage mobile et des libellés accessibles.

### Ensemble — intégration

- [x] Vérifier qu'un étudiant peut consulter les articles actifs, mais ne peut pas modifier le catalogue.
- [x] Vérifier qu'un article désactivé n'est plus achetable, tout en restant visible dans l'historique des commandes.
- [x] Vérifier qu'un billet est lié à un événement existant et que sa capacité correspond à celle de l'événement.

---

## Sprint 2 — Commandes et lignes de commande

### Développeur 1 — Modèle et règles métier

- [x] Ajouter les opérations métier aux nouvelles tables `commandes` et `lignes_commande`, sans modifier `demandes`.
- [x] Ajouter les lignes : commande, produit, quantité, prix unitaire enregistré au moment de la commande.
- [x] Vérifier les contraintes : quantité strictement positive, produit achetable, commande liée au bon étudiant.
- [x] Calculer le total à partir des lignes (`quantité × prix unitaire`) ; ne jamais faire confiance à un total envoyé par le navigateur.
- [x] Enregistrer la création de commande et de toutes ses lignes dans une transaction SQLite.
- [x] Enregistrer le mode et le statut du paiement ; faire confirmer le paiement par le rôle autorisé, sans portefeuille ni transaction en ligne.
- [x] Appliquer les règles convenues pour réserver/libérer la capacité et éviter les ventes au-delà du nombre de places.
- [x] Après confirmation, permettre à l'étudiant de consulter un billet ou justificatif simple avec la référence de commande et les informations de l'événement.
- [ ] Ajouter les méthodes de liste, détail, création, modification et annulation nécessaires ; conserver les requêtes préparées.
- [ ] Valider les données côté serveur dans une logique réutilisable par le formulaire et les appels JSON éventuels.

### Développeur 2 — Parcours étudiant et responsable

- [x] Créer le parcours étudiant pour commander un ou plusieurs services et/ou billets, selon les règles de quantité décidées.
- [x] Afficher clairement les frais, le total et les étapes du paiement avant la confirmation de la commande.
- [x] Créer la liste des commandes et billets de l'étudiant connecté ; aucune commande d'un autre étudiant ne doit apparaître.
- [x] Créer le détail d'une commande avec client, lignes, services/billets, quantités, prix enregistrés, total, paiement, statut et historique.
- [x] Créer la liste responsable de toutes les commandes avec recherche, filtres, tri et pagination.
- [x] Ajouter l'action permettant au responsable de confirmer un paiement reçu et afficher qui l'a confirmé.
- [x] Ajouter messages de validation par champ et conserver les saisies si le formulaire échoue.

### Ensemble — tests d'isolation

- [x] Tester qu'un étudiant ne peut ni consulter ni modifier une commande appartenant à un autre.
- [x] Tester une commande avec au moins deux lignes et vérifier le calcul du total.
- [x] Vérifier qu'une modification ultérieure du tarif ne modifie pas le prix déjà enregistré dans la ligne.
- [x] Tester le cycle de paiement simplifié : commande non payée, confirmation par le rôle autorisé, billet disponible après confirmation.
- [x] Tester que la capacité d'un événement ne peut pas être dépassée, y compris si deux commandes sont confirmées presque en même temps.

---

## Sprint 3 — Traitement, permissions, historique et tableau de bord

### Développeur 1 — Traitement métier

- [x] Ajouter les actions du responsable : confirmer le paiement reçu, prendre en charge, terminer/valider, refuser ou annuler selon les statuts retenus.
- [x] Refuser les transitions de statut invalides côté serveur.
- [x] Définir et tester ce qui arrive à un paiement déjà confirmé lorsqu'une commande ou un billet est annulé ; ne pas présenter un remboursement comme automatique s'il est manuel.
- [x] Enregistrer chaque changement important dans `historique` ou `journaux`, avec auteur, date, ancien/nouveau statut et commentaire si nécessaire.
- [x] Envoyer une notification à l'étudiant lors d'un changement important de sa commande.
- [x] Appliquer la suppression logique et la restauration aux éléments qui doivent rester traçables.
- [x] Empêcher la suppression d'un service encore référencé par des commandes ; proposer plutôt sa désactivation.

### Développeur 2 — Administration et tableaux de bord

- [x] Ajouter les actions d'administration nécessaires au catalogue et à la supervision des commandes.
- [x] Ajouter des indicateurs réels : commandes à payer/payées/en cours/terminées, recettes enregistrées par période et services/billets les plus demandés.
- [x] Définir clairement si les indicateurs financiers représentent les paiements confirmés, et exclure les commandes annulées ou non payées.
- [x] Vérifier que les filtres du tableau de bord et des listes portent sur les mêmes données.
- [x] Harmoniser les boutons, badges de statut, confirmations, états vides et retours utilisateur avec le design existant.

### Ensemble — permissions et parcours

- [ ] Vérifier chaque rôle : visiteur, étudiant, responsable et administrateur.
- [ ] Vérifier que masquer un bouton ne remplace jamais le contrôle d'accès côté serveur.
- [ ] Tester le parcours complet : consulter le catalogue → commander plusieurs services → traitement responsable → notification étudiant.

---

## Sprint 4 — Vérification, documentation et livraison

### Développeur 1 — Vérifications techniques

- [ ] Tester une création, modification, validation invalide et suppression/restauration de service.
- [ ] Tester une commande vide, quantité invalide, article désactivé, identifiant inexistant et tentative d'accès à la commande d'un autre.
- [ ] Tester une confirmation de paiement par un étudiant non autorisé, un double clic de confirmation et l'annulation d'une commande déjà payée.
- [ ] Vérifier que les reçus/billets ne sont pas accessibles par devinette d'identifiant par un autre utilisateur.
- [ ] Vérifier l'intégrité SQLite et les clés étrangères après suppression/restauration.
- [ ] Vérifier que les listes volumineuses restent paginées et que les requêtes sont préparées.

### Développeur 2 — Démonstration et documentation

- [ ] Mettre à jour le README avec le nouveau périmètre, le modèle client/services/commandes et les comptes de démonstration.
- [ ] Ajouter le schéma relationnel et les règles de rôles au dépôt.
- [ ] Préparer le scénario de démonstration demandé par le cahier, avec achat d'un service et d'un billet.
- [ ] Rassembler une source fiable par piste de recherche et compléter la note de recherche.
- [ ] Documenter le mode de paiement retenu, le rôle qui confirme le paiement et les limites : aucun portefeuille ni paiement en ligne.

### Ensemble — recette finale

- [ ] Recréer une base de test depuis zéro et vérifier les données de démonstration.
- [ ] Parcourir le scénario avec les deux membres du binôme ; chacun doit pouvoir expliquer le modèle, les permissions et le cycle de paiement.
- [ ] Vérifier les pages aux formats desktop et mobile, au clavier et avec les états vides/erreurs.
- [ ] Relire les commits et confirmer qu'aucune donnée de configuration sensible n'est versionnée.
- [ ] Faire une sauvegarde de la base locale avant toute opération de réinitialisation.

---

## Définition de « terminé »

Une tâche est terminée quand le code est intégré, les permissions sont contrôlées côté serveur, les données sont validées, le cas nominal et au moins un cas d'erreur ont été testés, et la documentation utile est mise à jour.

## Hors périmètre pour garder le projet maîtrisable

- Portefeuille utilisateur, solde prépayé, passerelle bancaire et stockage de données de carte.
- Stock physique et gestion d'inventaire, sauf demande explicite de l'enseignant.
- Réécriture des modules CampusFlow déjà fonctionnels.
- Ajout d'une API REST versionnée : à traiter séparément si le TP Webservice est également demandé.
