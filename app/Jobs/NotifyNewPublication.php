<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use App\Models\Notification;
use App\Events\UserGeneratedNotification;
use Illuminate\Support\Facades\Log;

class NotifyNewPublication implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $type;
    protected $publicationId;
    protected $title;

    /**
     * Create a new job instance.
     *
     * @param string $type 'news' or 'event'
     * @param int $publicationId
     * @param string $title
     */
    public function __construct($type, $publicationId, $title)
    {
        $this->type = $type;
        $this->publicationId = $publicationId;
        $this->title = $title;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $tipo    = $this->type === 'news' ? 'new_news' : 'new_event';
        $mensaje = $this->type === 'news'
            ? 'Nueva publicación: ' . $this->title
            : 'Nuevo evento: ' . $this->title;
        $prefKey = $this->type === 'news' ? 'push_news' : 'push_events';
        $onlineSince = now()->subMinutes(3);

        // Solo estudiantes (rol_id = 4). Antes se hacía un registro y una llamada a Pusher
        // por estudiante dentro de la misma petición: con cientos de estudiantes la
        // publicación tardaba minutos. Ahora:
        //  - estudiantes conectados: aviso en tiempo real (evento + Pusher), como antes;
        //  - el resto: sus notificaciones se guardan en un solo INSERT por grupo y las ven
        //    al abrir RedUT.
        User::where('rol_id', 4)
            ->select(['id', 'last_seen_at'])
            ->with('settings:id,user_id,notification_preferences')
            ->chunkById(500, function ($users) use ($tipo, $mensaje, $prefKey, $onlineSince) {
                $now  = now();
                $rows = [];

                foreach ($users as $user) {
                    $raw   = $user->settings->notification_preferences ?? null;
                    $prefs = is_string($raw) ? (json_decode($raw, true) ?: []) : ($raw ?? []);
                    if (isset($prefs[$prefKey]) && ! $prefs[$prefKey]) {
                        continue;
                    }

                    if ($user->last_seen_at && $user->last_seen_at->gte($onlineSince)) {
                        event(new UserGeneratedNotification(
                            $user->id, $tipo, $mensaje, $this->type, $this->publicationId, ['title' => $this->title]
                        ));
                        continue;
                    }

                    $rows[] = [
                        'user_id'      => $user->id,
                        'tipo'         => $tipo,
                        'mensaje'      => $mensaje,
                        'related_type' => $this->type,
                        'related_id'   => $this->publicationId,
                        'data'         => json_encode(['title' => $this->title]),
                        'leida'        => false,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ];
                }

                if ($rows) {
                    Notification::insert($rows);
                }
            });
    }
}
