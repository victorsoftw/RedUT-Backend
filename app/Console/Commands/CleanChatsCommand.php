<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\GlobalMessage;
use App\Models\Conversation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CleanChatsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chats:clean';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Limpia mensajes efímeros, DMs de egresados y purga cuentas canceladas hace +4 meses.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Iniciando mantenimiento nocturno del servidor...');
        
        DB::beginTransaction();
        try {
            // RF-153: Borrar mensajes < 48 hrs de otras UTs (no UTC)
            $UTC_ID = 1;
            $limiteGlobal = now()->subHours(48);

            $cantidadBorrados = GlobalMessage::where('chat_type', 'universidad')
                ->where('universidad_id', '!=', $UTC_ID)
                ->where('created_at', '<', $limiteGlobal)
                ->delete();

            $this->info("Borrados {$cantidadBorrados} mensajes antiguos de chats de otras UTs.");

            // RF-156: Borrar DMs si al menos uno es egresado
            $conversationsQuery = Conversation::whereHas('user1', function ($query) {
                $query->where('estado', 'egresado');
            })->orWhereHas('user2', function ($query) {
                $query->where('estado', 'egresado');
            });

            $cantidadConvBorradas = $conversationsQuery->count();
            
            // Ojo: Esto en cascada borrará todos los messages debido a las foreign keys
            $conversationsQuery->each(function ($conv) {
                $conv->messages()->delete();
                $conv->delete();
            });

            $this->info("Borradas {$cantidadConvBorradas} conversaciones privadas (1 a 1) por graduación.");

            // ==== NUEVA REGLA (Gestión de Soft Deletes -> Hard Deletes) ====
            // Si un usuario desactivó su cuenta hace más de 4 meses, lo borramos de la BD permanentemente
            $limiteDesactivacion = now()->subMonths(4);
            $usuariosBorradosPermanente = User::onlyTrashed()
                ->where('deleted_at', '<', $limiteDesactivacion)
                ->get();
            
            $cantidadUsuariosBorrados = $usuariosBorradosPermanente->count();

            foreach ($usuariosBorradosPermanente as $usuarioFantasma) {
                // Al ejecutar forceDelete, TODA la DB hace cascada: se borran sus posts, likes, y DMs.
                // En GlobalMessages el user_id pasará a NULL y será un "egresado anónimo".
                $usuarioFantasma->forceDelete();
            }

            $this->info("Se purgaron {$cantidadUsuariosBorrados} cuentas permanentemente por inactividad (+4 meses).");

            DB::commit();
            $this->info('Mantenimiento terminado con éxito.');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Ocurrió un error al limpiar los chats: ' . $e->getMessage());
        }
    }
}
