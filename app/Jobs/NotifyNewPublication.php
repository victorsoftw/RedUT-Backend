<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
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
        // Solo enviar a los estudiantes (rol_id = 4)
        User::where('rol_id', 4)->chunk(100, function ($users) {
            foreach ($users as $user) {
                // Revisar preferencias (por defecto en true)
                $prefs = is_string($user->settings->notification_preferences ?? null) 
                    ? json_decode($user->settings->notification_preferences, true) 
                    : ($user->settings->notification_preferences ?? []);
                
                $wantsPush = true;
                if ($this->type === 'news' && isset($prefs['push_news'])) {
                    $wantsPush = (bool) $prefs['push_news'];
                } elseif ($this->type === 'event' && isset($prefs['push_events'])) {
                    $wantsPush = (bool) $prefs['push_events'];
                }

                if ($wantsPush) {
                    $tipoStr = $this->type === 'news' ? 'new_news' : 'new_event';
                    $msgStr = $this->type === 'news' 
                        ? 'Nueva publicación: ' . $this->title 
                        : 'Nuevo evento: ' . $this->title;
                    
                    event(new UserGeneratedNotification(
                        $user->id,
                        $tipoStr,
                        $msgStr,
                        $this->type,
                        $this->publicationId,
                        ['title' => $this->title]
                    ));
                }
            }
        });
    }
}
