<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/legal/terminos', 'legal.terminos');
Route::view('/legal/privacidad', 'legal.privacidad');
Route::view('/legal/cookies', 'legal.cookies');

// Serve files directly from the storage volume using a unique route name to avoid static file conflicts
Route::get('/media/file', function (\Illuminate\Http\Request $request) {
    $path = $request->query('path');
    if (!$path) {
        return response()->json(['error' => 'Path is required'], 400);
    }

    $disk = config('filesystems.media_disk', 'public');

    if ($disk !== 'public') {
        return redirect(\Illuminate\Support\Facades\Storage::disk($disk)->url($path));
    }

    $fullPath = storage_path('app/public/' . $path);

    if (!file_exists($fullPath)) {
        return response()->json([
            'error' => 'File not found',
            'path_requested' => $path,
        ], 404);
    }

    $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';

    return response()->file($fullPath, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=31536000'
    ]);
});

Route::get('/media/{path}', function ($path) {
    $fullPath = storage_path('app/public/' . $path);
    
    if (!file_exists($fullPath)) {
        return response()->json([
            'error' => 'File not found',
            'requested_path' => $path,
            'full_path' => $fullPath,
            'directory_contents' => is_dir(dirname($fullPath)) ? scandir(dirname($fullPath)) : 'Directory does not exist',
            'volume_contents' => is_dir(storage_path('app/public')) ? scandir(storage_path('app/public')) : 'Volume does not exist'
        ], 404);
    }
    
    $mimeType = \Illuminate\Support\Facades\File::mimeType($fullPath);
    
    return response()->file($fullPath, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=31536000'
    ]);
})->where('path', '.*');

Route::get('/debug', function() {
    return response()->json([
        'public_path' => public_path(),
        'public_contents' => scandir(public_path()),
        'public_media_exists' => file_exists(public_path('media')),
        'public_storage_exists' => file_exists(public_path('storage')),
    ]);
});
