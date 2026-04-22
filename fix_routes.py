import re

with open('routes/api.php', 'rb') as f:
    content = f.read()

# Remove null bytes
content = content.replace(b'\x00', b'')

# Convert to string
text = content.decode('utf-8', errors='ignore')

# Remove the previously appended bad block if it exists
text = re.sub(r'// =+[\r\n]+// M.DULOS DE COORDINADOR.*?}\);\s*', '', text, flags=re.DOTALL)

# New routes to append
new_routes = """

// ==========================================================
// MODULOS DE COORDINADOR (Rol 3)
// ==========================================================
Route::middleware(['auth:sanctum', 'role:3'])->prefix('coordinator')->group(function () {
    // Eventos
    Route::get('events', [App\Http\Controllers\CoordinatorEventController::class, 'index']);
    Route::post('events', [App\Http\Controllers\CoordinatorEventController::class, 'store']);
    Route::put('events/{id}', [App\Http\Controllers\CoordinatorEventController::class, 'update']);
    Route::delete('events/{id}', [App\Http\Controllers\CoordinatorEventController::class, 'destroy']);
    
    // Noticias y Anuncios
    Route::get('news', [App\Http\Controllers\CoordinatorNewsController::class, 'index']);
    Route::post('news', [App\Http\Controllers\CoordinatorNewsController::class, 'store']);
    Route::put('news/{id}', [App\Http\Controllers\CoordinatorNewsController::class, 'update']);
    Route::delete('news/{id}', [App\Http\Controllers\CoordinatorNewsController::class, 'destroy']);
    
    // Estadisticas
    Route::get('stats', [App\Http\Controllers\CoordinatorStatsController::class, 'index']);
});

// Rutas Publicas (para Estudiantes/Todos)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('events', [App\Http\Controllers\CoordinatorEventController::class, 'index']);
    Route::get('news', [App\Http\Controllers\CoordinatorNewsController::class, 'index']);
});
"""

with open('routes/api.php', 'w', encoding='utf-8') as f:
    f.write(text.strip() + new_routes)

print("api.php updated successfully!")
