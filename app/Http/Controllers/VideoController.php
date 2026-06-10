<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Illuminate\Support\Facades\Cookie;

class VideoController extends Controller
{  
    // Configura variables de entorno para yt-dlp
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
 // Asegura que la carpeta de salida exista
    private function getOutputFolder(): string
    {
        $folder = storage_path('app/private/downloads');
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }
        return $folder;
    }

    // Almacena el estado en caché
public function download(Request $request)
{
    $validated = $request->validate([
     'url'     => ['required', 'url', 'max:2048'],
    'format'  => ['nullable', 'in:mp4,mp3'],
    'quality' => ['nullable', 'in:best,1080,720,480,360'],
    'job_id'  => ['required', 'string'],
    ]); 

    $url       = $validated['url'];
    $format    = $validated['format'] ?? 'mp4';
    $jobId     = $validated['job_id'];
    $quality = $validated['quality'] ?? 'best';
    $binary    = 'C:\bin\yt-dlp.exe';
    $outputDir = $this->getOutputFolder();
    $sessionId = Str::uuid()->toString();

    if ($format === 'mp3') {
        $formatArgs = ['-x', '--audio-format', 'mp3', '--audio-quality', '0'];
    } else {
        $formatArgs = match($quality) {
        '1080' => ['-f', 'bestvideo[height<=1080][ext=mp4]+bestaudio[ext=m4a]/bestvideo[height<=1080]+bestaudio/best'],
        '720'  => ['-f', 'bestvideo[height<=720][ext=mp4]+bestaudio[ext=m4a]/bestvideo[height<=720]+bestaudio/best'],
        '480'  => ['-f', 'bestvideo[height<=480][ext=mp4]+bestaudio[ext=m4a]/bestvideo[height<=480]+bestaudio/best'],
        '360'  => ['-f', 'bestvideo[height<=360][ext=mp4]+bestaudio[ext=m4a]/bestvideo[height<=360]+bestaudio/best'],
        default => ['-f', 'bestvideo[ext=mp4]+bestaudio[ext=m4a]/best[ext=mp4]/best'],
    };
    }

    $outputTemplate = $outputDir . '\\' . $sessionId . '_%(title)s.%(ext)s';

    $args = array_merge(
        [$binary],
        $formatArgs,
        [
            '--no-playlist',
            '--no-part',
            '--restrict-filenames',
            '--windows-filenames',
            '--cookies', storage_path('app/cookies.txt'),
            '--print', 'after_move:filepath',
            '-o', $outputTemplate,
            $url,
        ]
    );

    $process = new Process($args);
    $process->setTimeout(600);
    $process->setIdleTimeout(60);
    $process->setEnv($this->getEnv());
    $process->run();

    if (!$process->isSuccessful()) {
        // Marcar como error en caché
        cache()->put("download_{$jobId}", ['status' => 'error'], now()->addMinutes(5));

        if (config('app.debug')) {
            return response('yt-dlp error: ' . substr($process->getErrorOutput(), 0, 300), 500);
        }
        return response('Error al descargar.', 500);
    }

    $downloadedPath = trim($process->getOutput());
     // A veces yt-dlp no imprime la ruta, así que buscamos el archivo más reciente en la carpeta
    if (empty($downloadedPath) || !file_exists($downloadedPath)) {
        $files = glob($outputDir . '\\' . $sessionId . '_*');
        if (empty($files)) {
            cache()->put("download_{$jobId}", ['status' => 'error'], now()->addMinutes(5));
            return response('Archivo no encontrado.', 500);
        }
        $downloadedPath = $files[0];
    }

    // Marcar como listo en caché
    cache()->put("download_{$jobId}", [
        'status'   => 'ready',
        'path'     => $downloadedPath,
        'filename' => basename($downloadedPath),
    ], now()->addMinutes(5));

    return response()->download($downloadedPath, basename($downloadedPath))
        ->deleteFileAfterSend(true);
}

// Endpoint que el JS consulta cada segundo
public function status(string $id)
{
    $data = cache()->get("download_{$id}");

    if (!$data) {
        return response()->json(['status' => 'processing']);
    }

    return response()->json($data);
}

}
