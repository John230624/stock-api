# Stock API

API REST de gestion de stock multi-magasins : magasins, vendeurs, articles, stocks, et opérations
d'approvisionnement, de vente et de transfert, tracées dans un historique immuable. Les vendeurs
s'authentifient par jeton.

Laravel 13 · PHP 8.4 · SQLite · Laravel Sanctum.

## Prérequis

- PHP **8.4 ou plus**, avec les extensions `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo` et `curl`.
- Composer 2.

Aucun service externe, aucun compte, aucun Node.js.

## Installation

Ces commandes fonctionnent telles quelles sous PowerShell, Bash et Zsh.

```bash
git clone <url-du-depot> stock-api
cd stock-api
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
```

`migrate --seed` charge les données de démonstration : 3 magasins, 6 vendeurs (dont un désactivé),
6 articles, des stocks avec leur historique, et 4 alertes de stock bas.

## Lancement

```bash
php artisan serve
```

- API : `http://localhost:8000/api`
- Page d'accueil : `http://localhost:8000`. Elle affiche un tableau de bord (stocks, alertes),
  la référence des endpoints et le format des erreurs.

### Comptes de démonstration

Tous les vendeurs de démonstration ont le mot de passe `demo1234`.

| Vendeur | E-mail | Magasin |
|---|---|---|
| Awa Dossou | `awa.dossou@demo.test` | 1 · Cotonou Centre |
| Nadia Adjovi | `nadia.adjovi@demo.test` | 2 · Porto-Novo Marché |
| Ibrahim Sanni | `ibrahim.sanni@demo.test` | 3 · Parakou Gare |
| Paul Agbo | `paul.agbo@demo.test` | 3 · désactivé, connexion refusée |

### S'authentifier

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email": "awa.dossou@demo.test", "password": "demo1234"}'
```

La réponse contient `data.token`. Toutes les autres routes l'exigent dans l'en-tête
`Authorization: Bearer <jeton>`. Un jeton expire après 8 heures (`SANCTUM_EXPIRATION`, en minutes).

## Tests

```bash
php artisan test
```

51 tests (212 assertions) :
- `tests/Feature` : l'API de bout en bout, l'authentification, et tous les cas de refus. Chaque refus
  vérifie le code HTTP, le code d'erreur et l'absence d'effet de bord.
- `tests/Unit` : les règles métier portées par les modèles et les exceptions.

Style du code : `./vendor/bin/pint --test`.

### Concurrence réelle

PHPUnit tourne dans un seul processus. Une commande lance donc de vraies ventes simultanées, sur une
base séparée (`storage/app/concurrency-check.sqlite`), puis vérifie le stock final et l'historique :

```bash
php artisan stock:concurrency-check
php artisan stock:concurrency-check --workers=50 --stock=20
```

## Collection Bruno

Le dossier [`collection/`](collection) est une collection [Bruno](https://www.usebruno.com/),
gratuite et sans compte.

1. Données de démonstration chargées, puis `php artisan serve`.
2. Dans Bruno : *Open Collection* → dossier `collection/`, environnement **Local**.
3. Lancer le dossier **scenarios** (*Run*). Chaque requête vérifie son résultat avec un bloc `assert`.

La collection est **rejouable sans réinitialiser la base** : chaque passage crée ses propres codes,
SKU et e-mails.

| Requête | Scénario |
|---|---|
| 00 | Connexion d'Awa (magasin 1), qui crée le référentiel |
| 01a à 01d | Créer un magasin, un article et un vendeur, puis connexion de ce vendeur |
| 02, 03 | Approvisionner le magasin (50), consulter son stock |
| 04 | Vente de 8 unités (reste 42) |
| 05 | Vente de 1000 : **409** `INSUFFICIENT_STOCK` |
| 06 | Vente par Awa, vendeuse d'un autre magasin : **422** `SELLER_NOT_ALLOWED` |
| 07 | Transfert de 12 unités vers le magasin 1 |
| 08a à 08c | Transfert impossible : **409**, puis contrôle des deux stocks, inchangés |
| 09 | Historique de l'article dans le magasin (3 mouvements) |

Le dossier **extras** couvre le reste : détail d'une opération, seuil d'alerte, stocks bas, erreur de
validation, ressource introuvable, requête sans jeton et déconnexion.

## Endpoints

Toutes les routes exigent un jeton, sauf `POST /api/auth/login`.

| Méthode | Route | Rôle |
|---|---|---|
| `POST` | `/api/auth/login` | Connexion, renvoie un jeton (6 tentatives par minute) |
| `GET` `POST` | `/api/auth/me`, `/api/auth/logout` | Vendeur connecté, révocation du jeton |
| `GET` `POST` `GET` `PATCH` | `/api/stores`, `/api/stores/{store}` | Magasins (filtre `search`) |
| `GET` `POST` `GET` `PATCH` | `/api/sellers`, `/api/sellers/{seller}` | Vendeurs (`search`, `store_id`, `is_active`) |
| `GET` `POST` `GET` `PATCH` | `/api/articles`, `/api/articles/{article}` | Articles (`search`, `min_price`, `max_price`) |
| `GET` | `/api/stores/{store}/stocks` | Stock d'un magasin (`search`, `low_stock`) |
| `PUT` | `/api/stores/{store}/articles/{article}/low-stock-threshold` | Seuil d'alerte |
| `GET` | `/api/stores/{store}/articles/{article}/movements` | Historique (`type`, `operation_type`, `from`, `to`, `order`) |
| `GET` | `/api/stocks/low` | Stocks sous leur seuil (`store_id`, `article_id`) |
| `POST` | `/api/stock-operations/supply`, `/sale`, `/transfer` | Opérations, au nom du vendeur connecté |
| `GET` | `/api/stock-operations/{operation}` | Détail d'une opération et de ses mouvements |

Les listes acceptent `per_page` (1 à 100, 15 par défaut) et `page`, et renvoient `data`, `links`
et `meta`.

### Format des erreurs

Toutes les erreurs ont la même forme. Les clients se fient à `error.code`, qui est stable, plutôt
qu'au message :

```json
{
  "error": {
    "code": "INSUFFICIENT_STOCK",
    "message": "Stock insuffisant : 1000 demandé(s), 42 disponible(s).",
    "details": { "store_id": 4, "article_id": 7, "requested": 1000, "available": 42 }
  }
}
```

| HTTP | `code` | Cas |
|---|---|---|
| 409 | `INSUFFICIENT_STOCK` | Vente ou transfert au-delà du stock |
| 422 | `SELLER_NOT_ALLOWED` | Vendeur d'un autre magasin ou désactivé |
| 422 | `SAME_STORE_TRANSFER` | Source et destination identiques |
| 422 | `VALIDATION_FAILED` | Entrée invalide, détail par champ (messages en français) |
| 401 | `UNAUTHENTICATED` | Jeton absent, invalide ou expiré |
| 401 | `INVALID_CREDENTIALS` | E-mail ou mot de passe incorrect, sans préciser lequel |
| 403 | `SELLER_INACTIVE` | Connexion d'un vendeur désactivé |
| 404 | `NOT_FOUND` | Ressource ou route introuvable |
| 405 | `METHOD_NOT_ALLOWED` | Méthode non prise en charge (par exemple `DELETE`) |
| 429 | `TOO_MANY_REQUESTS` | Trop de tentatives de connexion |
| 503 | `DATABASE_BUSY` | Base momentanément occupée, rien n'est écrit : réessayer (`Retry-After`) |
| 500 | `INTERNAL_ERROR` | Erreur inattendue, sans détail technique hors mode debug |

## Organisation du code

Chemin d'une requête, par exemple `POST /api/stock-operations/sale` :

| Couche | Fichier | Responsabilité |
|---|---|---|
| Route et middlewares | `routes/api.php` | URL, authentification `auth:sanctum` |
| Validation | `app/Http/Requests/Stock/SellStockRequest.php` | Forme de l'entrée ; produit un `SellStockData` avec le vendeur du jeton |
| Contrôleur | `app/Http/Controllers/StockOperationController.php` | Valider, appeler le service, répondre |
| Métier | `app/Services/StockService.php` | Règles, transaction, concurrence, historique |
| Données | `app/Models/*` | Relations, conversions de types, filtres réutilisables (scopes) |
| Réponse | `app/Http/Resources/*` | Forme du JSON |
| Erreurs | `app/Exceptions/*` | Exceptions métier à code stable et format d'erreur commun |

## Mes choix

- **Un seul point d'entrée pour le stock.** Seul `StockService` modifie `stocks.quantity`, et il
  écrit toujours le mouvement correspondant. Il reçoit des objets de données (`app/Data`) et non des
  requêtes HTTP : seeders, commandes et tests l'utilisent tel quel.
- **La forme est séparée des règles métier.** Les FormRequests valident les types et l'existence des
  entités. Le service vérifie, dans la transaction, ce qui dépend de l'état : stock disponible,
  vendeur actif et affecté au magasin.
- **Concurrence.** SQLite ignore `SELECT … FOR UPDATE`, donc `lockForUpdate()` n'y protège rien. Une
  sortie de stock est une seule instruction conditionnelle,
  `UPDATE … SET quantity = quantity - n WHERE quantity >= n` : pas de fenêtre entre lecture et
  écriture. Les transactions sont `IMMEDIATE` (verrou pris dès l'ouverture), et `stock_after` est
  relu sous ce verrou. Avec WAL et `busy_timeout`, une requête concurrente attend son tour ; si la
  base reste occupée, l'opération est rejouée, puis l'API répond 503. Le même code reste correct
  sous PostgreSQL ou MySQL, où l'`UPDATE` pose un verrou de ligne.
- **Traçabilité.** Une opération dit « quoi, par qui, quand ». Ses mouvements disent « où, combien »,
  avec le stock après chaque mouvement. Un transfert est une seule opération à deux mouvements.
  L'historique est immuable : le trait `IsImmutable` interdit de modifier ou de supprimer une
  opération ou un mouvement.
- **Authentification.** Le vendeur d'une opération est celui du jeton, jamais un champ de la requête.
  Il doit être actif et affecté au magasin concerné (le magasin source pour un transfert).
  Désactiver un vendeur ou changer son mot de passe révoque ses jetons.
- **Codes HTTP.** 409 pour un stock insuffisant : la requête est valide mais entre en conflit avec
  l'état actuel. 422 pour les refus liés à la requête elle-même.
- **Compléments au schéma.** `timestamps` partout (le « quand »), `stocks.low_stock_threshold` (le
  seuil par magasin et par article), un mot de passe pour les vendeurs, et un index pour
  l'historique.
- **Pas de suppression.** Magasins, vendeurs et articles sont référencés par l'historique : aucune
  route `DELETE`, et des clés étrangères en `RESTRICT`. Un vendeur qui part est désactivé.

## Limites

- **Pas de rôles.** Tout vendeur authentifié peut gérer le référentiel (magasins, articles,
  vendeurs). J'ajouterais un rôle « responsable » et des policies Laravel sur ces routes.
- **Débit d'écriture de SQLite.** Les écritures sont sérialisées. C'est correct et vérifié avec
  50 ventes simultanées, mais le débit est limité. En production, je passerais à PostgreSQL ; le
  code reste valable.
- **Pas d'idempotence.** Un `POST` rejoué après une coupure réseau crée une seconde opération. Un
  en-tête `Idempotency-Key` réglerait ce point.
- **Transferts croisés simultanés (A→B et B→A) non testés.** Sous SQLite, ils sont sans risque, car
  les écritures sont sérialisées. Sous PostgreSQL ou MySQL, ils pourraient s'interbloquer : les
  tentatives rejouées atténuent le problème, un ordre de verrouillage fixe le supprimerait.
- **Aucune contrainte `CHECK` en base contre un stock négatif.** SQLite ignore `UNSIGNED` : seul le
  code empêche un stock négatif.
