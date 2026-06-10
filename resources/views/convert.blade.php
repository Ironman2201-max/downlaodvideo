{{-- resources/views/convert.blade.php --}}
<section x-data="converter()" class="max-w-lg mx-auto p-6 space-y-5">

    <h2 class="text-2xl font-bold">Convertir archivo</h2>

    {{-- Tabla de formatos soportados --}}
    <div class="text-sm text-gray-500 grid grid-cols-2 gap-1">
        <span class="font-semibold">Entrada</span><span class="font-semibold">Salida</span>
        @foreach([
            'MP4','M4A','WAV','OGG','FLAC','AAC' => 'MP3',
            'MOV','AVI','MKV' => 'MP4',
        ] as $in => $out)
            <span>{{ $in }}</span><span>→ {{ $out }}</span>
        @endforeach
    </div>

    {{-- Drop zone --}}
    <label
        class="flex flex-col items-center justify-center w-full h-36 border-2 border-dashed rounded-lg cursor-pointer
               hover:bg-gray-50 transition"
        @dragover.prevent
        @drop.prevent="onDrop($event)"
    >
        <span x-text="file ? file.name : 'Arrastra tu archivo aquí o haz clic'" class="text-sm text-gray-600"></span>
        <input type="file" class="hidden"
               accept=".mp4,.m4a,.wav,.ogg,.flac,.aac,.mov,.avi,.mkv"
               @change="onFileChange($event)">
    </label>

    {{-- Botón --}}
    <button
        @click="startConvert"
        :disabled="!file || loading"
        class="w-full py-2 px-4 bg-indigo-600 text-white rounded-lg font-medium
               disabled:opacity-40 hover:bg-indigo-700 transition"
    >
        <span x-show="!loading">Convertir</span>
        <span x-show="loading" class="flex items-center justify-center gap-2">
            <svg class="animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
            </svg>
            Convirtiendo…
        </span>
    </button>

    {{-- Mensajes --}}
    <p x-show="error"   x-text="error"   class="text-red-500 text-sm"></p>
    <p x-show="success" x-text="success" class="text-green-600 text-sm"></p>

</section>

<script>
function converter() {
    return {
        file:    null,
        loading: false,
        error:   '',
        success: '',

        onFileChange(e) {
            this.file  = e.target.files[0] ?? null;
            this.error = '';
        },
        onDrop(e) {
            this.file  = e.dataTransfer.files[0] ?? null;
            this.error = '';
        },

        async startConvert() {
            if (!this.file) return;
            this.loading = true;
            this.error   = '';
            this.success = '';

            const jobId = crypto.randomUUID();
            const form  = new FormData();
            form.append('file',   this.file);
            form.append('job_id', jobId);

            try {
                // ── Lanzar conversión ──────────────────────────────
                const res = await fetch('/convert', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: form,
                });

                if (!res.ok) {
                    const text = await res.text();
                    throw new Error(text || 'Error en la conversión.');
                }

                // ── Descarga automática ────────────────────────────
                const blob        = await res.blob();
                const disposition = res.headers.get('Content-Disposition') ?? '';
                const match       = disposition.match(/filename="?([^";\n]+)"?/);
                const filename    = match ? match[1] : 'archivo_convertido';

                const url  = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href     = url;
                link.download = filename;
                link.click();
                URL.revokeObjectURL(url);

                this.success = `✓ Listo: ${filename}`;
            } catch (err) {
                this.error = err.message;
            } finally {
                this.loading = false;
            }
        },
    };
}
</script>