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
        .card-header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.25rem; border-bottom: 1px solid var(--border); }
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
            <span class="status" id="api-status" role="status">
                <span class="status-dot"></span>
                <span data-status-label>Connexion à l'API…</span>
            </span>
        </div>
    </header>

    <main class="container">
        <section class="intro">
            <div class="eyebrow">Laravel {{ app()->version() }} · SQLite</div>
            <h1>API REST de gestion de stock multi-magasins</h1>
            <p>
                Magasins, vendeurs, articles et stocks. Chaque approvisionnement, vente ou transfert
                est tracé dans un historique immuable. Les données ci-dessous sont lues en direct
                depuis l'API.
            </p>
        </section>

        <section id="tableau-de-bord" aria-label="Tableau de bord">
            <div class="kpis">
                <div class="card kpi"><div class="kpi-label">Magasins</div><div class="kpi-value" data-kpi="stores">–</div></div>
                <div class="card kpi"><div class="kpi-label">Articles au catalogue</div><div class="kpi-value" data-kpi="articles">–</div></div>
                <div class="card kpi"><div class="kpi-label">Vendeurs actifs</div><div class="kpi-value" data-kpi="sellers">–</div></div>
                <div class="card kpi"><div class="kpi-label">Alertes de stock bas</div><div class="kpi-value is-alert" data-kpi="alerts">–</div></div>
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
                            <tbody id="alerts-body"><tr><td colspan="5" class="empty">Chargement…</td></tr></tbody>
                        </table>
                    </div>
                </article>

                <article class="card">
                    <div class="card-header">
                        <div>
                            <h2>Stock par magasin</h2>
                            <p><code>GET /api/stores/{store}/stocks</code></p>
                        </div>
                        <select id="store-select" aria-label="Magasin"></select>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Article</th><th class="num">Quantité</th><th class="num">Seuil</th><th>Statut</th></tr>
                            </thead>
                            <tbody id="stock-body"><tr><td colspan="4" class="empty">Chargement…</td></tr></tbody>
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
                <div class="card-header"><div><h2>Codes d'erreur</h2></div></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>HTTP</th><th>Code</th><th>Cas</th></tr></thead>
                        <tbody>
                            <tr><td>409</td><td><code>INSUFFICIENT_STOCK</code></td><td class="endpoint-desc">Vente ou transfert au-delà du stock</td></tr>
                            <tr><td>422</td><td><code>SELLER_NOT_ALLOWED</code></td><td class="endpoint-desc">Vendeur d'un autre magasin ou désactivé</td></tr>
                            <tr><td>422</td><td><code>SAME_STORE_TRANSFER</code></td><td class="endpoint-desc">Source et destination identiques</td></tr>
                            <tr><td>422</td><td><code>VALIDATION_FAILED</code></td><td class="endpoint-desc">Données invalides, détail par champ</td></tr>
                            <tr><td>404</td><td><code>NOT_FOUND</code></td><td class="endpoint-desc">Ressource ou route introuvable</td></tr>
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

    <script>
        /**
         * Tableau de bord : lit l'API en direct.
         * Tout texte venant de l'API est inséré avec textContent, jamais en HTML.
         */
        (() => {
            const statusEl = document.getElementById('api-status');
            const statusLabel = statusEl.querySelector('[data-status-label]');
            const storeSelect = document.getElementById('store-select');
            const numberFormat = new Intl.NumberFormat('fr-FR');

            async function getJson(path) {
                const response = await fetch(path, { headers: { Accept: 'application/json' } });
                if (!response.ok) {
                    throw new Error(`${response.status} sur ${path}`);
                }
                return response.json();
            }

            /** Crée un élément avec du texte et des classes facultatives. */
            function el(tag, text = '', className = '') {
                const node = document.createElement(tag);
                if (text !== '') node.textContent = text;
                if (className) node.className = className;
                return node;
            }

            /** Cellule « nom de l'article + SKU ». */
            function articleCell(article) {
                const td = el('td');
                td.append(el('div', article.name), el('div', article.sku, 'sku'));
                return td;
            }

            function emptyRow(tbody, colspan, message) {
                const td = el('td', message, 'empty');
                td.colSpan = colspan;
                const tr = el('tr');
                tr.append(td);
                tbody.replaceChildren(tr);
            }

            function setKpi(name, value) {
                document.querySelector(`[data-kpi="${name}"]`).textContent = numberFormat.format(value);
            }

            async function loadKpis() {
                const [stores, articles, sellers, alerts] = await Promise.all([
                    getJson('/api/stores?per_page=1'),
                    getJson('/api/articles?per_page=1'),
                    getJson('/api/sellers?is_active=1&per_page=1'),
                    getJson('/api/stocks/low?per_page=1'),
                ]);
                setKpi('stores', stores.meta.total);
                setKpi('articles', articles.meta.total);
                setKpi('sellers', sellers.meta.total);
                setKpi('alerts', alerts.meta.total);
            }

            async function loadAlerts() {
                const tbody = document.getElementById('alerts-body');
                const { data } = await getJson('/api/stocks/low?per_page=8');

                if (data.length === 0) {
                    emptyRow(tbody, 5, 'Aucun stock sous son seuil.');
                    return;
                }

                tbody.replaceChildren(...data.map((stock) => {
                    const tr = el('tr');
                    const gauge = el('div', '', 'gauge');
                    const fill = el('span');
                    fill.style.width = `${Math.round((stock.quantity / stock.low_stock_threshold) * 100)}%`;
                    gauge.append(fill);
                    const gaugeCell = el('td');
                    gaugeCell.append(gauge);

                    tr.append(
                        el('td', stock.store.name),
                        articleCell(stock.article),
                        el('td', numberFormat.format(stock.quantity), 'num'),
                        el('td', numberFormat.format(stock.low_stock_threshold), 'num'),
                        gaugeCell,
                    );
                    return tr;
                }));
            }

            async function loadStores() {
                const { data } = await getJson('/api/stores?per_page=100');
                storeSelect.replaceChildren(...data.map((store) => {
                    const option = el('option', `${store.name} (${store.code})`);
                    option.value = store.id;
                    return option;
                }));
                if (data.length > 0) {
                    await loadStoreStock(data[0].id);
                } else {
                    emptyRow(document.getElementById('stock-body'), 4, 'Aucun magasin.');
                }
            }

            async function loadStoreStock(storeId) {
                const tbody = document.getElementById('stock-body');
                const { data } = await getJson(`/api/stores/${encodeURIComponent(storeId)}/stocks?per_page=100`);

                if (data.length === 0) {
                    emptyRow(tbody, 4, 'Aucun article en stock dans ce magasin.');
                    return;
                }

                tbody.replaceChildren(...data.map((stock) => {
                    const tr = el('tr');
                    const statusCell = el('td');
                    statusCell.append(stock.is_low_stock
                        ? el('span', 'Sous le seuil', 'badge badge-low')
                        : el('span', 'OK', 'badge badge-ok'));

                    tr.append(
                        articleCell(stock.article),
                        el('td', numberFormat.format(stock.quantity), 'num'),
                        el('td', stock.low_stock_threshold > 0 ? numberFormat.format(stock.low_stock_threshold) : '–', 'num'),
                        statusCell,
                    );
                    return tr;
                }));
            }

            storeSelect.addEventListener('change', () => {
                loadStoreStock(storeSelect.value).catch(showError);
            });

            function showError(error) {
                statusEl.dataset.state = 'error';
                statusLabel.textContent = 'API injoignable';
                console.error(error);
            }

            Promise.all([loadKpis(), loadAlerts(), loadStores()])
                .then(() => {
                    statusEl.dataset.state = 'ok';
                    statusLabel.textContent = 'API en ligne';
                })
                .catch(showError);
        })();
    </script>
</body>
</html>
