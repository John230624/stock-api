<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} · API de gestion de stock</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    {{--
        Palette reprise de la charte Kaisss (docs/design/couleurs-hope-ui.md) :
        primaire = bleu du logo, accent = orange de la coche (jamais sous un texte blanc),
        statuts succès / alerte / danger / info identiques à Hope UI.
        Feuille de style intégrée : la page ne demande ni npm ni étape de build.
    --}}
    <style>
        :root {
            --primary: #1b38a7;
            --primary-hover: #162d86;
            --primary-subtle: #d1d7ed;
            --primary-emphasis: #1b38a7;
            --secondary: #5f6c80;
            --accent: #f56f40;
            --success: #1aa053;
            --success-subtle: #d1ecdd;
            --warning: #f16a1b;
            --warning-subtle: #fce1d1;
            --danger: #c03221;
            --danger-subtle: #f2d6d3;
            --info: #079aa2;
            --info-subtle: #cdebec;

            --bg: #f5f6fa;
            --surface: #ffffff;
            --surface-muted: #f8f9fa;
            --heading: #232d42;
            --text: #3d4659;
            --muted: #5f6c80;
            --border: #e9ecf2;
            --shadow: 0 0.5rem 1rem rgba(17, 38, 146, 0.05);
            --radius: 0.75rem;
            --font: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            --mono: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            color-scheme: light;
        }

        /* Mode sombre : le bleu du logo est éclairci de 25 % pour rester lisible sur #151824. */
        @media (prefers-color-scheme: dark) {
            :root {
                --primary: #546abd;
                --primary-hover: #6d80c7;
                --primary-subtle: #0d1640;
                --primary-emphasis: #8a9ad6;
                --success-subtle: #0a3d20;
                --warning-subtle: #4a2108;
                --danger-subtle: #3e110b;
                --info-subtle: #033a3d;

                --bg: #151824;
                --surface: #1e2233;
                --surface-muted: #232839;
                --heading: #eef0f6;
                --text: #c3c8d4;
                --muted: #8a92a6;
                --border: #30384f;
                --shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.25);
                color-scheme: dark;
            }
        }

        * { box-sizing: border-box; }

        /* Les ancres ne passent pas sous l'en-tête fixe. */
        [id] { scroll-margin-top: 5rem; }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: var(--font);
            font-size: 0.9375rem;
            line-height: 1.55;
        }

        a { color: var(--primary-emphasis); }
        h1, h2, h3 { color: var(--heading); margin: 0; line-height: 1.25; }
        code, pre { font-family: var(--mono); font-size: 0.8125rem; }

        .container { max-width: 1200px; margin: 0 auto; padding: 0 1.5rem; }

        /* En-tête */
        .topbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .topbar .container { display: flex; align-items: center; gap: 2rem; height: 4rem; }
        .brand { display: flex; align-items: center; gap: 0.625rem; font-weight: 700; color: var(--heading); text-decoration: none; }
        .brand-mark {
            display: grid; place-items: center;
            width: 2rem; height: 2rem; border-radius: 0.5rem;
            background: var(--primary); color: #fff; font-size: 0.875rem;
        }
        .brand-dot { color: var(--accent); }
        .nav { display: flex; gap: 1.25rem; }
        .nav a { color: var(--muted); text-decoration: none; font-weight: 500; }
        .nav a:hover { color: var(--primary-emphasis); }
        .status { margin-left: auto; display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.8125rem; color: var(--muted); }
        .status-dot { width: 0.5rem; height: 0.5rem; border-radius: 50%; background: var(--muted); }
        .status[data-state="ok"] .status-dot { background: var(--success); }
        .status[data-state="error"] .status-dot { background: var(--danger); }

        /* Introduction */
        .intro { padding: 2.5rem 0 1.5rem; }
        .eyebrow { color: var(--accent); font-weight: 600; font-size: 0.8125rem; text-transform: uppercase; letter-spacing: 0.06em; }
        .intro h1 { font-size: 1.875rem; margin-top: 0.375rem; }
        .intro p { max-width: 46rem; color: var(--muted); margin: 0.75rem 0 0; }

        /* Indicateurs */
        .kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .kpi { padding: 1.25rem; }
        .kpi-label { color: var(--muted); font-size: 0.8125rem; font-weight: 500; }
        .kpi-value { color: var(--heading); font-size: 1.75rem; font-weight: 700; margin-top: 0.25rem; font-variant-numeric: tabular-nums; }
        .kpi-value.is-alert { color: var(--warning); }

        /* Cartes */
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); }
        .card-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem 1rem; padding: 1rem 1.25rem; border-bottom: 1px solid var(--border); }
        .card-header h2 { font-size: 1rem; }
        .card-header p { margin: 0.125rem 0 0; color: var(--muted); font-size: 0.8125rem; }
        .card-body { padding: 1.25rem; }
        .grid-2 { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 1.5rem; margin-bottom: 1.5rem; }

        /* Tableaux */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.75rem 1rem; text-align: left; border-bottom: 1px solid var(--border); }
        th, td.num { white-space: nowrap; }
        th { color: var(--muted); font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; background: var(--surface-muted); }
        tbody tr:last-child td { border-bottom: 0; }
        td.num { text-align: right; font-variant-numeric: tabular-nums; }
        .sku { color: var(--muted); font-family: var(--mono); font-size: 0.75rem; }
        .empty { padding: 2rem 1.25rem; text-align: center; color: var(--muted); }

        /* Jauge de remplissage par rapport au seuil */
        .gauge { width: 4rem; height: 0.375rem; border-radius: 1rem; background: var(--border); overflow: hidden; }
        .gauge span { display: block; height: 100%; background: var(--warning); }

        /* Badges */
        .badge { display: inline-block; padding: 0.125rem 0.5rem; border-radius: 0.375rem; font-size: 0.75rem; font-weight: 600; }
        .badge-ok { background: var(--success-subtle); color: var(--success); }
        .badge-low { background: var(--warning-subtle); color: var(--warning); }
        .method { font-family: var(--mono); min-width: 3.75rem; text-align: center; }
        .method-get { background: var(--info-subtle); color: var(--info); }
        .method-post { background: var(--success-subtle); color: var(--success); }
        .method-put { background: var(--primary-subtle); color: var(--primary-emphasis); }

        select {
            max-width: 100%;
            font: inherit; color: var(--text); background: var(--surface);
            border: 1px solid var(--border); border-radius: 0.5rem; padding: 0.375rem 0.75rem;
        }
        select:focus { outline: 2px solid var(--primary); outline-offset: 1px; }

        /* Référence des endpoints */
        .section-title { font-size: 1.25rem; margin: 2.5rem 0 1rem; }
        .endpoint-path { font-family: var(--mono); font-size: 0.8125rem; color: var(--heading); }
        .endpoint-desc { color: var(--muted); white-space: normal; }
        .group-row td { background: var(--surface-muted); color: var(--heading); font-weight: 600; font-size: 0.8125rem; }

        pre {
            margin: 0; padding: 1.25rem; overflow-x: auto;
            background: var(--surface-muted); border-radius: 0 0 var(--radius) var(--radius);
            color: var(--heading);
        }
        .codes { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .codes code { padding: 0.125rem 0.375rem; border-radius: 0.25rem; background: var(--surface-muted); border: 1px solid var(--border); }

        footer { padding: 2.5rem 0; color: var(--muted); font-size: 0.8125rem; }

        @media (max-width: 960px) {
            .kpis { grid-template-columns: repeat(2, 1fr); }
            .grid-2 { grid-template-columns: 1fr; }
            .nav { display: none; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="container">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark" aria-hidden="true">S</span>
                <span>Stock API<span class="brand-dot">.</span></span>
            </a>
            <nav class="nav" aria-label="Sections">
                <a href="#tableau-de-bord">Tableau de bord</a>
                <a href="#endpoints">Endpoints</a>
                <a href="#erreurs">Erreurs</a>
            </nav>
            <span class="status" data-state="ok">
                <span class="status-dot"></span>
                <span>Données au {{ now()->format('d/m/Y à H:i') }}</span>
            </span>
        </div>
    </header>

    <main class="container">
        <section class="intro">
            <div class="eyebrow">Laravel {{ app()->version() }} · SQLite</div>
            <h1>API REST de gestion de stock multi-magasins</h1>
            <p>
                Magasins, vendeurs, articles et stocks. Chaque approvisionnement, vente ou transfert
                est tracé dans un historique immuable. Le tableau de bord ci-dessous est calculé
                à l'affichage de la page, avec les mêmes requêtes que l'API.
            </p>
        </section>

        <section id="tableau-de-bord" aria-label="Tableau de bord">
            <div class="kpis">
                <div class="card kpi"><div class="kpi-label">Magasins</div><div class="kpi-value">{{ number_format($kpis['stores'], 0, ',', ' ') }}</div></div>
                <div class="card kpi"><div class="kpi-label">Articles au catalogue</div><div class="kpi-value">{{ number_format($kpis['articles'], 0, ',', ' ') }}</div></div>
                <div class="card kpi"><div class="kpi-label">Vendeurs actifs</div><div class="kpi-value">{{ number_format($kpis['activeSellers'], 0, ',', ' ') }}</div></div>
                <div class="card kpi"><div class="kpi-label">Alertes de stock bas</div><div class="kpi-value is-alert">{{ number_format($kpis['lowStocks'], 0, ',', ' ') }}</div></div>
            </div>

            <div class="grid-2">
                <article class="card">
                    <div class="card-header">
                        <div>
                            <h2>Alertes de stock bas</h2>
                            <p>Du manque le plus important au plus faible · <code>GET /api/stocks/low</code></p>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Magasin</th><th>Article</th><th class="num">Stock</th><th class="num">Seuil</th><th>Niveau</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($lowStocks as $stock)
                                    <tr>
                                        <td>{{ $stock->store->name }}</td>
                                        <td>{{ $stock->article->name }}<div class="sku">{{ $stock->article->sku }}</div></td>
                                        <td class="num">{{ $stock->quantity }}</td>
                                        <td class="num">{{ $stock->low_stock_threshold }}</td>
                                        <td>
                                            {{-- Remplissage par rapport au seuil : 0 % = rupture, 100 % = seuil atteint. --}}
                                            <div class="gauge"><span style="width: {{ min(100, (int) round($stock->quantity / $stock->low_stock_threshold * 100)) }}%"></span></div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="empty">Aucun stock sous son seuil.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </article>

                <article class="card">
                    <div class="card-header">
                        <div>
                            <h2>Stock par magasin</h2>
                            <p><code>GET /api/stores/{store}/stocks</code></p>
                        </div>
                        @if ($stores->isNotEmpty())
                            <form method="get" action="{{ route('home') }}#tableau-de-bord">
                                <select name="store" aria-label="Magasin" onchange="this.form.submit()">
                                    @foreach ($stores as $store)
                                        <option value="{{ $store->id }}" @selected($store->is($selectedStore))>{{ $store->name }} ({{ $store->code }})</option>
                                    @endforeach
                                </select>
                                <noscript><button type="submit">Afficher</button></noscript>
                            </form>
                        @endif
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Article</th><th class="num">Quantité</th><th class="num">Seuil</th><th>Statut</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($storeStocks as $stock)
                                    <tr>
                                        <td>{{ $stock->article->name }}<div class="sku">{{ $stock->article->sku }}</div></td>
                                        <td class="num">{{ $stock->quantity }}</td>
                                        <td class="num">{{ $stock->low_stock_threshold > 0 ? $stock->low_stock_threshold : '–' }}</td>
                                        <td>
                                            @if ($stock->isBelowThreshold())
                                                <span class="badge badge-low">Sous le seuil</span>
                                            @else
                                                <span class="badge badge-ok">OK</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="empty">Aucun article en stock dans ce magasin.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </article>
            </div>
        </section>

        <h2 class="section-title" id="endpoints">Endpoints</h2>
        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Méthode</th><th>Route</th><th>Description</th></tr></thead>
                    <tbody>
                        @foreach ($endpoints as $group => $routes)
                            <tr class="group-row"><td colspan="3">{{ $group }}</td></tr>
                            @foreach ($routes as [$method, $path, $description])
                                <tr>
                                    <td><span class="badge method method-{{ strtolower(explode('|', $method)[0]) }}">{{ $method }}</span></td>
                                    <td class="endpoint-path">{{ $path }}</td>
                                    <td class="endpoint-desc">{{ $description }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <h2 class="section-title" id="erreurs">Format des erreurs</h2>
        <div class="grid-2">
            <article class="card">
                <div class="card-header">
                    <div>
                        <h2>Une seule forme pour toutes les erreurs</h2>
                        <p>Le client teste <code>error.code</code>, jamais le libellé.</p>
                    </div>
                </div>
<pre>{
  "error": {
    "code": "INSUFFICIENT_STOCK",
    "message": "Stock insuffisant : 50 demandé(s), 27 disponible(s).",
    "details": {
      "store_id": 1,
      "article_id": 1,
      "requested": 50,
      "available": 27
    }
  }
}</pre>
            </article>
            <article class="card">
                <div class="card-header">
                    <div>
                        <h2>Codes d'erreur</h2>
                        <p>Toutes les routes exigent <code>Authorization: Bearer &lt;jeton&gt;</code>, sauf la connexion.</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>HTTP</th><th>Code</th><th>Cas</th></tr></thead>
                        <tbody>
                            <tr><td>409</td><td><code>INSUFFICIENT_STOCK</code></td><td class="endpoint-desc">Vente ou transfert au-delà du stock</td></tr>
                            <tr><td>422</td><td><code>SELLER_NOT_ALLOWED</code></td><td class="endpoint-desc">Vendeur d'un autre magasin ou désactivé</td></tr>
                            <tr><td>422</td><td><code>SAME_STORE_TRANSFER</code></td><td class="endpoint-desc">Source et destination identiques</td></tr>
                            <tr><td>422</td><td><code>VALIDATION_FAILED</code></td><td class="endpoint-desc">Données invalides, détail par champ</td></tr>
                            <tr><td>401</td><td><code>UNAUTHENTICATED</code></td><td class="endpoint-desc">Jeton absent, invalide ou expiré</td></tr>
                            <tr><td>401</td><td><code>INVALID_CREDENTIALS</code></td><td class="endpoint-desc">E-mail ou mot de passe incorrect</td></tr>
                            <tr><td>403</td><td><code>SELLER_INACTIVE</code></td><td class="endpoint-desc">Connexion d'un vendeur désactivé</td></tr>
                            <tr><td>429</td><td><code>TOO_MANY_REQUESTS</code></td><td class="endpoint-desc">Plus de 6 tentatives de connexion par minute</td></tr>
                            <tr><td>404</td><td><code>NOT_FOUND</code></td><td class="endpoint-desc">Ressource ou route introuvable</td></tr>
                            <tr><td>503</td><td><code>DATABASE_BUSY</code></td><td class="endpoint-desc">Base momentanément occupée, rien n'est écrit : réessayer</td></tr>
                            <tr><td>500</td><td><code>INTERNAL_ERROR</code></td><td class="endpoint-desc">Erreur inattendue, sans détail en production</td></tr>
                        </tbody>
                    </table>
                </div>
            </article>
        </div>
    </main>

    <footer class="container">
        Palette inspirée de la charte Kaisss · Collection de scénarios dans <code>collection/</code>
    </footer>

</body>
</html>
