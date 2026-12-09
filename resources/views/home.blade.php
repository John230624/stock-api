<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} · API de gestion de stock</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    {{--
        Système visuel : palette chaude (crème, encre, terracotta) et petit jeu de composants
        partagés (boutons, champs, cartes, tableaux, badges, blocs de code).
        Titres en serif (Lora), interface en sans-serif (Poppins), replis sur les polices système.
        Feuille de style intégrée : la page ne demande ni npm ni étape de build.
    --}}
    <style>
        :root {
            /* Neutres */
            --bg: #faf9f5;
            --surface: #ffffff;
            --surface-sunken: #f5f4ed;
            --border: #e8e6dc;
            --border-strong: #d6d3c6;
            --ink: #141413;
            --text: #3d3d3a;
            --muted: #6b6a64;

            /* Accent terracotta. --accent-strong porte un texte blanc (contraste 5:1). */
            --accent: #d97757;
            --accent-strong: #b05730;
            --accent-strong-hover: #974a29;
            --accent-on: #ffffff;
            --accent-soft: #f6e7df;
            --accent-text: #a4502d;

            /* Statuts */
            --success-text: #56673f;
            --success-soft: #eaeee2;
            --warning-text: #a4502d;
            --warning-soft: #f8e6dd;
            --info-text: #3c6a96;
            --info-soft: #e5edf5;
            --neutral-soft: #efede5;

            --shadow-sm: 0 1px 2px rgba(20, 20, 19, 0.05);
            --focus: 0 0 0 3px rgba(217, 119, 87, 0.35);
            --radius-sm: 6px;
            --radius: 8px;
            --radius-lg: 14px;

            --font-ui: "Poppins", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            --font-display: "Lora", Georgia, "Times New Roman", serif;
            --font-mono: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
            color-scheme: light;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #262624;
                --surface: #30302e;
                --surface-sunken: #1f1e1d;
                --border: #3e3d39;
                --border-strong: #52514b;
                --ink: #faf9f5;
                --text: #d6d4cb;
                --muted: #a3a198;

                /* En sombre, le terracotta clair porte un texte foncé (contraste 6:1). */
                --accent-strong: #d97757;
                --accent-strong-hover: #e48c6f;
                --accent-on: #1f1e1d;
                --accent-soft: #46302a;
                --accent-text: #eb9a7d;

                --success-text: #a9bd8c;
                --success-soft: #333a2a;
                --warning-text: #eb9a7d;
                --warning-soft: #46302a;
                --info-text: #9ec0e3;
                --info-soft: #2a3542;
                --neutral-soft: #3a3935;

                --shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.3);
                color-scheme: dark;
            }
        }

        /* Base */
        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        [id] { scroll-margin-top: 5.5rem; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: var(--font-ui);
            font-size: 0.9375rem;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3 { color: var(--ink); margin: 0; line-height: 1.25; font-weight: 600; }
        p { margin: 0; }
        a { color: var(--accent-text); text-underline-offset: 3px; }
        code, pre, kbd { font-family: var(--font-mono); font-size: 0.8125rem; }
        :focus-visible { outline: none; box-shadow: var(--focus); border-radius: var(--radius-sm); }
        .container { max-width: 1180px; margin: 0 auto; padding: 0 1.5rem; }
        .muted { color: var(--muted); }
        .visually-hidden { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

        /* Boutons */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            height: 2.5rem; padding: 0 1rem;
            border: 1px solid transparent; border-radius: var(--radius);
            font: 500 0.875rem/1 var(--font-ui); text-decoration: none; white-space: nowrap;
            cursor: pointer; transition: background-color 120ms ease, border-color 120ms ease, color 120ms ease;
        }
        .btn svg { width: 1rem; height: 1rem; flex: none; }
        .btn-primary { background: var(--accent-strong); color: var(--accent-on); }
        .btn-primary:hover { background: var(--accent-strong-hover); }
        .btn-secondary { background: var(--surface); color: var(--ink); border-color: var(--border-strong); box-shadow: var(--shadow-sm); }
        .btn-secondary:hover { background: var(--surface-sunken); }
        .btn-ghost { background: transparent; color: var(--muted); }
        .btn-ghost:hover { background: var(--neutral-soft); color: var(--ink); }
        .btn-sm { height: 2rem; padding: 0 0.625rem; font-size: 0.8125rem; border-radius: var(--radius-sm); }

        /* Champ de sélection */
        .select {
            appearance: none; max-width: 100%;
            height: 2.25rem; padding: 0 2.25rem 0 0.75rem;
            border: 1px solid var(--border-strong); border-radius: var(--radius);
            background: var(--surface) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' stroke='%236b6a64' stroke-width='1.6' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m4 6 4 4 4-4'/%3E%3C/svg%3E") no-repeat right 0.625rem center;
            color: var(--ink); font: 400 0.875rem var(--font-ui); cursor: pointer;
        }
        .select:hover { border-color: var(--muted); }

        /* Badges et étiquettes */
        .badge {
            display: inline-flex; align-items: center; gap: 0.375rem;
            padding: 0.125rem 0.5rem; border-radius: 999px;
            font-size: 0.75rem; font-weight: 500; line-height: 1.5; white-space: nowrap;
        }
        .badge::before { content: ""; width: 0.375rem; height: 0.375rem; border-radius: 50%; background: currentColor; }
        .badge-success { background: var(--success-soft); color: var(--success-text); }
        .badge-warning { background: var(--warning-soft); color: var(--warning-text); }
        .badge-neutral { background: var(--neutral-soft); color: var(--muted); }
        .badge-neutral::before { display: none; }
        .method {
            display: inline-block; min-width: 4.25rem; padding: 0.125rem 0.5rem; border-radius: var(--radius-sm);
            font: 600 0.6875rem/1.6 var(--font-mono); text-align: center; letter-spacing: 0.02em;
        }
        .method-get { background: var(--info-soft); color: var(--info-text); }
        .method-post { background: var(--success-soft); color: var(--success-text); }
        .method-put, .method-patch { background: var(--accent-soft); color: var(--accent-text); }
        .code-tag {
            padding: 0.0625rem 0.375rem; border: 1px solid var(--border); border-radius: var(--radius-sm);
            background: var(--surface-sunken); color: var(--ink); font-family: var(--font-mono); font-size: 0.75rem;
        }

        /* En-tête */
        .topbar {
            position: sticky; top: 0; z-index: 20;
            background: var(--bg);
            border-bottom: 1px solid var(--border);
        }
        .topbar .container { display: flex; align-items: center; gap: 2rem; height: 4rem; }
        .brand { display: inline-flex; align-items: center; gap: 0.625rem; color: var(--ink); font-weight: 600; text-decoration: none; }
        .brand-mark {
            display: grid; place-items: center; width: 2rem; height: 2rem;
            border-radius: var(--radius); background: var(--accent-strong); color: var(--accent-on);
        }
        .brand-mark svg { width: 1.125rem; height: 1.125rem; }
        .nav { display: flex; gap: 0.25rem; }
        .nav a { padding: 0.375rem 0.75rem; border-radius: var(--radius); color: var(--muted); font-size: 0.875rem; font-weight: 500; text-decoration: none; }
        .nav a:hover { background: var(--neutral-soft); color: var(--ink); }
        .topbar-actions { margin-left: auto; display: flex; align-items: center; gap: 0.75rem; }

        /* Introduction */
        .hero { padding: 4rem 0 2.5rem; }
        .hero-grid { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); gap: 3rem; align-items: center; }
        .preview { box-shadow: 0 1px 2px rgba(20, 20, 19, 0.04), 0 12px 32px rgba(20, 20, 19, 0.07); }
        .preview-head { display: flex; align-items: center; gap: 0.625rem; padding: 0.875rem 1.125rem; border-bottom: 1px solid var(--border); }
        .preview-head .path { overflow: hidden; text-overflow: ellipsis; }
        .preview-head .badge { margin-left: auto; }
        .preview-label { padding: 0.75rem 1.125rem 0; color: var(--muted); font-size: 0.75rem; font-weight: 500; }
        .preview pre { margin: 0; padding: 0.5rem 1.125rem 1rem; color: var(--ink); font-size: 0.78rem; line-height: 1.7; white-space: pre-wrap; overflow-wrap: anywhere; }
        .preview-divider { border-top: 1px dashed var(--border); }
        .eyebrow {
            display: inline-flex; align-items: center; gap: 0.5rem;
            padding: 0.25rem 0.75rem; border: 1px solid var(--border); border-radius: 999px;
            background: var(--surface); color: var(--muted); font-size: 0.8125rem; font-weight: 500;
        }
        .eyebrow-dot { width: 0.5rem; height: 0.5rem; border-radius: 50%; background: var(--accent); }
        .hero h1 {
            margin-top: 1.25rem; max-width: 42rem;
            font-family: var(--font-display); font-size: clamp(2rem, 4vw, 2.875rem); font-weight: 500; letter-spacing: -0.01em;
        }
        .hero .lead { margin-top: 1rem; max-width: 40rem; font-size: 1.0625rem; color: var(--muted); }
        .hero-actions { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 2rem; }
        .features { display: flex; flex-wrap: wrap; gap: 0.5rem 1.75rem; margin-top: 2rem; color: var(--muted); font-size: 0.875rem; }
        .features span { display: inline-flex; align-items: center; gap: 0.5rem; }
        .features svg { width: 1rem; height: 1rem; color: var(--accent); }

        /* Sections */
        .section { padding: 2.5rem 0; }
        .section-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; }
        .section-head h2 { font-family: var(--font-display); font-size: 1.5rem; font-weight: 500; }
        .section-head p { margin-top: 0.25rem; color: var(--muted); font-size: 0.9375rem; }
        .legend { display: inline-flex; align-items: center; gap: 0.375rem; color: var(--muted); font-size: 0.8125rem; }

        /* Cartes */
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); overflow: hidden; }
        .card-head {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem 1rem;
            padding: 1.125rem 1.25rem; border-bottom: 1px solid var(--border);
        }
        .card-head h3 { font-size: 1rem; }
        .card-head p { margin-top: 0.125rem; color: var(--muted); font-size: 0.8125rem; }
        .card-head code { color: var(--muted); }
        .card-body { padding: 1.25rem; }
        .grid { display: grid; gap: 1.25rem; }
        .grid + .grid { margin-top: 1.25rem; }
        .grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }

        /* Indicateurs */
        .stat { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: 1.25rem; }
        .stat-label { color: var(--muted); font-size: 0.8125rem; font-weight: 500; }
        .stat-value { margin-top: 0.5rem; color: var(--ink); font-family: var(--font-display); font-size: 2rem; font-weight: 500; line-height: 1; font-variant-numeric: tabular-nums; }
        .stat-icon { display: grid; place-items: center; width: 2.25rem; height: 2.25rem; border-radius: var(--radius); background: var(--surface-sunken); color: var(--muted); }
        .stat-icon svg { width: 1.125rem; height: 1.125rem; }
        .stat.is-alert .stat-icon { background: var(--warning-soft); color: var(--warning-text); }
        .stat.is-alert .stat-value { color: var(--warning-text); }

        /* Tableaux */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
        th, td { padding: 0.75rem 1.25rem; text-align: left; vertical-align: middle; border-bottom: 1px solid var(--border); }
        th { background: var(--surface-sunken); color: var(--muted); font-size: 0.75rem; font-weight: 500; white-space: nowrap; }
        tbody tr:last-child td { border-bottom: 0; }
        tbody tr:not(.group-row):hover td { background: color-mix(in srgb, var(--surface-sunken) 55%, transparent); }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .cell-title { color: var(--ink); font-weight: 500; }
        .cell-sub { color: var(--muted); font-family: var(--font-mono); font-size: 0.75rem; }
        .empty { padding: 2.5rem 1.25rem; text-align: center; color: var(--muted); }
        .group-row td { padding-top: 1.25rem; color: var(--ink); font-weight: 600; font-size: 0.8125rem; }
        .path { color: var(--ink); font-family: var(--font-mono); font-size: 0.8125rem; white-space: nowrap; }
        .lock { display: inline-flex; vertical-align: -2px; margin-left: 0.375rem; color: var(--muted); }
        .lock svg { width: 0.875rem; height: 0.875rem; }

        /* Jauge de remplissage par rapport au seuil */
        .meter { display: flex; align-items: center; gap: 0.625rem; }
        .meter-track { flex: 1; min-width: 4rem; height: 0.375rem; border-radius: 999px; background: var(--neutral-soft); overflow: hidden; }
        .meter-fill { display: block; height: 100%; border-radius: 999px; background: var(--accent); }
        .meter-label { min-width: 2.75rem; color: var(--muted); font-size: 0.75rem; text-align: right; font-variant-numeric: tabular-nums; }

        /* Étapes et blocs de code */
        .step { display: flex; flex-direction: column; gap: 1rem; padding: 1.25rem; }
        .step-head { display: flex; align-items: center; gap: 0.75rem; }
        .step-number {
            display: grid; place-items: center; flex: none; width: 1.75rem; height: 1.75rem; border-radius: 50%;
            background: var(--accent-soft); color: var(--accent-text); font-size: 0.8125rem; font-weight: 600;
        }
        .step h3 { font-size: 1rem; }
        .step p, .step li { color: var(--muted); font-size: 0.875rem; }
        .step strong { color: var(--ink); font-weight: 500; }
        .step ol { margin: 0; padding-left: 1.125rem; display: grid; gap: 0.5rem; }
        .step kbd { padding: 0.0625rem 0.375rem; border: 1px solid var(--border-strong); border-bottom-width: 2px; border-radius: 4px; background: var(--surface-sunken); color: var(--ink); font-size: 0.75rem; }
        .code-block { border: 1px solid var(--border); border-radius: var(--radius); background: var(--surface-sunken); overflow: hidden; }
        .code-head {
            display: flex; align-items: center; justify-content: space-between;
            padding: 0.25rem 0.25rem 0.25rem 0.875rem; border-bottom: 1px solid var(--border);
            color: var(--muted); font-size: 0.75rem; font-weight: 500;
        }
        .code-block pre { margin: 0; padding: 0.875rem 1rem; overflow-x: auto; color: var(--ink); line-height: 1.7; }
        .code-head .btn[data-copied] { color: var(--success-text); }
        .json-key { color: var(--info-text); }
        .json-string { color: var(--accent-text); }
        .json-number { color: var(--success-text); }

        footer { margin-top: 2rem; padding: 2rem 0 3rem; border-top: 1px solid var(--border); color: var(--muted); font-size: 0.8125rem; }
        footer .container { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1rem; }

        @media (max-width: 1024px) {
            .hero-grid { grid-template-columns: minmax(0, 1fr); gap: 2rem; }
            .grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .grid-3, .grid-2 { grid-template-columns: minmax(0, 1fr); }
        }
        @media (max-width: 720px) {
            .nav, .topbar-actions .btn { display: none; }
            .hero { padding-top: 2.5rem; }
            th, td { padding: 0.625rem 0.875rem; }
        }
        @media (max-width: 420px) {
            .grid-4 { grid-template-columns: minmax(0, 1fr); }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .btn { transition: none; }
        }
    </style>
</head>
<body>
    {{-- Icônes réutilisées, déclarées une seule fois. --}}
    <svg width="0" height="0" style="position: absolute" aria-hidden="true">
        <defs>
            <symbol id="i-box" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="m3 8 9 5 9-5"/><path d="M12 13v8"/></symbol>
            <symbol id="i-store" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10v10h16V10"/><path d="M3 10 5 4h14l2 6"/><path d="M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M10 20v-5h4v5"/></symbol>
            <symbol id="i-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18.5 14.5A6.5 6.5 0 0 1 21.5 20"/></symbol>
            <symbol id="i-alert" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4"/><path d="M12 17h.01"/></symbol>
            <symbol id="i-lock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></symbol>
            <symbol id="i-history" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></symbol>
            <symbol id="i-bolt" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/></symbol>
            <symbol id="i-copy" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/></symbol>
            <symbol id="i-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></symbol>
            <symbol id="i-book" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5V5a2 2 0 0 1 2-2h14v16H6a2 2 0 0 0-2 2.5Z"/><path d="M8 7h8"/></symbol>
        </defs>
    </svg>

    <header class="topbar">
        <div class="container">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark"><svg aria-hidden="true"><use href="#i-box"/></svg></span>
                <span>Stock API</span>
            </a>
            <nav class="nav" aria-label="Sections">
                <a href="#apercu">Aperçu</a>
                <a href="#demarrer">Démarrer</a>
                <a href="#endpoints">Endpoints</a>
                <a href="#erreurs">Erreurs</a>
            </nav>
            <div class="topbar-actions">
                <span class="badge badge-success">API en service</span>
                <a class="btn btn-secondary btn-sm" href="#demarrer">
                    <svg aria-hidden="true"><use href="#i-book"/></svg>Guide
                </a>
            </div>
        </div>
    </header>

    <main>
        <section class="hero">
            <div class="container hero-grid">
                <div>
                <span class="eyebrow"><span class="eyebrow-dot"></span>Laravel {{ app()->version() }} · PHP {{ PHP_MAJOR_VERSION }}.{{ PHP_MINOR_VERSION }} · SQLite</span>
                <h1>API REST de gestion de stock multi-magasins</h1>
                <p class="lead">
                    Magasins, vendeurs, articles et stocks. Chaque approvisionnement, vente ou transfert
                    est réalisé par un vendeur authentifié et tracé dans un historique immuable.
                </p>
                <div class="hero-actions">
                    <a class="btn btn-primary" href="#demarrer">Démarrer<svg aria-hidden="true"><use href="#i-arrow"/></svg></a>
                    <a class="btn btn-secondary" href="#endpoints">Référence des endpoints</a>
                </div>
                <div class="features">
                    <span><svg aria-hidden="true"><use href="#i-lock"/></svg>Authentification par jeton</span>
                    <span><svg aria-hidden="true"><use href="#i-history"/></svg>Historique immuable</span>
                    <span><svg aria-hidden="true"><use href="#i-bolt"/></svg>Cohérent sous accès simultanés</span>
                </div>
                </div>

                {{-- Exemple d'échange, purement illustratif. --}}
                <div class="card preview" aria-label="Exemple de requête de vente">
                    <div class="preview-head">
                        <span class="method method-post">POST</span>
                        <span class="path">/api/stock-operations/sale</span>
                        <span class="badge badge-success">201</span>
                    </div>
                    <div class="preview-label">Requête · Authorization: Bearer &lt;jeton&gt;</div>
<pre>{
  <span class="json-key">"store_id"</span>: <span class="json-number">1</span>,
  <span class="json-key">"article_id"</span>: <span class="json-number">1</span>,
  <span class="json-key">"quantity"</span>: <span class="json-number">3</span>
}</pre>
                    <div class="preview-divider"></div>
                    <div class="preview-label">Réponse</div>
<pre>{
  <span class="json-key">"data"</span>: {
    <span class="json-key">"type"</span>: <span class="json-string">"sale"</span>,
    <span class="json-key">"seller"</span>: { <span class="json-key">"first_name"</span>: <span class="json-string">"Awa"</span>, … },
    <span class="json-key">"movements"</span>: [{
      <span class="json-key">"type"</span>: <span class="json-string">"out"</span>,
      <span class="json-key">"quantity"</span>: <span class="json-number">3</span>,
      <span class="json-key">"stock_after"</span>: <span class="json-number">37</span>
    }]
  }
}</pre>
                </div>
            </div>
        </section>

        <section class="section" id="apercu" aria-labelledby="apercu-titre">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="apercu-titre">Aperçu du stock</h2>
                        <p>Calculé à l'affichage de la page, avec les mêmes requêtes que l'API · {{ now()->format('d/m/Y à H:i') }}</p>
                    </div>
                </div>

                <div class="grid grid-4">
                    <div class="card stat">
                        <div><div class="stat-label">Magasins</div><div class="stat-value">{{ number_format($kpis['stores'], 0, ',', ' ') }}</div></div>
                        <span class="stat-icon"><svg aria-hidden="true"><use href="#i-store"/></svg></span>
                    </div>
                    <div class="card stat">
                        <div><div class="stat-label">Articles au catalogue</div><div class="stat-value">{{ number_format($kpis['articles'], 0, ',', ' ') }}</div></div>
                        <span class="stat-icon"><svg aria-hidden="true"><use href="#i-box"/></svg></span>
                    </div>
                    <div class="card stat">
                        <div><div class="stat-label">Vendeurs actifs</div><div class="stat-value">{{ number_format($kpis['activeSellers'], 0, ',', ' ') }}</div></div>
                        <span class="stat-icon"><svg aria-hidden="true"><use href="#i-users"/></svg></span>
                    </div>
                    <div class="card stat {{ $kpis['lowStocks'] > 0 ? 'is-alert' : '' }}">
                        <div><div class="stat-label">Alertes de stock bas</div><div class="stat-value">{{ number_format($kpis['lowStocks'], 0, ',', ' ') }}</div></div>
                        <span class="stat-icon"><svg aria-hidden="true"><use href="#i-alert"/></svg></span>
                    </div>
                </div>

                <div class="grid grid-2">
                    <article class="card">
                        <div class="card-head">
                            <div>
                                <h3>Alertes de stock bas</h3>
                                <p>Du manque le plus important au plus faible · <code>GET /api/stocks/low</code></p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr><th>Article · magasin</th><th class="num">Stock / seuil</th><th style="width: 34%">Niveau</th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($lowStocks as $stock)
                                        @php($fill = min(100, (int) round($stock->quantity / $stock->low_stock_threshold * 100)))
                                        <tr>
                                            <td><div class="cell-title">{{ $stock->article->name }}</div><div class="muted" style="font-size: 0.8125rem">{{ $stock->store->name }}</div></td>
                                            <td class="num"><span class="cell-title">{{ $stock->quantity }}</span> <span class="muted">/ {{ $stock->low_stock_threshold }}</span></td>
                                            <td>
                                                {{-- Remplissage par rapport au seuil : 0 % = rupture, 100 % = seuil atteint. --}}
                                                <div class="meter" title="{{ $fill }} % du seuil">
                                                    <span class="meter-track"><span class="meter-fill" style="width: {{ $fill }}%"></span></span>
                                                    <span class="meter-label">{{ $fill }} %</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="empty">Aucun stock sous son seuil.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </article>

                    <article class="card">
                        <div class="card-head">
                            <div>
                                <h3>Stock par magasin</h3>
                                <p><code>GET /api/stores/{store}/stocks</code></p>
                            </div>
                            @if ($stores->isNotEmpty())
                                <form method="get" action="{{ route('home') }}#apercu" data-autosubmit>
                                    <label class="visually-hidden" for="store">Magasin</label>
                                    <select class="select" id="store" name="store">
                                        @foreach ($stores as $store)
                                            <option value="{{ $store->id }}" @selected($store->is($selectedStore))>{{ $store->name }} · {{ $store->code }}</option>
                                        @endforeach
                                    </select>
                                    <noscript><button class="btn btn-secondary btn-sm" type="submit">Afficher</button></noscript>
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
                                            <td><div class="cell-title">{{ $stock->article->name }}</div><div class="cell-sub">{{ $stock->article->sku }}</div></td>
                                            <td class="num cell-title">{{ $stock->quantity }}</td>
                                            <td class="num muted">{{ $stock->low_stock_threshold > 0 ? $stock->low_stock_threshold : '—' }}</td>
                                            <td>
                                                @if ($stock->isBelowThreshold())
                                                    <span class="badge badge-warning">Sous le seuil</span>
                                                @elseif ($stock->low_stock_threshold === 0)
                                                    <span class="badge badge-neutral">Sans seuil</span>
                                                @else
                                                    <span class="badge badge-success">Suffisant</span>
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
            </div>
        </section>

        <section class="section" id="demarrer" aria-labelledby="demarrer-titre">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="demarrer-titre">Démarrer</h2>
                        <p>De l'installation au rejeu des scénarios, en trois étapes.</p>
                    </div>
                </div>

                <div class="grid grid-3">
                    <article class="card step">
                        <div class="step-head"><span class="step-number">1</span><h3>Installer et lancer</h3></div>
                        <p>PHP 8.4 et Composer suffisent. Les données de démonstration sont chargées avec la base.</p>
                        <div class="code-block">
                            <div class="code-head">
                                <span>Terminal</span>
                                <button class="btn btn-ghost btn-sm" type="button" data-copy="code-install"><svg aria-hidden="true"><use href="#i-copy"/></svg><span>Copier</span></button>
                            </div>
                            <pre id="code-install">composer install
php -r "copy('.env.example', '.env');"
php artisan key:generate
php -r "touch('database/database.sqlite');"
php artisan migrate --seed
php artisan serve</pre>
                        </div>
                    </article>

                    <article class="card step">
                        <div class="step-head"><span class="step-number">2</span><h3>Obtenir un jeton</h3></div>
                        <p>Toutes les routes, sauf la connexion, exigent <span class="code-tag">Authorization: Bearer &lt;jeton&gt;</span>.</p>
                        <div class="code-block">
                            <div class="code-head">
                                <span>cURL</span>
                                <button class="btn btn-ghost btn-sm" type="button" data-copy="code-login"><svg aria-hidden="true"><use href="#i-copy"/></svg><span>Copier</span></button>
                            </div>
                            <pre id="code-login">curl -X POST {{ url('/api/auth/login') }} \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"{{ $demoAccount['email'] }}","password":"{{ $demoAccount['password'] }}"}'</pre>
                        </div>
                        <p>Le jeton est valable 8 heures. Comptes de démonstration : voir le README.</p>
                    </article>

                    <article class="card step">
                        <div class="step-head"><span class="step-number">3</span><h3>Rejouer les scénarios</h3></div>
                        <ol>
                            <li>Dans Bruno : <strong>Open Collection</strong>, puis le dossier <span class="code-tag">collection/</span> du projet.</li>
                            <li>En haut à droite, choisir l'environnement <strong>Local</strong>.</li>
                            <li>Clic droit sur le dossier <strong>scenarios</strong>, puis <strong>Run</strong>, puis <strong>Run Collection</strong>.</li>
                            <li>Chaque requête affiche ses vérifications. Pour une seule requête : <kbd>Ctrl</kbd> + <kbd>Entrée</kbd>.</li>
                        </ol>
                        <p>La collection est rejouable sans réinitialiser la base.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="section" id="endpoints" aria-labelledby="endpoints-titre">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="endpoints-titre">Endpoints</h2>
                        <p>Préfixe <span class="code-tag">/api</span>. Les listes acceptent <span class="code-tag">per_page</span> (1 à 100) et <span class="code-tag">page</span>.</p>
                    </div>
                    <span class="legend"><span class="lock" style="margin: 0"><svg aria-hidden="true"><use href="#i-lock"/></svg></span>Jeton requis</span>
                </div>
                <div class="card">
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th style="width: 7rem">Méthode</th><th>Route</th><th>Description</th></tr></thead>
                            <tbody>
                                @foreach ($endpoints as $group => $routes)
                                    <tr class="group-row"><td colspan="3">{{ $group }}</td></tr>
                                    @foreach ($routes as [$method, $path, $description])
                                        <tr>
                                            <td><span class="method method-{{ strtolower(explode('|', $method)[0]) }}">{{ $method }}</span></td>
                                            <td class="path">
                                                {{ $path }}
                                                {{-- Seule la connexion est publique. --}}
                                                @if ($path !== '/api/auth/login')
                                                    <span class="lock" title="Jeton requis"><svg role="img" aria-label="Jeton requis"><use href="#i-lock"/></svg></span>
                                                @endif
                                            </td>
                                            <td class="muted">{{ $description }}</td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <section class="section" id="erreurs" aria-labelledby="erreurs-titre">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="erreurs-titre">Format des erreurs</h2>
                        <p>Une seule forme pour toutes les erreurs. Le client se fie à <span class="code-tag">error.code</span>, jamais au message.</p>
                    </div>
                </div>
                <div class="grid grid-2">
                    <article class="card">
                        <div class="card-head"><div><h3>Exemple · vente au-delà du stock</h3><p>HTTP 409</p></div></div>
                        <div class="card-body">
                            <div class="code-block">
                                <div class="code-head" style="padding-block: 0.5rem"><span>Réponse JSON</span></div>
<pre>{
  <span class="json-key">"error"</span>: {
    <span class="json-key">"code"</span>: <span class="json-string">"INSUFFICIENT_STOCK"</span>,
    <span class="json-key">"message"</span>: <span class="json-string">"Stock insuffisant : 50 demandé(s), 27 disponible(s)."</span>,
    <span class="json-key">"details"</span>: {
      <span class="json-key">"store_id"</span>: <span class="json-number">1</span>,
      <span class="json-key">"article_id"</span>: <span class="json-number">1</span>,
      <span class="json-key">"requested"</span>: <span class="json-number">50</span>,
      <span class="json-key">"available"</span>: <span class="json-number">27</span>
    }
  }
}</pre>
                            </div>
                        </div>
                    </article>
                    <article class="card">
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>HTTP</th><th>Code</th><th>Cas</th></tr></thead>
                                <tbody>
                                    @foreach ([
                                        ['409', 'INSUFFICIENT_STOCK', 'Vente ou transfert au-delà du stock'],
                                        ['422', 'SELLER_NOT_ALLOWED', "Vendeur d'un autre magasin ou désactivé"],
                                        ['422', 'SAME_STORE_TRANSFER', 'Source et destination identiques'],
                                        ['422', 'VALIDATION_FAILED', 'Données invalides, détail par champ'],
                                        ['401', 'UNAUTHENTICATED', 'Jeton absent, invalide ou expiré'],
                                        ['401', 'INVALID_CREDENTIALS', 'E-mail ou mot de passe incorrect'],
                                        ['403', 'SELLER_INACTIVE', "Connexion d'un vendeur désactivé"],
                                        ['404', 'NOT_FOUND', 'Ressource ou route introuvable'],
                                        ['429', 'TOO_MANY_REQUESTS', 'Plus de 6 tentatives de connexion par minute'],
                                        ['503', 'DATABASE_BUSY', "Base occupée, rien n'est écrit : réessayer"],
                                        ['500', 'INTERNAL_ERROR', 'Erreur inattendue, sans détail en production'],
                                    ] as [$status, $code, $case])
                                        <tr>
                                            <td class="cell-title">{{ $status }}</td>
                                            <td><span class="code-tag">{{ $code }}</span></td>
                                            <td class="muted">{{ $case }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <span>Stock API · API REST de gestion de stock multi-magasins</span>
            <span>Scénarios rejouables dans <span class="code-tag">collection/</span></span>
        </div>
    </footer>

    <script>
        // Petites interactions, sans dépendance : copie des blocs de code et sélecteur de magasin.
        document.querySelectorAll('[data-copy]').forEach((button) => {
            const label = button.querySelector('span');

            button.addEventListener('click', async () => {
                const code = document.getElementById(button.dataset.copy);
                try {
                    await navigator.clipboard.writeText(code.textContent);
                    button.dataset.copied = '';
                    label.textContent = 'Copié';
                    setTimeout(() => {
                        delete button.dataset.copied;
                        label.textContent = 'Copier';
                    }, 1500);
                } catch {
                    // Presse-papiers indisponible (page non sécurisée) : on sélectionne le texte.
                    window.getSelection().selectAllChildren(code);
                }
            });
        });

        document.querySelectorAll('form[data-autosubmit] select').forEach((select) => {
            select.addEventListener('change', () => select.form.submit());
        });
    </script>
</body>
</html>
