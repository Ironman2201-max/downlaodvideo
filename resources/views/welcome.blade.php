<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MediaTools</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:       #0d0d0d;
            --surface:  #161616;
            --border:   #2a2a2a;
            --accent:   #c8f135;
            --accent2:  #f13566;
            --text:     #f0f0f0;
            --muted:    #666;
            --radius:   12px;
            --font:     'Syne', sans-serif;
            --mono:     'DM Mono', monospace;
        }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: var(--font);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 48px 16px 80px;
        }

        /* ── Header ── */
        header {
            width: 100%;
            max-width: 760px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 64px;
        }
        .logo {
            font-size: 1.1rem;
            font-weight: 800;
            letter-spacing: -.02em;
        }
        .logo span { color: var(--accent); }
        .badge {
            font-family: var(--mono);
            font-size: .72rem;
            color: var(--muted);
            border: 1px solid var(--border);
            padding: 4px 10px;
            border-radius: 99px;
        }

        /* ── Tabs ── */
        .tabs {
            width: 100%;
            max-width: 760px;
            display: flex;
            gap: 4px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: calc(var(--radius) + 4px);
            padding: 4px;
            margin-bottom: 28px;
        }
        .tab-btn {
            flex: 1;
            padding: 12px;
            background: none;
            border: none;
            border-radius: var(--radius);
            color: var(--muted);
            font-family: var(--font);
            font-size: .9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all .2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .tab-btn.active {
            background: var(--accent);
            color: #0d0d0d;
        }
        .tab-btn:not(.active):hover { color: var(--text); }

        /* ── Panel ── */
        .panel {
            width: 100%;
            max-width: 760px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: calc(var(--radius) + 4px);
            padding: 36px;
            display: none;
        }
        .panel.active { display: block; }

        /* ── Section title ── */
        .section-title {
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: -.03em;
            margin-bottom: 6px;
        }
        .section-sub {
            color: var(--muted);
            font-size: .85rem;
            font-family: var(--mono);
            margin-bottom: 28px;
        }

        /* ── Form elements ── */
        label.field-label {
            display: block;
            font-size: .78rem;
            font-weight: 600;
            color: var(--muted);
            letter-spacing: .06em;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        input[type="text"], input[type="url"] {
            width: 100%;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text);
            font-family: var(--mono);
            font-size: .9rem;
            padding: 14px 16px;
            outline: none;
            transition: border-color .2s;
        }
        input[type="text"]:focus, input[type="url"]:focus {
            border-color: var(--accent);
        }

        .row { display: flex; gap: 12px; margin-top: 16px; }
        .row > * { flex: 1; }

        select {
            width: 100%;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text);
            font-family: var(--mono);
            font-size: .85rem;
            padding: 13px 16px;
            outline: none;
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%23666' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
        }
        select:focus { border-color: var(--accent); }

        /* ── Drop zone ── */
        .dropzone {
            border: 2px dashed var(--border);
            border-radius: var(--radius);
            padding: 40px 24px;
            text-align: center;
            cursor: pointer;
            transition: all .2s;
            position: relative;
        }
        .dropzone:hover, .dropzone.drag-over {
            border-color: var(--accent);
            background: rgba(200,241,53,.04);
        }
        .dropzone input { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; }
        .dropzone-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        .dropzone-text {
            font-size: .9rem;
            color: var(--muted);
        }
        .dropzone-text strong { color: var(--accent); font-weight: 600; }
        .dropzone-filename {
            margin-top: 10px;
            font-family: var(--mono);
            font-size: .8rem;
            color: var(--accent);
        }

        /* ── Format grid ── */
        .format-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 6px;
        }
        .fmt-pill {
            font-family: var(--mono);
            font-size: .72rem;
            padding: 3px 10px;
            border-radius: 99px;
            border: 1px solid var(--border);
            color: var(--muted);
        }
        .fmt-pill.out {
            border-color: rgba(200,241,53,.35);
            color: var(--accent);
            background: rgba(200,241,53,.06);
        }

        /* ── Button ── */
        .btn {
            width: 100%;
            margin-top: 24px;
            padding: 15px;
            background: var(--accent);
            color: #0d0d0d;
            border: none;
            border-radius: var(--radius);
            font-family: var(--font);
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all .15s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn:hover:not(:disabled) { background: #d6ff44; transform: translateY(-1px); }
        .btn:active:not(:disabled) { transform: translateY(0); }
        .btn:disabled { opacity: .4; cursor: not-allowed; transform: none; }
        .btn.loading { background: var(--surface); color: var(--accent); border: 1px solid var(--accent); }

        /* ── Progress bar ── */
        .progress-wrap {
            margin-top: 20px;
            display: none;
        }
        .progress-wrap.show { display: block; }
        .progress-label {
            font-family: var(--mono);
            font-size: .78rem;
            color: var(--muted);
            margin-bottom: 8px;
        }
        .progress-bar {
            height: 4px;
            background: var(--border);
            border-radius: 99px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: var(--accent);
            border-radius: 99px;
            width: 0%;
            transition: width .3s;
            animation: indeterminate 1.4s ease infinite;
        }
        @keyframes indeterminate {
            0%   { transform: translateX(-100%); width: 60%; }
            100% { transform: translateX(200%);  width: 60%; }
        }

        /* ── Alert ── */
        .alert {
            margin-top: 16px;
            padding: 12px 16px;
            border-radius: var(--radius);
            font-size: .85rem;
            font-family: var(--mono);
            display: none;
        }
        .alert.show { display: block; }
        .alert.error { background: rgba(241,53,102,.1); border: 1px solid rgba(241,53,102,.3); color: #f13566; }
        .alert.success { background: rgba(200,241,53,.08); border: 1px solid rgba(200,241,53,.3); color: var(--accent); }

        /* ── Divider ── */
        hr { border: none; border-top: 1px solid var(--border); margin: 28px 0; }

        /* ── Spinner ── */
        @keyframes spin { to { transform: rotate(360deg); } }
        .spinner {
            width: 18px; height: 18px;
            border: 2px solid currentColor;
            border-top-color: transparent;
            border-radius: 50%;
            animation: spin .7s linear infinite;
            display: inline-block;
        }
    </style>
</head>
<body>

<header>
    <div class="logo">media<span>tools</span></div>
    <div class="badge">yt-dlp · ffmpeg</div>
</header>

{{-- ── Tabs ── --}}
<div class="tabs">
    <button class="tab-btn active" onclick="switchTab('download')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Descargar video
    </button>
    <button class="tab-btn" onclick="switchTab('convert')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 014-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 01-4 4H3"/></svg>
        Convertir archivo
    </button>
</div>

{{-- ══════════════════════════════════════════
     PANEL: DESCARGAR
══════════════════════════════════════════ --}}
<div class="panel active" id="panel-download">
    <div class="section-title">Descargar video</div>
    <div class="section-sub">YouTube, Twitter/X, Instagram, TikTok y más</div>

    <label class="field-label">URL del video</label>
    <input type="url" id="dl-url" placeholder="https://www.youtube.com/watch?v=..." autocomplete="off">

    <div class="row">
        <div>
            <label class="field-label">Formato</label>
            <select id="dl-format">
                <option value="mp4">MP4 — Video</option>
                <option value="mp3">MP3 — Solo audio</option>
            </select>
        </div>
        <div id="dl-quality-wrap">
            <label class="field-label">Calidad</label>
            <select id="dl-quality">
                <option value="best">Mejor disponible</option>
                <option value="1080">1080p</option>
                <option value="720">720p</option>
                <option value="480">480p</option>
                <option value="360">360p</option>
            </select>
        </div>
    </div>

    <button class="btn" id="dl-btn" onclick="startDownload()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Descargar
    </button>

    <div class="progress-wrap" id="dl-progress">
        <div class="progress-label">Procesando con yt-dlp…</div>
        <div class="progress-bar"><div class="progress-fill"></div></div>
    </div>
    <div class="alert" id="dl-alert"></div>
</div>

{{-- ══════════════════════════════════════════
     PANEL: CONVERTIR
══════════════════════════════════════════ --}}
<div class="panel" id="panel-convert">
    <div class="section-title">Convertir archivo</div>
    <div class="section-sub">Conversión local con FFmpeg — sin límite de tamaño*</div>

    {{-- Tabla de formatos --}}
    <div style="display:flex; gap:32px; margin-bottom:24px; flex-wrap:wrap;">
        <div>
            <label class="field-label">Audio → MP3</label>
            <div class="format-grid">
                @foreach(['MP4','M4A','WAV','OGG','FLAC','AAC'] as $f)
                    <span class="fmt-pill">{{ $f }}</span>
                @endforeach
                <span class="fmt-pill out">→ MP3</span>
            </div>
        </div>
        <div>
            <label class="field-label">Video → MP4</label>
            <div class="format-grid">
                @foreach(['MOV','AVI','MKV'] as $f)
                    <span class="fmt-pill">{{ $f }}</span>
                @endforeach
                <span class="fmt-pill out">→ MP4</span>
            </div>
        </div>
    </div>

    <label class="field-label">Archivo de entrada</label>
    <div class="dropzone" id="dropzone"
         ondragover="event.preventDefault(); this.classList.add('drag-over')"
         ondragleave="this.classList.remove('drag-over')"
         ondrop="onDrop(event)">
        <input type="file" id="cv-file"
               accept=".mp4,.m4a,.wav,.ogg,.flac,.aac,.mov,.avi,.mkv"
               onchange="onFileChange(event)">
        <div class="dropzone-icon">📂</div>
        <div class="dropzone-text">
            <strong>Haz clic</strong> o arrastra tu archivo aquí
        </div>
        <div class="dropzone-filename" id="cv-filename"></div>
    </div>

    <button class="btn" id="cv-btn" onclick="startConvert()" disabled>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 014-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 01-4 4H3"/></svg>
        Convertir
    </button>

    <div class="progress-wrap" id="cv-progress">
        <div class="progress-label">Convirtiendo con FFmpeg…</div>
        <div class="progress-bar"><div class="progress-fill"></div></div>
    </div>
    <div class="alert" id="cv-alert"></div>

    <p style="margin-top:20px; font-size:.75rem; color:var(--muted); font-family:var(--mono)">
        * Límite actual del servidor: 500 MB. Ajusta <code>MAX_FILE_SIZE_MB</code> en ConvertController.
    </p>
</div>

<script>
// ══════════════════════════════════════
// Tabs
// ══════════════════════════════════════
function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach((b, i) =>
        b.classList.toggle('active', (i === 0 && tab === 'download') || (i === 1 && tab === 'convert'))
    );
    document.getElementById('panel-download').classList.toggle('active', tab === 'download');
    document.getElementById('panel-convert').classList.toggle('active', tab === 'convert');
}

// ══════════════════════════════════════
// Helpers
// ══════════════════════════════════════
function csrf() {
    return document.querySelector('meta[name=csrf-token]').content;
}
function setAlert(id, type, msg) {
    const el = document.getElementById(id);
    el.className = `alert show ${type}`;
    el.textContent = msg;
}
function clearAlert(id) {
    document.getElementById(id).className = 'alert';
}
function triggerDownload(blob, filename) {
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href     = url;
    a.download = filename;
    a.click();
    URL.revokeObjectURL(url);
}

// ══════════════════════════════════════
// Mostrar/ocultar calidad según formato
// ══════════════════════════════════════
document.getElementById('dl-format').addEventListener('change', function () {
    document.getElementById('dl-quality-wrap').style.visibility =
        this.value === 'mp3' ? 'hidden' : 'visible';
});

// ══════════════════════════════════════
// DESCARGAR VIDEO
// ══════════════════════════════════════
async function startDownload() {
    const url     = document.getElementById('dl-url').value.trim();
    const format  = document.getElementById('dl-format').value;
    const quality = document.getElementById('dl-quality').value;
    const btn     = document.getElementById('dl-btn');

    clearAlert('dl-alert');

    if (!url) { setAlert('dl-alert', 'error', 'Ingresa una URL válida.'); return; }

    const jobId = crypto.randomUUID();
    const body  = new URLSearchParams({ url, format, quality, job_id: jobId });

    btn.disabled = true;
    btn.classList.add('loading');
    btn.innerHTML = '<span class="spinner"></span> Descargando…';
    document.getElementById('dl-progress').classList.add('show');

    try {
        const res = await fetch('/download', {
            method:  'POST',
            headers: { 'X-CSRF-TOKEN': csrf(), 'Content-Type': 'application/x-www-form-urlencoded' },
            body,
        });

        if (!res.ok) {
            const txt = await res.text();
            throw new Error(txt || `Error ${res.status}`);
        }

        const blob        = await res.blob();
        const disposition = res.headers.get('Content-Disposition') ?? '';
        const match       = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
        const filename    = match ? match[1].replace(/['"]/g, '') : `video.${format}`;

        triggerDownload(blob, filename);
        setAlert('dl-alert', 'success', `✓ Descargado: ${filename}`);

    } catch (err) {
        setAlert('dl-alert', 'error', err.message);
    } finally {
        btn.disabled = false;
        btn.classList.remove('loading');
        btn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg> Descargar`;
        document.getElementById('dl-progress').classList.remove('show');
    }
}

// Permitir Enter en el input URL
document.getElementById('dl-url').addEventListener('keydown', e => {
    if (e.key === 'Enter') startDownload();
});

// ══════════════════════════════════════
// CONVERTIR ARCHIVO
// ══════════════════════════════════════
let selectedFile = null;

function onFileChange(e) {
    setFile(e.target.files[0]);
}
function onDrop(e) {
    e.preventDefault();
    document.getElementById('dropzone').classList.remove('drag-over');
    setFile(e.dataTransfer.files[0]);
}
function setFile(file) {
    if (!file) return;
    selectedFile = file;
    document.getElementById('cv-filename').textContent = `📎 ${file.name} (${(file.size/1024/1024).toFixed(1)} MB)`;
    document.getElementById('cv-btn').disabled = false;
    clearAlert('cv-alert');
}

async function startConvert() {
    if (!selectedFile) return;

    const btn = document.getElementById('cv-btn');
    clearAlert('cv-alert');

    const jobId = crypto.randomUUID();
    const form  = new FormData();
    form.append('file',   selectedFile);
    form.append('job_id', jobId);

    btn.disabled = true;
    btn.classList.add('loading');
    btn.innerHTML = '<span class="spinner"></span> Convirtiendo…';
    document.getElementById('cv-progress').classList.add('show');

    try {
        const res = await fetch('/convert', {
            method:  'POST',
            headers: { 'X-CSRF-TOKEN': csrf() },
            body:    form,
        });

        if (!res.ok) {
            const txt = await res.text();
            throw new Error(txt || `Error ${res.status}`);
        }

        // Nombre derivado del archivo original
        const audioExts = ['mp4','m4a','wav','ogg','flac','aac'];
        const inputExt  = selectedFile.name.split('.').pop().toLowerCase();
        const outputExt = audioExts.includes(inputExt) ? 'mp3' : 'mp4';
        const baseName  = selectedFile.name.replace(/\.[^.]+$/, '');
        const filename  = baseName + '.' + outputExt;

        const blob = await res.blob();
        triggerDownload(blob, filename);
        setAlert('cv-alert', 'success', `✓ Convertido: ${filename}`);

    } catch (err) {
        setAlert('cv-alert', 'error', err.message);
    } finally {
        btn.disabled = false;
        btn.classList.remove('loading');
        btn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 014-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 01-4 4H3"/></svg> Convertir`;
        document.getElementById('cv-progress').classList.remove('show');
    }
}
</script>
</body>
</html>