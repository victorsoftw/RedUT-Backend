<?php

namespace App\Notifications;

use App\Models\MarketplacePermissionRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MarketplacePermissionDecision extends Notification
{
    use Queueable;

    public function __construct(
        protected MarketplacePermissionRequest $solicitud
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $aprobada  = $this->solicitud->status === 'aprobada';
        $categoria = $this->solicitud->category->nombre ?? 'Alimentos y Bebidas';

        return [
            'type'          => 'marketplace_permission',
            'status'        => $this->solicitud->status,
            'category'      => $categoria,
            'category_id'   => $this->solicitud->category_id,
            'message'       => $aprobada
                ? "Tu solicitud para publicar en \"{$categoria}\" fue aprobada. ¡Ya puedes publicar en esa categoría!"
                : "Tu solicitud para publicar en \"{$categoria}\" fue rechazada.",
            'admin_comment' => $this->solicitud->admin_comment,
        ];
    }
}
