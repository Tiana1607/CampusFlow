# API des commandes CampusFlow

Base locale : `http://localhost:8000`

Les exemples ci-dessous utilisent l'étudiant `Rakoto` présent dans les données de démonstration. Remplacez les identifiants par ceux de votre base. Les routes utilisent actuellement le modèle de commandes CampusFlow : le client doit correspondre à un étudiant actif, et le total d'une commande est calculé à partir de ses lignes.

## Découverte de l'API

`GET /api` liste les versions disponibles et leur état.

```bash
curl -i http://localhost:8000/api
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{"versions":[{"version":"v1","etat":"dépréciée","url":"/api/v1"},{"version":"v2","etat":"stable","url":"/api/v2"}]}
```

## Routes v1

Sur les routes v1 existantes, les réponses avec corps sont en JSON et les erreurs utilisent la forme `{ "erreur": "message" }`. Les réponses de ces routes portent aussi les en-têtes `Deprecation`, `Sunset` et `Link`.

| Verbe | Route | Description | Codes de retour |
|---|---|---|---|
| GET | `/api/v1/commandes` | Liste les commandes (jusqu'à 100). | 200 |
| GET | `/api/v1/commandes/{id}` | Lit une commande. | 200, 404 |
| POST | `/api/v1/commandes` | Crée une commande pour un étudiant. | 201, 400 |
| PUT | `/api/v1/commandes/{id}` | Modifie son statut et son statut de paiement. | 200, 400, 404 |
| DELETE | `/api/v1/commandes/{id}` | Met la commande dans la corbeille. | 204, 404 |

### `GET /api/v1/commandes`

```bash
curl -i http://localhost:8000/api/v1/commandes
```

```http
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/commandes>; rel="successor-version"
Content-Type: application/json

[{"id":2,"etudiant_id":3,"statut":"en_attente","statut_paiement":"a_payer","mode_paiement":"guichet_especes","paiement_confirme_par":null,"paye_at":null,"created_at":"2026-12-15 08:24:31","deleted_at":null,"nom":"Rakoto","prenom":"Hery","email":"etudiant1@campusflow.test","total":5000,"lignes":1},{"id":1,"etudiant_id":4,"statut":"en_cours","statut_paiement":"paye","mode_paiement":"guichet_especes","paiement_confirme_par":2,"paye_at":"2026-12-15 07:24:31","created_at":"2026-12-15 08:24:31","deleted_at":null,"nom":"Rasoa","prenom":"Miora","email":"etudiant2@campusflow.test","total":5000,"lignes":1}]
```

### `GET /api/v1/commandes/{id}`

```bash
curl -i http://localhost:8000/api/v1/commandes/1
```

```http
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/commandes>; rel="successor-version"
Content-Type: application/json

{"id":1,"etudiant_id":4,"statut":"en_cours","statut_paiement":"paye","mode_paiement":"guichet_especes","paiement_confirme_par":2,"paye_at":"2026-12-15 07:24:31","created_at":"2026-12-15 08:24:31","updated_at":null,"deleted_at":null,"etudiant_nom":"Rasoa","etudiant_prenom":"Miora","etudiant_email":"etudiant2@campusflow.test","etudiant_groupe":"L2-G1","confirme_par_nom":"Responsable","confirme_par_prenom":"Rado","lignes":[{"id":1,"produit_id":4,"quantite":1,"prix_unitaire":5000,"sous_total":5000,"nom":"Billet - Soir\u00e9e CampusFlow","description":"Billet de d\u00e9monstration ; tarif \u00e0 confirmer par l\u2019\u00e9tablissement.","type":"billet","evenement_id":4,"evenement_titre":"Soir\u00e9e CampusFlow - billetterie de d\u00e9monstration","date_debut":"2026-12-29 18:00:00","date_fin":"2026-12-29 20:00:00","lieu":"Amphi 1","code_billet":"CF-DEMO-ETU4-001"}],"total":5000}
```

Si l'identifiant n'existe pas, la route renvoie `404` avec `{"erreur":"Commande introuvable"}`.

### `POST /api/v1/commandes`

`client` doit correspondre à un étudiant actif (ou envoyez directement `etudiant_id`). `montant` et `date_cmd` sont validés, mais ne sont pas enregistrés directement. La création initialise la commande à `en_attente` et le total est calculé depuis les lignes de commande.

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'
```

```http
HTTP/1.1 201 Created
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/commandes>; rel="successor-version"
Location: /api/v1/commandes/42
Content-Type: application/json

{"id":42}
```

### `PUT /api/v1/commandes/{id}`

Envoyez `client` et `montant` requis par la validation, ainsi que le nouveau `statut`; le contrôleur met à jour le statut et le paiement. `montant` et `date_cmd` ne sont pas enregistrés par cette opération.

```bash
curl -i -X PUT http://localhost:8000/api/v1/commandes/42 \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":15000,"statut":"payee","date_cmd":"2026-12-15"}'
```

```http
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/commandes>; rel="successor-version"
Content-Type: application/json

{"id":42,"etudiant_id":3,"statut":"terminee","statut_paiement":"paye","mode_paiement":"guichet_especes","paiement_confirme_par":null,"paye_at":null,"created_at":"2026-12-15 13:14:29","updated_at":"2026-12-15 13:14:29","deleted_at":null,"etudiant_nom":"Rakoto","etudiant_prenom":"Hery","etudiant_email":"etudiant1@campusflow.test","etudiant_groupe":"L2-G1","confirme_par_nom":null,"confirme_par_prenom":null,"lignes":[],"total":0}
```

### `DELETE /api/v1/commandes/{id}`

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/42
```

```http
HTTP/1.1 204 No Content
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/commandes>; rel="successor-version"
```

## Routes v2

Les erreurs v2 utilisent la forme `{ "erreur": { "code": "...", "message": "...", "champs": {...} } }`.

| Verbe | Route | Description | Codes de retour |
|---|---|---|---|
| GET | `/api/v2/commandes?page=1&limite=10&statut=payee` | Liste filtrée et paginée. | 200, 400 |
| GET | `/api/v2/commandes/{id}` | Lit une commande au format v2. | 200, 404 |
| POST | `/api/v2/commandes` | Crée une commande avec les champs d'entrée v2. | 201, 400 |
| PUT | `/api/v2/commandes/{id}` | Met à jour le statut avec validation v2. | 200, 400, 404 |
| DELETE | `/api/v2/commandes/{id}` | Met la commande dans la corbeille. | 204, 404 |

### `GET /api/v2/commandes`

`page` commence à 1 et `limite` vaut 10 par défaut. Les statuts filtrables sont `en_attente`, `en_cours`, `terminee`, `annulee`, `refusee` et `payee`.

```bash
curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=payee"
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{"data":[{"id":1,"client":"Rasoa","montant":{"valeur":5000,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-15"}],"meta":{"page":1,"limite":5,"total":1}}
```

Un paramètre invalide renvoie `400`, par exemple :

```json
{"erreur":{"code":"VALIDATION","message":"Paramètres invalides","champs":{"page":"doit être un entier positif"}}}
```

### `GET /api/v2/commandes/{id}`

```bash
curl -i http://localhost:8000/api/v2/commandes/1
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{"id":1,"client":"Rasoa","montant":{"valeur":5000,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-15"}
```

### `POST /api/v2/commandes`

Le montant est un objet et la date se nomme `date_commande`. Ces champs sont validés; la commande créée est initialisée sans lignes, et son total est donc nul. La date enregistrée est générée par la base.

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":{"valeur":15000,"devise":"MGA"},"statut":"en_attente","date_commande":"2026-12-15"}'
```

```http
HTTP/1.1 201 Created
Location: /api/v2/commandes/42
Content-Type: application/json

{"id":42,"client":"Rakoto","montant":{"valeur":0,"devise":"MGA"},"statut":"en_attente","date_commande":"2026-12-15"}
```

### `PUT /api/v2/commandes/{id}`

```bash
curl -i -X PUT http://localhost:8000/api/v2/commandes/42 \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":{"valeur":15000,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-15"}'
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{"id":42,"client":"Rakoto","montant":{"valeur":0,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-15"}
```

Une erreur de validation renvoie le détail par champ, par exemple :

```json
{"erreur":{"code":"VALIDATION","message":"Données invalides","champs":{"montant":"entier positif attendu"}}}
```

### `DELETE /api/v2/commandes/{id}`

```bash
curl -i -X DELETE http://localhost:8000/api/v2/commandes/42
```

```http
HTTP/1.1 204 No Content
```

## Différences entre les versions

| Changement | v1 | v2 |
|---|---|---|
| Enveloppe de la liste | Tableau JSON | Objet `{ "data": [...], "meta": {...} }` |
| Champ date | `date_cmd` dans le contrat du TP (le modèle actuel expose `created_at`) | `date_commande` |
| Montant | Nombre dans le contrat du TP (le modèle actuel expose le total) | `{ "valeur": nombre, "devise": "MGA" }` |
| Pagination | Pas de paramètres de pagination; la liste renvoie au plus 100 résultats | `?page=1&limite=10` avec `meta` |
| Filtre | Aucun | `?statut=payee` |
| Erreurs | `{ "erreur": "..." }` | `{ "erreur": { "code": "...", "message": "...", "champs": {...} } }` |

## Calendrier de dépréciation

- **Dépréciation annoncée** : 15 décembre 2026 (`Deprecation: true`).
- **Retrait prévu** : 30 juin 2027 à 23:59:59 GMT (`Sunset: Wed, 30 Jun 2027 23:59:59 GMT`).
- **Version de remplacement** : `/api/v2/commandes` (`Link: </api/v2/commandes>; rel="successor-version"`).

## Migration d'un client v1 vers v2

1. Remplacez `/api/v1` par `/api/v2`.
2. Adaptez le tableau de commandes à l'enveloppe `data` et lisez les métadonnées `meta`.
3. Envoyez `montant` avec `valeur` et `devise`, et utilisez `date_commande`.
4. Traitez les erreurs structurées dans `erreur` et leurs détails dans `champs`.
