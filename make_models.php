<?php
$models = [
    'Event' => ['table' => 'events', 'fillable' => ['created_by', 'universidad_id', 'titulo', 'descripcion', 'lugar', 'fecha_inicio', 'fecha_fin', 'categoria', 'imagen_portada', 'visibilidad', 'publicado', 'fecha_publicacion', 'estado', 'vistas']],
    'EventImage' => ['table' => 'event_images', 'fillable' => ['event_id', 'imagen_url', 'orden']],
    'EventAttachment' => ['table' => 'event_attachments', 'fillable' => ['event_id', 'file_url', 'file_name', 'file_type', 'file_size']],
    'EventComment' => ['table' => 'event_comments', 'fillable' => ['event_id', 'user_id', 'contenido']],
    'EventCommentReply' => ['table' => 'event_comment_replies', 'fillable' => ['comment_id', 'user_id', 'contenido']],
    'EventReaction' => ['table' => 'event_reactions', 'fillable' => ['event_id', 'user_id', 'emoji']],
    
    'News' => ['table' => 'news', 'fillable' => ['created_by', 'universidad_id', 'tipo', 'prioridad', 'titulo', 'contenido', 'imagen_portada', 'publicado', 'fecha_publicacion', 'vistas']],
    'NewsImage' => ['table' => 'news_images', 'fillable' => ['news_id', 'imagen_url', 'orden']],
    'NewsAttachment' => ['table' => 'news_attachments', 'fillable' => ['news_id', 'file_url', 'file_name', 'file_type', 'file_size']],
    'NewsComment' => ['table' => 'news_comments', 'fillable' => ['news_id', 'user_id', 'contenido']],
    'NewsCommentReply' => ['table' => 'news_comment_replies', 'fillable' => ['comment_id', 'user_id', 'contenido']],
    'NewsReaction' => ['table' => 'news_reactions', 'fillable' => ['news_id', 'user_id', 'emoji']],
    
    'StatisticsCache' => ['table' => 'statistics_cache', 'fillable' => ['user_id', 'universidad_id', 'tipo_estadistica', 'periodo', 'datos', 'expires_at']],
];

foreach ($models as $name => $data) {
    $fillable = implode("', '", $data['fillable']);
    $content = "<?php\n\nnamespace App\Models;\n\nuse Illuminate\Database\Eloquent\Factories\HasFactory;\nuse Illuminate\Database\Eloquent\Model;\nuse Illuminate\Database\Eloquent\SoftDeletes;\n\nclass $name extends Model\n{\n    use HasFactory, SoftDeletes;\n\n    protected \$table = '{$data['table']}';\n    protected \$fillable = ['$fillable'];\n\n    // Relaciones\n    public function user() { return \$this->belongsTo(User::class, 'user_id'); }\n    public function createdBy() { return \$this->belongsTo(User::class, 'created_by'); }\n}\n";
    file_put_contents('app/Models/' . $name . '.php', $content);
}
echo "Models created.\n";
