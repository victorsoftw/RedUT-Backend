<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PostTestController extends Controller
{
    public function test()
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json(['error' => 'No autenticado'], 401);
            }
            
            // Test 1: Usuario
            $test1 = [
                'user_id' => $user->id,
                'user_rol' => $user->rol_id,
                'user_nombre' => $user->nombre,
            ];
            
            // Test 2: Primer post
            $post = Post::with(['user', 'images'])->first();
            
            if (!$post) {
                return response()->json([
                    'message' => 'No hay posts',
                    'test1' => $test1,
                ], 200);
            }
            
            $test2 = [
                'post_id' => $post->id,
                'post_texto' => $post->texto,
                'user_exists' => $post->user ? true : false,
                'images_count' => $post->images ? $post->images->count() : 0,
            ];
            
            // Test 3: Imágenes
            $test3 = [];
            if ($post->images) {
                foreach ($post->images as $img) {
                    $test3[] = [
                        'id' => $img->id,
                        'imagen_url_raw' => $img->imagen_url,
                        'url_generated' => config('app.url') . '/media/file?path=' . $img->imagen_url,
                        'file_exists' => Storage::disk(config('filesystems.media_disk', 'public'))->exists($img->imagen_url),
                    ];
                }
            }
            
            return response()->json([
                'success' => true,
                'app_url' => config('app.url'),
                'test1_user' => $test1,
                'test2_post' => $test2,
                'test3_images' => $test3,
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => $this->safeError($e),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ], 500);
        }
    }
}




