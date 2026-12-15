# TODO — Adapter CampusFlow au cahier des charges « commandes »

## Objectif

Faire évoluer CampusFlow sans repartir de zéro : un étudiant devient le client, le catalogue représente les services payants du campus, une inscription à un événement peut devenir un billet, et une demande d'achat devient une commande. Les annonces, emplois du temps, salles et notifications restent en place comme modules complémentaires.

La vente reste volontairement simple : pas de portefeuille, pas de solde utilisateur et pas de passerelle bancaire. Le mode précis sera choisi au Sprint 0 ; proposition de départ : paiement hors application, puis confirmation manuelle par un responsable. Les services gratuits peuvent garder un prix de zéro.

## Correspondance avec CampusFlow

| Entité du cahier | Correspondance proposée |
|---|---|
| User | `users` existante : authentification et rôles |
| Customer | Étudiant lié à son compte `users` ; créer un profil `clients` avec `user_id` unique seulement si une entité/table Client distincte est exigée |
| Category | Nouvelle table de catégories de services, par exemple `categories_services` |
| Product | Élément vendable du catalogue : service du campus ou billet lié à un événement ; expliquer cette adaptation dans la documentation |
| Order | Table `demandes` existante, à faire évoluer en commande de services/billets plutôt que de créer un second workflow concurrent |
| OrderLine | Nouvelle table `lignes_demande`, pour associer plusieurs services et/ou billets à une commande |
| AuditLog (avancé) | `journaux` existante, à réutiliser pour tracer les actions importantes |

> À valider ensemble avant de coder : le nom français des tables est-il accepté si leur rôle dans le modèle correspond bien aux entités du cahier ? Si les noms exacts sont imposés, décider d'une migration de `demandes` vers `commandes` avant de commencer. Il faut aussi relier les billets à `evenements` et décider comment garder `inscriptions` cohérente avec les ventes.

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

- [ ] Relire le cahier et confirmer que « commande de services universitaires » est une adaptation acceptable du contexte commercial.
- [x] Confirmer le périmètre : vente de billets d'événement et frais sur les services, sans portefeuille utilisateur.
- [ ] Choisir le mode de paiement simplifié (proposition : paiement hors application, par exemple au guichet, puis confirmation manuelle par un responsable).
- [ ] Définir les statuts de paiement (par exemple à payer, à confirmer, payé, remboursé/annulé) et qui peut les modifier.
- [ ] Définir quand une place est réservée : à la création de commande ou seulement après confirmation du paiement ; décider du délai d'expiration des commandes non payées.
- [ ] Décider si un étudiant peut acheter plusieurs billets pour un même événement ou seulement le sien ; préciser si les participants doivent avoir chacun un compte.
- [ ] Décider comment l'achat d'un billet met à jour `inscriptions` et le calcul des places restantes, sans compter deux fois une réservation.
- [ ] Définir la devise et la règle d'arrondi ; stocker les frais unitaires dans la ligne au moment de la commande.
- [ ] Choisir les noms finaux : conserver `demandes` comme commandes ou la migrer vers `commandes`.
- [ ] Décider si `users` suffit pour représenter le client ou si une table `clients` liée 1:1 est nécessaire pour le rendu.
- [ ] Dessiner le modèle relationnel : client/étudiant → commandes → lignes → services/billets → catégories, avec lien billet-événement.
- [ ] Définir les statuts et transitions de commande et de paiement séparément.
- [ ] Définir les champs requis, contraintes et règles de suppression des données liées.
- [ ] Répartir les fichiers et les routes entre les développeurs, puis convenir des noms de champs avant l'intégration.

**Résultat attendu :** un modèle de données validé, le parcours de paiement écrit en quelques étapes et une courte matrice des permissions. Pas de code de paiement tant que le mode n'est pas tranché.

---

## Sprint 1 — Schéma, migration et catalogue de services

### Développeur 1 — Données et modèles

- [ ] Ajouter une migration SQLite incrémentale : ne pas effacer la base de développement ni les tables existantes.
- [ ] Ajouter les catégories : nom requis, description facultative, statut actif/inactif.
- [ ] Ajouter le catalogue des articles vendables : catégorie, nom, description, type (service ou billet), prix non négatif et statut actif/inactif.
- [ ] Lier les produits de type billet à un événement et prévoir les données nécessaires pour afficher le billet acheté.
- [ ] Ajouter les champs nécessaires au paiement simplifié : mode choisi, statut de paiement, date et responsable ayant confirmé ; ne stocker aucune donnée bancaire.
- [ ] Ajouter les contraintes : clés étrangères, nom requis, prix non négatif, quantité positive et index utiles.
- [ ] Relier les clients aux comptes étudiants sans recopier les mots de passe ni les données d'authentification.
- [ ] Prévoir le lien entre billet vendu, commande et inscription à l'événement ; garder une seule source fiable pour la capacité restante.
- [ ] Mettre à jour `schema.sql`, `seed.sql` et le script d'initialisation pour une base neuve.
- [ ] Ajouter quelques catégories, services payants/gratuits et événements avec billets de démonstration.

### Développeur 2 — Catalogue et interface

- [ ] Définir les écrans du catalogue : liste, détail et formulaire de création/modification réservé aux rôles autorisés ; distinguer clairement services et billets.
- [ ] Ajouter les routes et vues du catalogue selon les conventions FlightPHP déjà utilisées.
- [ ] Ajouter recherche, filtre par catégorie/statut, tri et pagination côté serveur.
- [ ] Ajouter les états vides, retours de succès/erreur et confirmations de suppression.
- [ ] Prévoir l'affichage mobile et des libellés accessibles.

### Ensemble — intégration

- [ ] Vérifier qu'un étudiant peut consulter les articles actifs, mais ne peut pas modifier le catalogue.
- [ ] Vérifier qu'un article désactivé n'est plus achetable, tout en restant visible dans l'historique des commandes.
- [ ] Vérifier qu'un billet est lié à un événement existant et que sa capacité correspond à celle de l'événement.

---

## Sprint 2 — Commandes et lignes de commande

### Développeur 1 — Modèle et règles métier

- [ ] Faire évoluer `demandes` en commande de services/billets, ou effectuer la migration convenue vers `commandes`.
- [ ] Ajouter les lignes : commande, produit, quantité, prix unitaire enregistré au moment de la commande.
- [ ] Vérifier les contraintes : quantité strictement positive, produit achetable, commande liée au bon étudiant.
- [ ] Calculer le total à partir des lignes (`quantité × prix unitaire`) ; ne jamais faire confiance à un total envoyé par le navigateur.
- [ ] Enregistrer la création de commande et de toutes ses lignes dans une transaction SQLite.
- [ ] Enregistrer le mode et le statut du paiement ; faire confirmer le paiement par le rôle autorisé, sans portefeuille ni transaction en ligne.
- [ ] Appliquer les règles convenues pour réserver/libérer la capacité et éviter les ventes au-delà du nombre de places.
- [ ] Après confirmation, permettre à l'étudiant de consulter un billet ou justificatif simple avec la référence de commande et les informations de l'événement.
- [ ] Ajouter les méthodes de liste, détail, création, modification et annulation nécessaires ; conserver les requêtes préparées.
- [ ] Valider les données côté serveur dans une logique réutilisable par le formulaire et les appels JSON éventuels.

### Développeur 2 — Parcours étudiant et responsable

- [ ] Créer le parcours étudiant pour commander un ou plusieurs services et/ou billets, selon les règles de quantité décidées.
- [ ] Afficher clairement les frais, le total et les étapes du paiement avant la confirmation de la commande.
- [ ] Créer la liste des commandes et billets de l'étudiant connecté ; aucune commande d'un autre étudiant ne doit apparaître.
- [ ] Créer le détail d'une commande avec client, lignes, services/billets, quantités, prix enregistrés, total, paiement, statut et historique.
- [ ] Créer la liste responsable de toutes les commandes avec recherche, filtres, tri et pagination.
- [ ] Ajouter l'action permettant au responsable de confirmer un paiement reçu et afficher qui l'a confirmé.
- [ ] Ajouter messages de validation par champ et conserver les saisies si le formulaire échoue.

### Ensemble — tests d'isolation

- [ ] Tester qu'un étudiant ne peut ni consulter ni modifier une commande appartenant à un autre.
- [ ] Tester une commande avec au moins deux lignes et vérifier le calcul du total.
- [ ] Vérifier qu'une modification ultérieure du tarif ne modifie pas le prix déjà enregistré dans la ligne.
- [ ] Tester le cycle de paiement simplifié : commande non payée, confirmation par le rôle autorisé, billet disponible après confirmation.
- [ ] Tester que la capacité d'un événement ne peut pas être dépassée, y compris si deux commandes sont confirmées presque en même temps.

---

## Sprint 3 — Traitement, permissions, historique et tableau de bord

### Développeur 1 — Traitement métier

- [ ] Ajouter les actions du responsable : confirmer le paiement reçu, prendre en charge, terminer/valider, refuser ou annuler selon les statuts retenus.
- [ ] Refuser les transitions de statut invalides côté serveur.
- [ ] Définir et tester ce qui arrive à un paiement déjà confirmé lorsqu'une commande ou un billet est annulé ; ne pas présenter un remboursement comme automatique s'il est manuel.
- [ ] Enregistrer chaque changement important dans `historique` ou `journaux`, avec auteur, date, ancien/nouveau statut et commentaire si nécessaire.
- [ ] Envoyer une notification à l'étudiant lors d'un changement important de sa commande.
- [ ] Appliquer la suppression logique et la restauration aux éléments qui doivent rester traçables.
- [ ] Empêcher la suppression d'un service encore référencé par des commandes ; proposer plutôt sa désactivation.

### Développeur 2 — Administration et tableaux de bord

- [ ] Ajouter les actions d'administration nécessaires au catalogue et à la supervision des commandes.
- [ ] Ajouter des indicateurs réels : commandes à payer/payées/en cours/terminées, recettes enregistrées par période et services/billets les plus demandés.
- [ ] Définir clairement si les indicateurs financiers représentent les paiements confirmés, et exclure les commandes annulées ou non payées.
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
