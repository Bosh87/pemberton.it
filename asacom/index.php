<?php
declare(strict_types=1);

/*
 * Libreria privata di schemi Mermaid.
 * Inserisci i file .txt nella cartella /documenti.
 * Formato riconosciuto:
 * Blocco 1 — Titolo
 * graph TD
 *   A["..."] --> B["..."]
 */

// Chiede ai motori di ricerca di non indicizzare questa pagina.
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet', true);

$documentsDir = __DIR__ . DIRECTORY_SEPARATOR . 'documenti';
$files = [];

if (is_dir($documentsDir)) {
    foreach (scandir($documentsDir) ?: [] as $filename) {
        if ($filename === '.' || $filename === '..') {
            continue;
        }

        $path = $documentsDir . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path) && strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'txt') {
            $files[] = $filename;
        }
    }
}
natcasesort($files);
$files = array_values($files);

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function parseMermaidBlocks(string $content): array {
    $lines = preg_split('/\R/u', $content) ?: [];
    $blocks = [];
    $currentTitle = null;
    $currentGraph = [];
    $insideGraph = false;

    $flush = static function () use (&$blocks, &$currentTitle, &$currentGraph): void {
        if ($currentGraph) {
            $code = trim(implode("\n", $currentGraph));
            if ($code !== '') {
                $blocks[] = [
                    'title' => $currentTitle ?: 'Schema ' . (count($blocks) + 1),
                    'code' => $code,
                ];
            }
        }
        $currentGraph = [];
        $insideGraph = false;
    };

    foreach ($lines as $line) {
        $trimmed = trim($line);

        // Riconosce titoli come "Blocco 1 — Titolo" o "Blocco 1 - Titolo".
        if (preg_match('/^Blocco\s+\d+\s*[—–-]\s*(.+)$/iu', $trimmed, $match)) {
            $flush();
            $currentTitle = trim($match[1]);
            continue;
        }

        // Supporta anche file con diagrammi Mermaid senza titolo.
        if (preg_match('/^(graph|flowchart|sequenceDiagram|classDiagram|stateDiagram(?:-v2)?|erDiagram|journey|gantt|pie|mindmap|timeline|gitGraph)\b/i', $trimmed)) {
            if ($insideGraph) {
                $flush();
            }
            $insideGraph = true;
            $currentGraph[] = $trimmed;
            continue;
        }

        if ($insideGraph) {
            // Le righe vuote interne vengono conservate; righe di testo fuori dal diagramma no.
            $currentGraph[] = $line;
        }
    }

    $flush();
    return $blocks;
}

$selected = isset($_GET['file']) ? (string)$_GET['file'] : '';
$selected = basename($selected); // Evita percorsi o traversal.
$validSelected = in_array($selected, $files, true) ? $selected : ($files[0] ?? '');
$blocks = [];

if ($validSelected !== '') {
    $filePath = $documentsDir . DIRECTORY_SEPARATOR . $validSelected;
    $content = file_get_contents($filePath);
    if ($content !== false) {
        $blocks = parseMermaidBlocks($content);
    }
}

// Indice unico di tutti gli schemi, nell'ordine dei file e dei blocchi.
$navigation = [];
$activeNavigationIndex = 0;
foreach ($files as $navFile) {
    $navContent = file_get_contents($documentsDir . DIRECTORY_SEPARATOR . $navFile);
    if ($navContent === false) continue;
    foreach (parseMermaidBlocks($navContent) as $navIndex => $navBlock) {
        if ($navFile === $validSelected && $navIndex === (int)($_GET['schema'] ?? -1)) {
            $activeNavigationIndex = count($navigation);
        }
        $navigation[] = [
            'file' => $navFile,
            'index' => $navIndex,
            'title' => $navBlock['title'],
        ];
    }
}

?><!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
    <meta name="googlebot" content="noindex, nofollow, noarchive, nosnippet">
    <title>Libreria Mermaid</title>
    <script src="https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.min.js"></script>
    <style>
        :root {
            color-scheme: light;
            --bg: #f5f6f8;
            --panel: #ffffff;
            --ink: #202633;
            --muted: #687386;
            --line: #e4e8ee;
            --accent: #4559d8;
            --accent-soft: #eef0ff;
            --shadow: 0 8px 28px rgba(27, 39, 67, .06);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; background: var(--bg); color: var(--ink);
            font: 15px/1.5 system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .shell { max-width: 1440px; margin: 0 auto; padding: 28px 22px 48px; }
        header { display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:24px; }
        .brand { display:flex; align-items:center; gap:13px; }
        .logo {
            width:42px; height:42px; border-radius:13px; display:grid; place-items:center;
            background:var(--accent-soft); color:var(--accent); font-size:22px; font-weight:800;
        }
        h1 { font-size:23px; margin:0; letter-spacing:-.5px; }
        .subtitle { color:var(--muted); font-size:13px; margin-top:2px; }
        .layout { display:grid; grid-template-columns:280px minmax(0,1fr); gap:22px; align-items:start; }
        .panel { background:var(--panel); border:1px solid var(--line); border-radius:17px; box-shadow:var(--shadow); }
        .sidebar { padding:18px; position:sticky; top:18px; }
        .section-label { color:var(--muted); font-size:11px; font-weight:750; text-transform:uppercase; letter-spacing:.09em; margin:0 0 11px; }
        .file-list { display:flex; flex-direction:column; gap:6px; }
        .file-link {
            display:flex; align-items:center; gap:10px; padding:10px 11px; border-radius:10px;
            color:var(--ink); text-decoration:none; overflow-wrap:anywhere; font-size:13px;
        }
        .file-link:hover { background:#f5f6fa; }
        .file-link.active { background:var(--accent-soft); color:var(--accent); font-weight:700; }
        .file-icon { flex:0 0 auto; opacity:.7; }
        .main { min-width:0; }
        .main-head { padding:20px 22px; margin-bottom:14px; display:flex; justify-content:space-between; align-items:center; gap:14px; }
        .main-head h2 { margin:0; font-size:18px; overflow-wrap:anywhere; }
        .count { color:var(--muted); font-size:12px; white-space:nowrap; }
        .block { margin-bottom:14px; overflow:hidden; }
        .block-head { padding:15px 18px; border-bottom:1px solid var(--line); display:flex; justify-content:space-between; align-items:center; gap:12px; }
        .block-title { margin:0; font-size:15px; font-weight:700; }
        .block-number { color:var(--muted); font-size:11px; font-weight:700; margin-right:8px; }
        .actions { display:flex; flex-wrap:wrap; gap:7px; }
        button {
            border:1px solid var(--line); background:white; color:#374151; border-radius:8px;
            padding:7px 10px; font:600 12px system-ui; cursor:pointer;
        }
        button:hover { border-color:#c4cbea; background:#f8f9ff; }
        button.primary { background:var(--accent); border-color:var(--accent); color:white; }
        .diagram-wrap { padding:22px; overflow:auto; min-height:130px; display:flex; justify-content:center; background:#fff; }
        .mermaid { min-width:0; max-width:100%; }
        .mermaid svg { max-width:100%; height:auto; background:#fff; }
        .zoom-backdrop { position:fixed; inset:0; z-index:1000; display:none; align-items:center; justify-content:center; padding:22px; background:rgba(12, 18, 32, .88); }
        .zoom-backdrop.open { display:flex; }
        .zoom-dialog { width:min(1500px, 98vw); height:min(94vh, 1100px); display:flex; flex-direction:column; overflow:hidden; background:#fff; border-radius:16px; box-shadow:0 24px 80px rgba(0,0,0,.35); }
        .zoom-head { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:13px 18px; border-bottom:1px solid var(--line); flex-wrap:wrap; }
        .zoom-title { margin:0; font-size:15px; font-weight:700; }
        .zoom-close { font-size:20px; line-height:1; padding:7px 12px; }
        .zoom-nav { display:flex; gap:7px; align-items:center; }
        .zoom-position { color:var(--muted); font-size:12px; min-width:90px; text-align:center; }
        .zoom-stage { flex:1; min-height:0; overflow:auto; display:block; padding:24px; background:#fff; cursor:default; overscroll-behavior:contain; }
        .zoom-stage.dragging { cursor:grabbing; user-select:none; }
        .zoom-stage svg { display:block; width:auto; height:auto; max-width:none; max-height:none; background:#fff; margin:0 auto 24px; }
        .zoom-tools { display:flex; align-items:center; gap:6px; }
        .zoom-tools button { min-width:38px; padding:7px 10px; }
        .zoom-level { min-width:48px; color:var(--ink); font-size:12px; font-weight:700; text-align:center; font-variant-numeric:tabular-nums; }
        .zoom-help { color:var(--muted); font-size:11px; white-space:nowrap; }
        .zoom-stage svg[height] { height:auto; }
        body.zoom-open { overflow:hidden; }
        @media (max-width: 800px) { .zoom-backdrop { padding:7px; } .zoom-dialog { width:100%; height:96vh; border-radius:12px; } .zoom-stage { padding:12px; } }
        .code-wrap { display:none; border-top:1px solid var(--line); padding:14px; background:#fafbfc; }
        .code-wrap.open { display:block; }
        pre {
            margin:0; padding:14px; border-radius:10px; background:#202633; color:#e7ecf5;
            white-space:pre; overflow:auto; font:12px/1.55 ui-monospace, SFMono-Regular, Menlo, monospace;
        }
        .empty { padding:38px 24px; text-align:center; color:var(--muted); }
        .empty strong { display:block; color:var(--ink); margin-bottom:5px; }
        .notice { margin-top:18px; color:var(--muted); font-size:12px; text-align:center; }
        @media (max-width: 800px) {
            .shell { padding:18px 12px 32px; }
            header { align-items:flex-start; }
            .layout { grid-template-columns:1fr; }
            .sidebar { position:static; }
            .file-list { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); }
            .main-head { padding:16px; }
            .block-head { align-items:flex-start; flex-direction:column; }
            .diagram-wrap { justify-content:flex-start; padding:14px; }
        }
    </style>
</head>
<body>
<div class="shell">
    <header>
        <div class="brand">
            <div class="logo">M</div>
            <div>
                <h1>Libreria Mermaid</h1>
                <div class="subtitle">I tuoi documenti, i tuoi schemi, in un unico posto</div>
            </div>
        </div>
    </header>

    <div class="layout">
        <aside class="panel sidebar">
            <p class="section-label">Documenti</p>
            <?php if (!$files): ?>
                <div class="empty"><strong>Nessun file trovato</strong>Carica i file .txt nella cartella <code>documenti</code>.</div>
            <?php else: ?>
                <nav class="file-list" aria-label="Elenco documenti">
                    <?php foreach ($files as $file): ?>
                        <a class="file-link <?= $file === $validSelected ? 'active' : '' ?>"
                           href="?file=<?= rawurlencode($file) ?>">
                            <span class="file-icon">▤</span>
                            <span><?= h($file) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </aside>

        <main class="main">
            <?php if ($validSelected === ''): ?>
                <section class="panel empty">
                    <strong>La libreria è pronta</strong>
                    Aggiungi uno o più file .txt nella cartella <code>documenti</code> per visualizzare gli schemi.
                </section>
            <?php else: ?>
                <section class="panel main-head">
                    <h2><?= h($validSelected) ?></h2>
                    <span class="count"><?= count($blocks) ?> schemi trovati</span>
                </section>

                <?php if (!$blocks): ?>
                    <section class="panel empty">
                        <strong>Nessuno schema Mermaid riconosciuto</strong>
                        Controlla che il file contenga righe come <code>graph TD</code> o <code>flowchart TD</code>.
                    </section>
                <?php else: ?>
                    <?php foreach ($blocks as $index => $block): ?>
                        <section class="panel block">
                            <div class="block-head">
                                <h3 class="block-title">
                                    <span class="block-number"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                    <?= h($block['title']) ?>
                                </h3>
                                <div class="actions">
                                    <button type="button" onclick="toggleCode(<?= $index ?>)">Mostra codice</button>
                                    <button type="button" onclick="openZoom(<?= $index ?>)">Ingrandisci</button>
                                    <button type="button" class="primary" onclick="copyCode(<?= $index ?>, this)">Copia Mermaid</button>
                                </div>
                            </div>
                            <div class="diagram-wrap">
                                <pre class="mermaid" id="diagram-<?= $index ?>"><?= h($block['code']) ?></pre>
                            </div>
                            <div class="code-wrap" id="code-wrap-<?= $index ?>">
                                <pre id="code-<?= $index ?>"><?= h($block['code']) ?></pre>
                            </div>
                        </section>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
    <div class="notice">Libreria personale · Pagina configurata per non essere indicizzata dai motori di ricerca</div>
</div>

<div class="zoom-backdrop" id="zoom-backdrop" role="dialog" aria-modal="true" aria-labelledby="zoom-title" onclick="if (event.target === this) closeZoom()">
    <div class="zoom-dialog">
        <div class="zoom-head">
            <h2 class="zoom-title" id="zoom-title">Schema ingrandito</h2>
            <div class="zoom-nav">
                <button type="button" id="zoom-prev" onclick="navigateZoom(-1)">← Precedente</button>
                <span class="zoom-position" id="zoom-position"></span>
                <button type="button" id="zoom-next" onclick="navigateZoom(1)">Successivo →</button>
            </div>
            <div class="zoom-tools">
                <button type="button" onclick="changeZoom(-0.2)" aria-label="Riduci">−</button>
                <button type="button" onclick="changeZoom(0.2)" aria-label="Ingrandisci">+</button>
                <button type="button" onclick="resetZoom()">Adatta</button>
                <span class="zoom-level" id="zoom-level">100%</span>
                <span class="zoom-help">Trascina per spostare · rotellina per zoom</span>
            </div>
            <button type="button" class="zoom-close" onclick="closeZoom()" aria-label="Chiudi visualizzazione">✕ Chiudi</button>
        </div>
        <div class="zoom-stage" id="zoom-stage"></div>
    </div>
</div>

<script>
    // Tema chiaro esplicito: nodi chiari, testo scuro e collegamenti ben visibili.
    // La configurazione è applicata da Mermaid prima di generare gli SVG, quindi
    // resta valida anche quando lo schema viene duplicato nella finestra ingrandita.
    mermaid.initialize({
        startOnLoad: true,
        theme: 'base',
        themeVariables: {
            background: '#ffffff',
            mainBkg: '#ffffff',
            primaryColor: '#ffffff',
            primaryTextColor: '#202633',
            primaryBorderColor: '#64748b',
            secondaryColor: '#f1f5f9',
            secondaryTextColor: '#202633',
            secondaryBorderColor: '#94a3b8',
            tertiaryColor: '#eef2ff',
            tertiaryTextColor: '#202633',
            tertiaryBorderColor: '#94a3b8',
            textColor: '#202633',
            nodeTextColor: '#202633',
            lineColor: '#64748b',
            defaultLinkColor: '#64748b',
            nodeBorder: '#64748b',
            clusterBkg: '#f8fafc',
            clusterBorder: '#cbd5e1',
            edgeLabelBackground: '#ffffff',
            titleColor: '#202633',
            fontFamily: 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif'
        },
        securityLevel: 'strict',
        flowchart: { useMaxWidth: true, htmlLabels: false, curve: 'basis' }
    });

    const navigation = <?= json_encode($navigation, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    let currentNavigationIndex = <?= (int)$activeNavigationIndex ?>;
    const currentFile = <?= json_encode($validSelected, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    // Stato dello zoom: la larghezza di base viene calcolata ogni volta che si apre uno schema.
    let zoomScale = 1;
    let zoomBaseWidth = 0;
    let dragState = null;

    function updateZoomNavigation() {
        document.getElementById('zoom-prev').disabled = currentNavigationIndex <= 0;
        document.getElementById('zoom-next').disabled = currentNavigationIndex >= navigation.length - 1;
        document.getElementById('zoom-position').textContent = (currentNavigationIndex + 1) + ' / ' + navigation.length;
    }

    function navigateZoom(direction) {
        const nextIndex = currentNavigationIndex + direction;
        if (nextIndex < 0 || nextIndex >= navigation.length) return;
        const target = navigation[nextIndex];
        const params = new URLSearchParams();
        params.set('file', target.file);
        params.set('schema', String(target.index));
        window.location.href = window.location.pathname + '?' + params.toString();
    }

    // Mermaid scrive gli stili dentro l'SVG con selettori legati all'id (es. #mermaid-svg-0 .node rect).
    // Se l'id viene tolto dalla copia, quegli stili non si applicano e box, testi e frecce diventano neri.
    // Qui la copia riceve un id nuovo e tutti i riferimenti al vecchio id vengono riscritti.
    function cloneSvgForZoom(svg) {
        const oldId = svg.id;
        const newId = (oldId || 'mermaid') + '-zoom';
        let markup = svg.outerHTML;
        if (oldId) markup = markup.split(oldId).join(newId);
        const template = document.createElement('template');
        template.innerHTML = markup.trim();
        return template.content.firstElementChild;
    }

    function openZoom(index) {
        const original = document.getElementById('diagram-' + index);
        const svg = original ? original.querySelector('svg') : null;
        if (!svg) {
            alert('Lo schema è ancora in fase di caricamento. Riprova tra un istante.');
            return;
        }
        // Allinea il contatore Precedente/Successivo allo schema realmente aperto (anche se aperto con il click).
        const found = navigation.findIndex(item => item.file === currentFile && item.index === index);
        if (found >= 0) currentNavigationIndex = found;
        const title = document.querySelectorAll('.block-title')[index];
        document.getElementById('zoom-title').textContent = title ? title.textContent.trim() : 'Schema ingrandito';
        const stage = document.getElementById('zoom-stage');
        const enlarged = cloneSvgForZoom(svg);
        enlarged.style.background = '#fff';
        stage.replaceChildren(enlarged);
        zoomScale = 1;
        zoomBaseWidth = 0;
        document.getElementById('zoom-backdrop').classList.add('open');
        document.body.classList.add('zoom-open');
        updateZoomNavigation();
        // Misura il riquadro quando la finestra è già visibile, così lo schema parte adattato.
        requestAnimationFrame(function() {
            const availableWidth = Math.max(220, stage.clientWidth - 48);
            let naturalWidth = 0;
            if (enlarged.viewBox && enlarged.viewBox.baseVal && enlarged.viewBox.baseVal.width) {
                naturalWidth = enlarged.viewBox.baseVal.width;
            }
            if (!naturalWidth) naturalWidth = parseFloat(enlarged.getAttribute('width')) || availableWidth;
            zoomBaseWidth = Math.max(220, Math.min(availableWidth, naturalWidth));
            applyZoom();
            stage.scrollTo(0, 0);
        });
        document.querySelector('.zoom-close').focus();
    }

    function updateZoomLevel() {
        const label = document.getElementById('zoom-level');
        if (label) label.textContent = Math.round(zoomScale * 100) + '%';
    }
    function applyZoom() {
        const svg = document.querySelector('#zoom-stage svg');
        if (!svg || !zoomBaseWidth) return;
        const width = Math.max(180, zoomBaseWidth * zoomScale);
        svg.style.setProperty('width', width + 'px', 'important');
        svg.style.setProperty('height', 'auto', 'important');
        svg.style.setProperty('max-width', 'none', 'important');
        updateZoomLevel();
    }
    function changeZoom(delta) {
        zoomScale = Math.min(5, Math.max(0.25, zoomScale + delta));
        applyZoom();
    }
    function resetZoom() {
        zoomScale = 1;
        applyZoom();
        const stage = document.getElementById('zoom-stage');
        stage.scrollTo({left:0, top:0, behavior:'smooth'});
    }
    const zoomStage = document.getElementById('zoom-stage');
    zoomStage.addEventListener('pointerdown', function(event) {
        if (event.button !== 0 || event.target.closest('button')) return;
        dragState = {x:event.clientX, y:event.clientY, left:zoomStage.scrollLeft, top:zoomStage.scrollTop, pointerId:event.pointerId};
        zoomStage.classList.add('dragging');
        zoomStage.setPointerCapture(event.pointerId);
        event.preventDefault();
    });
    zoomStage.addEventListener('pointermove', function(event) {
        if (!dragState || dragState.pointerId !== event.pointerId) return;
        zoomStage.scrollLeft = dragState.left - (event.clientX - dragState.x);
        zoomStage.scrollTop = dragState.top - (event.clientY - dragState.y);
    });
    function stopPan(event) {
        if (dragState && (!event || dragState.pointerId === event.pointerId)) dragState = null;
        zoomStage.classList.remove('dragging');
    }
    zoomStage.addEventListener('pointerup', stopPan);
    zoomStage.addEventListener('pointercancel', stopPan);
    zoomStage.addEventListener('lostpointercapture', stopPan);
    zoomStage.addEventListener('wheel', function(event) {
        if (!document.getElementById('zoom-backdrop').classList.contains('open')) return;
        event.preventDefault();
        // Ogni scatto della rotellina modifica il livello in modo progressivo e leggibile.
        changeZoom(event.deltaY < 0 ? 0.15 : -0.15);
    }, {passive:false});
    function closeZoom() {
        document.getElementById('zoom-backdrop').classList.remove('open');
        document.getElementById('zoom-stage').replaceChildren();
        document.body.classList.remove('zoom-open');
    }

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') closeZoom();
        if (document.getElementById('zoom-backdrop').classList.contains('open')) {
            if (event.key === 'ArrowLeft') navigateZoom(-1);
            if (event.key === 'ArrowRight') navigateZoom(1);
        }
    });

    // Se si arriva da Avanti/Indietro, riapre automaticamente lo schema richiesto.
    window.addEventListener('load', function() {
        const requested = new URLSearchParams(window.location.search).get('schema');
        if (requested !== null && /^\d+$/.test(requested)) {
            const index = Number(requested);
            if (document.getElementById('diagram-' + index)) {
                currentNavigationIndex = navigation.findIndex(item => item.file === <?= json_encode($validSelected, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?> && item.index === index);
                if (currentNavigationIndex < 0) currentNavigationIndex = 0;
                const waitForSvg = () => {
                    const node = document.getElementById('diagram-' + index);
                    if (node && node.querySelector('svg')) openZoom(index);
                    else setTimeout(waitForSvg, 100);
                };
                waitForSvg();
            }
        }
    });

    function toggleCode(index) {
        const panel = document.getElementById('code-wrap-' + index);
        const button = panel.previousElementSibling.querySelector('button');
        const open = panel.classList.toggle('open');
        button.textContent = open ? 'Nascondi codice' : 'Mostra codice';
    }

    async function copyCode(index, button) {
        const code = document.getElementById('code-' + index).textContent;
        const original = button.textContent;
        try {
            await navigator.clipboard.writeText(code);
            button.textContent = 'Copiato!';
        } catch (error) {
            const temp = document.createElement('textarea');
            temp.value = code;
            document.body.appendChild(temp);
            temp.select();
            const ok = document.execCommand('copy');
            temp.remove();
            button.textContent = ok ? 'Copiato!' : 'Copia non riuscita';
        }
        setTimeout(() => button.textContent = original, 1600);
    }
</script>
</body>
</html>
