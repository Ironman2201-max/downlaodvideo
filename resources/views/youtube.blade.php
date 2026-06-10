<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TubeGrab - Descargador de Videos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --red: #e24b4a;
            --red-light: #fcebeb;
        }

        body {
            font-family: 'DM Sans', sans-serif;
        }

        h1 {
            font-family: 'Syne', sans-serif;
        }

        .url-wrap {
            transition: border-color .2s;
        }

        .url-wrap:focus-within {
            border-color: rgba(255, 255, 255, .4);
        }

        .url-wrap input::placeholder {
            color: rgba(255, 255, 255, .25);
        }

        .fmt-btn {
            transition: all .15s;
        }

        .fmt-btn:active {
            transform: scale(.98);
        }

        .fmt-mp4 {
            border-color: var(--red) !important;
        }

        .fmt-mp4:hover {
            background: var(--red-light);
            color: #1e293b;
        }

        .fmt-mp3:hover {
            background: rgba(255, 255, 255, .08);
        }

        /* Quality selector */
        #quality-wrapper {
            transition: opacity .2s, transform .2s;
        }

        #quality-wrapper.hidden-quality {
            opacity: 0;
            pointer-events: none;
            transform: translateY(-4px);
        }

        #quality {
            width: 100%;
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 0.75rem;
            color: white;
            padding: 0.6rem 1rem;
            font-size: 0.875rem;
            font-family: 'DM Sans', sans-serif;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            cursor: pointer;
        }

        #quality:focus {
            outline: none;
            border-color: rgba(255,255,255,.3);
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .spinner {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 3px solid rgba(255, 255, 255, .15);
            border-top-color: var(--red);
            animation: spin .8s linear infinite;
        }
    </style>
</head>

<body class="bg-slate-900 text-white min-h-screen flex items-center justify-center p-6">

    <iframe id="download-frame" style="display:none"></iframe>

    <div class="w-full max-w-lg relative">

        <div class="inline-flex items-center gap-2 bg-slate-800 border border-slate-700 text-slate-400
                text-xs font-bold tracking-widest uppercase rounded-full px-3 py-1 mb-6">
            <span class="w-1.5 h-1.5 rounded-full bg-red-500 inline-block"></span>
            Descargador gratuito
        </div>

        <h1 class="text-5xl font-extrabold tracking-tight mb-2">
            Tube<span class="text-red-500">Grab</span>
        </h1>
        <p class="text-slate-400 font-light text-sm mb-8 leading-relaxed">
            Pega el link, elige el formato,<br>descarga en segundos.
        </p>

        {{-- Alertas --}}
        <div id="alert-error" class="hidden flex items-center gap-3 bg-red-500/10 border border-red-500/40
                text-red-300 text-sm rounded-xl px-4 py-3 mb-4">
            <i class="fas fa-exclamation-circle flex-shrink-0"></i>
            <span id="alert-error-msg">Ocurrió un error al descargar. Intenta de nuevo.</span>
        </div>

        <div id="alert-success" class="hidden flex items-center gap-3 bg-emerald-500/10 border border-emerald-500/40
                text-emerald-300 text-sm rounded-xl px-4 py-3 mb-4">
            <i class="fas fa-check-circle flex-shrink-0"></i>
            <span>¡Descarga completada! Revisa tu carpeta de descargas.</span>
        </div>

        @if(session('error'))
        <div class="flex items-center gap-3 bg-red-500/10 border border-red-500/40
                text-red-300 text-sm rounded-xl px-4 py-3 mb-4">
            <i class="fas fa-exclamation-circle flex-shrink-0"></i>
            {{ session('error') }}
        </div>
        @endif

        {{-- Card principal --}}
        <div class="bg-slate-800 border border-slate-700 rounded-2xl p-6" id="form-card">
            <form id="download-form">
                @csrf

                {{-- Input URL --}}
                <div class="url-wrap flex items-center gap-3 bg-slate-900 border border-slate-700
                        rounded-xl px-4 py-1 mb-5">
                    <i class="fab fa-youtube text-red-500 text-lg flex-shrink-0"></i>
                    <input type="url" name="url" id="url" required
                        placeholder="https://youtube.com/watch?v=…"
                        autocomplete="off" spellcheck="false"
                        class="flex-1 bg-transparent border-none outline-none text-white text-sm py-3">
                    <button type="button" id="paste-btn"
                        class="text-xs font-medium text-slate-400 hover:text-white bg-slate-700
                           hover:bg-slate-600 border border-slate-600 rounded-lg px-3 py-2
                           transition-all whitespace-nowrap">
                        Pegar
                    </button>
                </div>

                {{-- Selector de calidad (solo para MP4) --}}
                <div id="quality-wrapper" class="mb-4">
                    <label class="block text-xs text-slate-400 mb-1.5 font-medium uppercase tracking-wider">
                        Calidad de video
                    </label>
                    <select id="quality" name="quality">
                        <option value="best">⭐ Mejor calidad disponible</option>
                        <option value="1080">1080p — Full HD</option>
                        <option value="720">720p — HD</option>
                        <option value="480">480p — SD</option>
                        <option value="360">360p — Ligero</option>
                    </select>
                </div>

                {{-- Botones de formato --}}
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" data-format="mp4"
                        class="fmt-btn fmt-mp4 format-btn flex items-center gap-3 border border-slate-600
                           rounded-xl px-4 py-3 text-left text-white">
                        <span class="w-9 h-9 rounded-lg bg-red-500/15 flex items-center justify-center
                                 text-red-400 flex-shrink-0">
                            <i class="fas fa-video text-sm"></i>
                        </span>
                        <span>
                            <span class="block text-sm font-medium">MP4 Video</span>
                            <span class="block text-xs text-slate-500">Con calidad elegida</span>
                        </span>
                        <i class="fas fa-arrow-right text-xs text-slate-600 ml-auto"></i>
                    </button>

                    <button type="button" data-format="mp3"
                        class="fmt-btn fmt-mp3 format-btn flex items-center gap-3 border border-slate-700
                           rounded-xl px-4 py-3 text-left text-white">
                        <span class="w-9 h-9 rounded-lg bg-slate-700 flex items-center justify-center
                                 text-slate-400 flex-shrink-0">
                            <i class="fas fa-music text-sm"></i>
                        </span>
                        <span>
                            <span class="block text-sm font-medium">MP3 Audio</span>
                            <span class="block text-xs text-slate-500">Solo audio</span>
                        </span>
                        <i class="fas fa-arrow-right text-xs text-slate-600 ml-auto"></i>
                    </button>
                </div>
            </form>
        </div>

        {{-- Estado de carga --}}
        <div class="hidden text-center py-8" id="loading">
            <div class="spinner mx-auto mb-4"></div>
            <p class="text-sm font-medium text-white" id="loading-text">Procesando descarga…</p>
            <p class="text-xs text-slate-500 mt-1">Esto puede tardar según la duración del video</p>
        </div>

        <div class="flex flex-wrap gap-4 mt-5">
            <span class="flex items-center gap-1.5 text-xs text-slate-500">
                <i class="fas fa-shield-alt text-slate-600"></i> Sin registro
            </span>
            <span class="flex items-center gap-1.5 text-xs text-slate-500">
                <i class="fas fa-infinity text-slate-600"></i> Descargas ilimitadas
            </span>
            <span class="flex items-center gap-1.5 text-xs text-slate-500">
                <i class="fas fa-film text-slate-600"></i> Alta calidad
            </span>
        </div>

        <footer class="mt-8 text-center text-slate-600 text-xs">
            © 2026 TubeGrab — Laravel & yt-dlp
        </footer>
    </div>

    <script>
        const formCard    = document.getElementById('form-card');
        const loading     = document.getElementById('loading');
        const loadingText = document.getElementById('loading-text');
        const alertOk     = document.getElementById('alert-success');
        const alertErr    = document.getElementById('alert-error');
        const qualityWrap = document.getElementById('quality-wrapper');

        let pollingInterval = null;

        // Pegar desde portapapeles
        document.getElementById('paste-btn').addEventListener('click', async () => {
            try {
                document.getElementById('url').value = await navigator.clipboard.readText();
                document.getElementById('url').focus();
            } catch (e) {
                document.getElementById('url').focus();
            }
        });

        // Ocultar/mostrar selector de calidad según formato
        document.querySelectorAll('.format-btn').forEach(btn => {
            btn.addEventListener('mouseenter', () => {
                const isMP3 = btn.dataset.format === 'mp3';
                qualityWrap.classList.toggle('hidden-quality', isMP3);
            });
        });

        // Clic en botón de formato → iniciar descarga
        document.querySelectorAll('.format-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const url = document.getElementById('url').value.trim();
                if (!url) {
                    document.getElementById('url').focus();
                    return;
                }

                const format  = btn.dataset.format;
                const quality = format === 'mp3' ? 'best' : document.getElementById('quality').value;
                const jobId   = crypto.randomUUID();

                // Mostrar spinner
                formCard.classList.add('hidden');
                alertOk.classList.add('hidden');
                alertErr.classList.add('hidden');
                loading.classList.remove('hidden');
                loadingText.textContent = format === 'mp3' ? 'Extrayendo audio…' : `Descargando video en ${quality === 'best' ? 'mejor calidad' : quality + 'p'}…`;

                // Enviar al iframe (evita reload de página)
                const tempForm = document.createElement('form');
                tempForm.method = 'POST';
                tempForm.action = '{{ route("video.download") }}';
                tempForm.target = 'download-frame';

                const fields = {
                    _token:  document.querySelector('input[name=_token]').value,
                    url:     url,
                    format:  format,
                    quality: quality,
                    job_id:  jobId,
                };

                Object.entries(fields).forEach(([key, value]) => {
                    const input   = document.createElement('input');
                    input.type    = 'hidden';
                    input.name    = key;
                    input.value   = value;
                    tempForm.appendChild(input);
                });

                document.body.appendChild(tempForm);
                tempForm.submit();
                document.body.removeChild(tempForm);

                // Polling al endpoint de status
                const startTime = Date.now();
                pollingInterval = setInterval(async () => {
                    if (Date.now() - startTime > 600_000) {
                        clearInterval(pollingInterval);
                        restoreForm();
                        return;
                    }

                    try {
                        const res  = await fetch(`/download/status/${jobId}`);
                        const data = await res.json();

                        if (data.status === 'ready') {
                            clearInterval(pollingInterval);
                            alertOk.classList.remove('hidden');
                            restoreForm();
                        } else if (data.status === 'error') {
                            clearInterval(pollingInterval);
                            alertErr.classList.remove('hidden');
                            restoreForm();
                        }
                    } catch (e) {
                        // Error de red, seguir intentando
                    }
                }, 1500);
            });
        });

        function restoreForm() {
            loading.classList.add('hidden');
            formCard.classList.remove('hidden');
        }
    </script>
</body>

</html>
