<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class ConvertController extends Controller
{
    // Formatos permitidos y su tipo
    private const ALLOWED_INPUTS = [
        // Audio → MP3
        'mp4'  => 'audio',
        'm4a'  => 'audio',
        'wav'  => 'audio',
        'ogg'  => 'audio',
        'flac' => 'audio',
        'aac'  => 'audio',
        // Video → MP4
        'mov'  => 'video',
        'avi'  => 'video',
        'mkv'  => 'video',
    ];

    private const OUTPUT_FORMAT = [
        'audio' => 'mp3',
        'video' => 'mp4',
    ];

    private const MIME_TYPES = [
        'mp3' => 'audio/mpeg',
        'mp4' => 'video/mp4',
    ];

    private const MAX_FILE_SIZE_MB = 500;

    // ---------------------------------------------------------------
    // Entorno para FFmpeg en Windows
    // ---------------------------------------------------------------
    private function getEnv(): array
    {
        $userProfile = getenv('USERPROFILE') ?: 'C:\Users\\' . get_current_user();

        return [
            'PATH'         => 'C:\bin;C:\Windows\System32;C:\Windows',
            'TEMP'         => sys_get_temp_dir(),
            'TMP'          => sys_get_temp_dir(),
            'SYSTEMROOT'   => 'C:\Windows',
            'SYSTEMDRIVE'  => 'C:',
            'USERPROFILE'  => $userProfile,
            'APPDATA'      => $userProfile . '\AppData\Roaming',
            'LOCALAPPDATA' => $userProfile . '\AppData\Local',
            'HOME'         => $userProfile,
        ];
    }

    // ---------------------------------------------------------------
    // Carpeta de salida para conversiones
    // ---------------------------------------------------------------
    private function getOutputFolder(): string
    {
        $folder = storage_path('app/private/conversions');
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }
        return $folder;
    }

    // ---------------------------------------------------------------
    // POST /convert  — recibe el archivo, lanza FFmpeg, devuelve el archivo
    // ---------------------------------------------------------------
    public function convert(Request $request)
    {
        $maxKb = self::MAX_FILE_SIZE_MB * 1024;

        $validated = $request->validate([
            'file'   => ["required", "file", "max:{$maxKb}"],
            'job_id' => ['required', 'string', 'max:64'],
        ]);

        /** @var \Illuminate\Http\UploadedFile $uploadedFile */
        $uploadedFile = $validated['file'];
        $jobId        = $validated['job_id'];

        // Obtener extensión original (en minúsculas)
        $inputExt = strtolower($uploadedFile->getClientOriginalExtension());

        if (!array_key_exists($inputExt, self::ALLOWED_INPUTS)) {
            cache()->put("convert_{$jobId}", ['status' => 'error', 'message' => 'Formato de entrada no soportado.'], now()->addMinutes(5));
            return response()->json(['error' => 'Formato de entrada no soportado.'], 422);
        }

        $type      = self::ALLOWED_INPUTS[$inputExt];
        $outputExt = self::OUTPUT_FORMAT[$type];

        $sessionId  = Str::uuid()->toString();
        $outputDir  = $this->getOutputFolder();
        $inputPath  = $outputDir . '\\' . $sessionId . '_input.' . $inputExt;
        $outputPath = $outputDir . '\\' . $sessionId . '_output.' . $outputExt;

        // Guardar archivo subido en carpeta temporal privada
        $uploadedFile->move($outputDir, basename($inputPath));

        // Construir argumentos de FFmpeg
        $ffmpeg = 'C:\bin\ffmpeg.exe';
        $args   = $this->buildFfmpegArgs($ffmpeg, $inputPath, $outputPath, $type, $outputExt);

        $process = new Process($args);
        $process->setTimeout(600);
        $process->setIdleTimeout(60);
        $process->setEnv($this->getEnv());
        $process->run();

        // Limpiar archivo de entrada (ya no se necesita)
        @unlink($inputPath);

        if (!$process->isSuccessful() || !file_exists($outputPath)) {
            cache()->put("convert_{$jobId}", ['status' => 'error', 'message' => 'Error durante la conversión.'], now()->addMinutes(5));

            if (config('app.debug')) {
                return response('FFmpeg error: ' . substr($process->getErrorOutput(), 0, 500), 500);
            }
            return response('Error durante la conversión.', 500);
        }

        // Nombre de descarga: mismo nombre original pero con nueva extensión
        $originalName  = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
        $downloadName  = Str::slug($originalName) . '.' . $outputExt;

        // Guardar estado listo en caché
        cache()->put("convert_{$jobId}", [
            'status'   => 'ready',
            'path'     => $outputPath,
            'filename' => $downloadName,
        ], now()->addMinutes(5));

        $mimeType = self::MIME_TYPES[$outputExt];

        return response()->download($outputPath, $downloadName, [
            'Content-Type' => $mimeType,
        ])->deleteFileAfterSend(true);
    }

    // ---------------------------------------------------------------
    // GET /convert/status/{id}  — polling desde el frontend
    // ---------------------------------------------------------------
    public function status(string $id)
    {
        $data = cache()->get("convert_{$id}");

        if (!$data) {
            return response()->json(['status' => 'processing']);
        }

        return response()->json($data);
    }

    // ---------------------------------------------------------------
    // Construye los argumentos de FFmpeg según tipo de conversión
    // ---------------------------------------------------------------
    private function buildFfmpegArgs(
        string $ffmpeg,
        string $inputPath,
        string $outputPath,
        string $type,
        string $outputExt
    ): array {
        $base = [$ffmpeg, '-y', '-i', $inputPath];

        if ($type === 'audio') {
            // Cualquier entrada → MP3 de alta calidad
            return array_merge($base, [
                '-vn',               // Sin video
                '-ar', '44100',      // Sample rate 44.1 kHz
                '-ac', '2',          // Estéreo
                '-b:a', '192k',      // Bitrate 192 kbps
                $outputPath,
            ]);
        }

        // Video → MP4 (H.264 + AAC)
        return array_merge($base, [
            '-c:v', 'libx264',       // Codec video H.264
            '-preset', 'fast',       // Balance velocidad/calidad
            '-crf', '23',            // Calidad (18 = alta, 28 = baja)
            '-c:a', 'aac',           // Codec audio AAC
            '-b:a', '128k',          // Bitrate audio
            '-movflags', '+faststart', // Streaming-friendly
            $outputPath,
        ]);
    }
}