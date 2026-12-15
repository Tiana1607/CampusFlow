# Suivi — TP Webservices REST avec versions

**Binôme** : ETU004286 (Jérémie) / ETU004153 (Rovatiana)
**Classe / promotion** : S5 / P18B
**Dépôt Git** : https://github.com/Tiana1607/CampusFlow.git

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 10 | 66f779b |
| 1 | Isoler le modèle | Fait | 10 | 66f779b |
| 2 | Première route API v1 | Fait | 20 | ff8e9d6 |
| 3 | Codes HTTP et erreurs JSON | Fait | 20 | f70f347 |
| 4 | POST, PUT, DELETE | Fait | 30 | 1ce8f70 |
| 5 | Validation et format d'erreur v1 | Fait | 20 | 05c73cf |
| 6 | Pourquoi versionner (exercice) | Fait | 30 | 9d55b21 |
| 7 | Version 2 | Fait | 60 | 71e805e |
| 8 | Dépréciation de la v1 | Fait | 15 | d195800 |
| 9 | Documentation | Fait | 10 | 8680a3b |
| 10 | Facultatif | Fait | 30 | a847c0b |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```bash
curl -i http://localhost:8000/api/v1/commandes
```

```json
HTTP/1.1 200 OK
Content-Type: application/json

[{"id":2,"etudiant_id":3,"statut":"en_attente","statut_paiement":"a_payer","mode_paiement":"guichet_especes","paiement_confirme_par":null,"paye_at":null,"created_at":"2026-12-15 08:24:31","deleted_at":null,"nom":"Rakoto","prenom":"Hery","email":"etudiant1@campusflow.test","total":5000,"lignes":1},{"id":1,"etudiant_id":4,"statut":"en_cours","statut_paiement":"paye","mode_paiement":"guichet_especes","paiement_confirme_par":2,"paye_at":"2026-12-15 07:24:31","created_at":"2026-12-15 08:24:31","deleted_at":null,"nom":"Rasoa","prenom":"Miora","email":"etudiant2@campusflow.test","total":5000,"lignes":1}]
```

### Partie 3 — 404 JSON

```bash
curl -i http://localhost:8000/api/v1/commandes/99999
curl -i http://localhost:8000/api/v1/inconnu
```

```http
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Commande introuvable"}
```

```http
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Route introuvable"}
```

### Partie 4 — POST / PUT / DELETE

```bash
# Création : 201 + en-tête Location
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'

# Modification : 200
curl -i -X PUT http://localhost:8000/api/v1/commandes/3 \
  -H "Content-Type: application/json" \
  -d '{"montant":18000,"statut":"payee","date_cmd":"2026-12-15"}'

# Suppression : 204, sans corps
curl -i -X DELETE http://localhost:8000/api/v1/commandes/3

# JSON invalide : 400
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{bad'
```

```http
HTTP/1.1 201 Created
Location: /api/v1/commandes/3
Content-Type: application/json

{"id":3}
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{"id":3,"etudiant_id":3,"statut":"terminee","statut_paiement":"paye",...}
```

```http
HTTP/1.1 204 No Content
```

### Partie 5 — Validation (400)

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"","montant":-5}'
```

```http
HTTP/1.1 400 Bad Request
Content-Type: application/json

{"erreur":"client : obligatoire"}
```

### Partie 7 — Liste v2 avec pagination et filtre

```bash
curl -s "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=payee"
```

```json
{"data":[{"id":1,"client":"Rasoa","montant":{"valeur":5000,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-15"}],"meta":{"page":1,"limite":5,"total":1}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```bash
curl -i http://localhost:8000/api/v1/commandes
curl -i http://localhost:8000/api/v9/commandes
```

```http
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/commandes>; rel="successor-version"
Content-Type: application/json
```

```http
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Route introuvable"}
```

### Partie 10 — Découverte des versions

```bash
curl -i http://localhost:8000/api
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{"versions":[{"version":"v1","etat":"dépréciée","url":"/api/v1"},{"version":"v2","etat":"stable","url":"/api/v2"}]}
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | Les clients qui n'utilisent pas ce nouveau champ peuvent continuer à lire les champs existants. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Les clients qui attendent `date_cmd` ne trouveront plus cette propriété. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Le type de `montant` change d'un nombre à un objet et casse les clients qui le traitent comme un nombre. |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Les anciens appels sans ce paramètre gardent leur comportement et les clients peuvent choisir de l'utiliser. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | Les clients qui attendent directement un tableau ne pourront plus parcourir la réponse. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Les clients qui attendent un statut 200 et un tableau vide en cas d'absence doivent adapter leur traitement. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Quand la table est vide, l’API renvoie `[]`. C’est du JSON valide.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Les deux versions réutilisent le même modèle et le même repository pour lire les commandes; seuls leurs présentateurs adaptent la forme JSON.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

La règle se modifie une seule fois dans `Commande::valider()` (`app/models/Commande.php`). Les contrôleurs v1, v2 et web appellent cette méthode commune.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le filtre facultatif `?statut=` pouvait être ajouté à la v1 sans casser les appels existants; le TP le réserve à la v2 pour garder les contrats de versions distincts.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | Oui | |
| Un élément | Oui | |
| Élément inexistant (404) | Oui | |
| Création | Oui (même format; l'id généré varie) | |
| Validation (400) | Oui | |
| Suppression | Oui | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 4–5 | Le modèle de CampusFlow ne correspond pas exactement à l'exemple du TP : les commandes sont liées à des étudiants, et le montant est calculé depuis les lignes. | Garder les règles d'accès aux données dans le modèle/repository et adapter les entrées/sorties API au schéma existant, sans ajouter de colonnes fictives. |
| 7 | Faire évoluer la v2 sans modifier le contrat observable de la v1. | Enregistrer des réponses v1 de référence avant les changements, puis les comparer après; les réponses v1 testées sont restées identiques hors identifiant généré. |
| 8 | Ajouter les en-têtes de dépréciation sans les appliquer à la v2 ni aux routes inconnues. | Appliquer le middleware au seul groupe v1 et vérifier ses en-têtes avec curl. |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 7 | Copilot | Test de non régression | Telle quelle | Vérifications curl des codes et corps HTTP; lint PHP |
| 7 | Copilot | Générer la documentation | Adaptée | Lecture et validation |
| 6 | Copilot | Aide avec l'exercice | curl | Adaptée |
| 4 | Copilot | Fonction inexistante dans Commande.php | Vérifier les fonctions rajoutées / curl | Rejeté puis adapté| 

**Proposition de l'IA corrigée :** 

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| Rovatiana (ETU004153) | Parties 0-3-5-7-9 | Tests curl et non-régression|
| Jérémie (ETU004286) | Parties 2-4-6-8-10 | Relecture et tests |

---

## 9. Bilan

**Trois notions retenues :**

1. Une API doit préserver le contrat d'une version publiée; une évolution cassante justifie une nouvelle version.
2. Le modèle et le repository peuvent être partagés entre versions, tandis que les présentateurs adaptent la forme des réponses.
3. Les codes HTTP et les formats d'erreur font partie du contrat, tout comme les en-têtes de dépréciation.

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Ajouter un script de tests automatisés pour la v2 et vérifier les formats de réponse, les statuts HTTP et les cas d'erreur.


