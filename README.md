# Stock API

API REST de gestion de stock multi-magasins : magasins, vendeurs, articles, stocks, et opérations
d'approvisionnement, de vente et de transfert, toutes tracées dans un historique immuable.

Laravel 13 · PHP 8.4 · SQLite.

## Prérequis

- PHP **8.4 ou plus**, avec les extensions `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo` et `curl`
  (`php -m` pour vérifier).
- Composer 2.

Aucun service externe, aucun compte, aucun Node.js.

## Installation

Les commandes fonctionnent telles quelles sous PowerShell, Bash et Zsh.

```bash
git clone <url-du-depot> stock-api
cd stock-api
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
```

`migrate --seed` crée le schéma et charge les données de démonstration : 3 magasins, 6 vendeurs
(dont un désactivé), 6 articles, des stocks avec leur historique, et 4 alertes de stock bas.

Pour repartir d'une base propre, par exemple avant de rejouer la collection :

```bash
php artisan migrate:fresh --seed
```

## Lancement

```bash
php artisan serve
```

- API : `http://localhost:8000/api`
- Page d'accueil : `http://localhost:8000`. Elle affiche un tableau de bord en direct (stocks, alertes),
  la référence des endpoints et le format des erreurs.

## Tests

```bash
php artisan test
```

35 tests et 151 assertions :

- `tests/Feature` : l'API de bout en bout, cas nominaux et tous les cas de refus. Pour chaque refus,
  les tests vérifient le code HTTP, le code d'erreur et l'absence d'effet de bord : stock inchangé,
  aucun historique écrit.
- `tests/Unit` : les règles métier portées par les modèles et les exceptions, sans base de données.

Style du code (Laravel Pint) :

```bash
./vendor/bin/pint --test
```

### Vérification de la concurrence

Les tests PHPUnit tournent dans un seul processus et ne peuvent pas reproduire des requêtes
réellement simultanées. Une commande dédiée s'en charge :

```bash
php artisan stock:concurrency-check
php artisan stock:concurrency-check --workers=50 --stock=20
```

Elle lance N processus PHP en parallèle, qui vendent chacun une unité du même article, sur une base
SQLite séparée (`storage/app/concurrency-check.sqlite` : la base de travail n'est pas touchée). Elle
vérifie ensuite :

- le nombre de ventes acceptées et refusées ;
- le stock final ;
- le nombre de mouvements écrits ;
- la suite des `stock_after`, qui doit être exacte (9, 8, … 0 pour un stock initial de 10).

## Collection Bruno

Le dossier [`collection/`](collection) est une collection [Bruno](https://www.usebruno.com/),
gratuite, sans compte, au format texte versionnable.

1. `php artisan migrate:fresh --seed`, puis `php artisan serve`.
2. Dans Bruno : *Open Collection* → dossier `collection/`.
3. Choisir l'environnement **Local**.
4. Lancer le dossier **scenarios** (*Run*). Chaque requête vérifie son résultat avec un bloc `assert`.

| Requête | Scénario |
|---|---|
| 01a, 01b, 01c | Créer un magasin, un article et un vendeur |
| 02 | Approvisionner le magasin (50 unités) |
| 03 | Consulter le stock du magasin |
| 04 | Enregistrer une vente (8 unités, reste 42) |
| 05 | Vendre plus que le stock : **409** `INSUFFICIENT_STOCK` |
| 06 | Vente par le vendeur d'un autre magasin : **422** `SELLER_NOT_ALLOWED` |
| 07 | Transférer 12 unités vers le magasin 1 |
| 08a, 08b, 08c | Transfert impossible : **409**, puis contrôle des deux stocks, inchangés |
| 09 | Historique de l'article dans le magasin (3 mouvements) |

Le dossier **extras** montre le reste : détail d'une opération, seuil d'alerte, liste des stocks
bas, erreur de validation et ressource introuvable.

## Endpoints

| Méthode | Route | Rôle |
|---|---|---|
| `GET` `POST` | `/api/stores` | Lister (filtre `search`), créer |
| `GET` `PATCH` | `/api/stores/{store}` | Consulter, modifier |
| `GET` `POST` | `/api/sellers` | Lister (`search`, `store_id`, `is_active`), créer |
| `GET` `PATCH` | `/api/sellers/{seller}` | Consulter, modifier, désactiver |
| `GET` `POST` | `/api/articles` | Lister (`search`, `min_price`, `max_price`), créer |
| `GET` `PATCH` | `/api/articles/{article}` | Consulter, modifier |
| `GET` | `/api/stores/{store}/stocks` | Stock d'un magasin (`search`, `low_stock`) |
| `PUT` | `/api/stores/{store}/articles/{article}/low-stock-threshold` | Fixer le seuil d'alerte |
| `GET` | `/api/stores/{store}/articles/{article}/movements` | Historique (`type`, `operation_type`, `from`, `to`, `order`) |
| `GET` | `/api/stocks/low` | Stocks sous leur seuil, tous magasins (`store_id`, `article_id`) |
| `POST` | `/api/stock-operations/supply` | Approvisionnement |
| `POST` | `/api/stock-operations/sale` | Vente |
| `POST` | `/api/stock-operations/transfer` | Transfert |
| `GET` | `/api/stock-operations/{operation}` | Détail d'une opération et de ses mouvements |

Toutes les listes acceptent `per_page` (1 à 100, 15 par défaut) et `page`. Elles renvoient
`data`, `links` et `meta`.

### Format des réponses

Succès : `{ "data": … }`, mis en forme par des API Resources.

Erreurs, toujours sous la même forme :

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
| 409 | `INSUFFICIENT_STOCK` | Vente ou transfert au-delà du stock disponible |
| 422 | `SELLER_NOT_ALLOWED` | Vendeur d'un autre magasin, ou désactivé (`details.reason`) |
| 422 | `SAME_STORE_TRANSFER` | Source et destination identiques |
| 422 | `VALIDATION_FAILED` | Entrée invalide ; `details` liste les erreurs par champ |
| 404 | `NOT_FOUND` | Ressource ou route introuvable |
| 405 | `METHOD_NOT_ALLOWED` | Méthode non prise en charge (par exemple `DELETE`) |
| 500 | `INTERNAL_ERROR` | Erreur inattendue ; la cause technique n'est exposée qu'en mode debug |

## Organisation du code

Chemin d'une requête, par exemple `POST /api/stock-operations/sale` :

| Couche | Fichier | Responsabilité |
|---|---|---|
| Route | `routes/api.php` | Associe l'URL au contrôleur |
| Validation | `app/Http/Requests/Stock/SellStockRequest.php` | Forme de l'entrée (types, existence des entités) ; la convertit en objet `SellStockData` |
| Contrôleur | `app/Http/Controllers/StockOperationController.php` | Trois lignes : valider, appeler le service, répondre |
| Métier | `app/Services/StockService.php` | Règles métier, transaction, concurrence, historique |
| Données | `app/Models/*` | Relations, conversions de types, filtres réutilisables (scopes) |
| Réponse | `app/Http/Resources/*` | Forme du JSON de succès |
| Erreurs | `app/Exceptions/Domain/*`, `app/Exceptions/ApiExceptionRenderer.php` | Exceptions métier avec code stable, rendues au format commun |

## Mes choix

**Un seul point d'entrée pour modifier le stock.** `StockService` est le seul code qui touche à
`stocks.quantity`, et il écrit toujours le mouvement correspondant. La quantité n'est d'ailleurs pas
« fillable » sur le modèle `Stock`. Le service reçoit des objets de données (`app/Data`) et non des
requêtes HTTP : il est utilisable tel quel depuis un seeder, une commande ou un test.

**La validation de forme et les règles métier sont séparées.** Les FormRequests vérifient les types
et l'existence des entités. Le service vérifie ce qui dépend de l'état : stock disponible, vendeur
actif et affecté au magasin. Ces vérifications ont lieu dans la transaction, au moment exact de
l'opération.

**Concurrence.** SQLite ignore `SELECT … FOR UPDATE`, donc `lockForUpdate()` n'y protège rien. Trois
mécanismes se complètent :

1. Une sortie de stock est une seule instruction conditionnelle,
   `UPDATE stocks SET quantity = quantity - n WHERE … AND quantity >= n`. Si aucune ligne n'est
   modifiée, le stock était insuffisant. Il n'existe pas de fenêtre entre lecture et écriture.
2. Les transactions sont ouvertes en mode `IMMEDIATE` (`config/database.php`) : le verrou d'écriture
   est pris dès le début. `stock_after` est relu après la mise à jour, sous ce verrou, et reflète donc
   exactement l'état laissé par l'opération.
3. Le mode WAL et un `busy_timeout` de 5 s : une requête concurrente attend son tour au lieu
   d'échouer avec « database is locked ».

Le même code reste correct sous MySQL ou PostgreSQL : l'`UPDATE` y pose un verrou de ligne. La
transaction est rejouée jusqu'à 3 fois en cas d'interblocage. Une règle métier refusée n'est jamais
rejouée.

**Cohérence en cas d'échec.** Chaque opération est une transaction. Un transfert commence par la
sortie du magasin source : si elle échoue, rien n'a été écrit, ni stock, ni opération, ni mouvement.

**Traçabilité.** Une opération (`stock_operations`) répond à « quoi, par qui, quand ». Ses
mouvements (`stock_movements`) répondent à « où, combien », avec le `stock_after`. Un transfert est
une seule opération avec deux mouvements (sortie et entrée). L'historique est immuable : le trait
`IsImmutable` interdit toute modification ou suppression d'une opération ou d'un mouvement. Une
erreur se corrige par une nouvelle opération.

**Compléments au schéma imposé.**
- `timestamps` sur toutes les tables : `created_at` est le « quand » de l'historique.
- `stocks.low_stock_threshold` : le seuil est défini par magasin et par article, et `stocks` est
  déjà unique sur ce couple. Un seuil à 0 désactive l'alerte. Il peut être fixé avant le premier
  approvisionnement.
- Un index `(store_id, article_id, id)` sur `stock_movements` pour l'historique.

**Codes HTTP.** 409 pour un stock insuffisant : la requête est valide, mais elle entre en conflit
avec l'état actuel et pourra réussir après un approvisionnement. 422 pour les autres refus métier,
qui dépendent de la requête elle-même. Les clients se fient au champ `error.code`, stable, plutôt
qu'au libellé.

**Vendeur.** Il est obligatoire pour une vente. Pour un approvisionnement ou un transfert, il est
facultatif (une réception peut être saisie par le siège). Quand il est fourni, la même règle
s'applique partout : un vendeur actif du magasin concerné, le magasin source pour un transfert.

**Pas de suppression.** Magasins, vendeurs et articles sont référencés par l'historique : aucune
route `DELETE`, et des clés étrangères en `RESTRICT`. Un vendeur qui part est désactivé.

**Prix.** Un entier en centimes, comme demandé, et la devise est explicite dans la réponse
(`"currency": "USD"`) pour lever l'ambiguïté.

**Paramètres de requête validés.** `per_page=abc` ou une valeur de filtre invalide
(`type=sideways`, `max_price` inférieur à `min_price`) donne une erreur 422 explicite au lieu
d'être ignoré en silence. La pagination est factorisée dans `PaginatedRequest`.

## Limites

- **Pas d'authentification.** Le `seller_id` est déclaratif : n'importe quel client peut agir au nom
  d'un vendeur. Avec plus de temps, j'ajouterais Laravel Sanctum, et le vendeur serait l'utilisateur
  authentifié au lieu d'un champ du corps de la requête.
- **Débit d'écriture.** Les transactions `IMMEDIATE` sérialisent toutes les écritures de la base, et
  pas seulement celles d'un même stock. C'est le fonctionnement normal de SQLite et cela suffit ici.
  En production, je passerais à PostgreSQL, où les verrous portent sur les lignes.
- **`UNSIGNED` n'est pas appliqué par SQLite.** L'absence de stock négatif est garantie par le code
  (la mise à jour conditionnelle), pas par une contrainte de la base. Une contrainte `CHECK` serait
  un filet de sécurité supplémentaire.
- **Vérification de concurrence partielle.** `stock:concurrency-check` teste des ventes simultanées
  sur un même stock. Les transferts croisés simultanés (A→B et B→A) ne sont pas testés : sous
  MySQL ou PostgreSQL, ils peuvent provoquer un interblocage, que les 3 tentatives atténuent sans
  le supprimer. Un ordre de verrouillage fixe serait plus robuste.
- **Pas d'idempotence.** Un `POST` rejoué après un délai réseau crée une seconde opération. Une clé
  d'idempotence (en-tête `Idempotency-Key`) réglerait ce point.
- **Pas d'annulation d'opération.** Il faudrait une opération inverse rattachée à l'originale.
- **Messages de validation en anglais.** Les traductions françaises de Laravel ne sont pas
  installées. Les messages métier, eux, sont en français.
- Un article jamais approvisionné et sans seuil n'apparaît pas dans le stock d'un magasin, faute de
  ligne de stock.
- L'historique utilise une pagination par décalage ; sur de gros volumes, une pagination par
  curseur serait préférable.
- Pas d'environnement Docker.
- La page d'accueil charge la police Inter depuis Google Fonts ; hors ligne, elle utilise la police
  du système.
