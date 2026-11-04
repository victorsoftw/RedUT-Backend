<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Sirve las imágenes y archivos subidos por los usuarios (fotos, posts, eventos, PDFs).
 *
 * - Con MEDIA_DISK=r2 redirige a la URL pública de Cloudflare R2.
 * - Con MEDIA_DISK=public lee del volumen storage/app/public, pero SOLO archivos que
 *   estén realmente dentro de esa carpeta: se rechaza "..", rutas absolutas y cualquier
 *   ruta que, ya resuelta, salga del volumen (evita leer archivos del servidor).
 */
class MediaController extends Controller
{
    /** GET /media/file?path=profiles/foto.jpg  (la que usa el frontend) */
    public function show(Request $request)
    {
        return $this->serve((string) $request->query('path', ''));
    }

    /** GET /media/{path}  (compatibilidad con URLs antiguas) */
    public function showPath(string $path)
    {
        return $this->serve($path);
    }

    private function serve(string $path)
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
            return response()->json(['error' => 'Ruta de archivo no válida'], 400);
        }

        $disk = config('filesystems.media_disk', 'public');

        if ($disk !== 'public') {
            return redirect(Storage::disk($disk)->url($path));
        }

        $base = realpath(storage_path('app/public'));
        $fullPath = realpath(storage_path('app/public/' . $path));

        if (! $base || ! $fullPath
            || ! str_starts_with($fullPath, $base . DIRECTORY_SEPARATOR)
            || ! is_file($fullPath)) {
            return response()->json(['error' => 'Archivo no encontrado'], 404);
        }

        return response()->file($fullPath, [
            'Content-Type' => File::mimeType($fullPath) ?: 'application/octet-stream',
            'Cache-Control' => 'public, max-age=31536000',
        ]);
    }
}
