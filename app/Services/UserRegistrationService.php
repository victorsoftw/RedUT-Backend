<?php

namespace App\Services;

use App\Models\User;
use App\Models\Universidad;
use App\Models\CarreraPrefijoMatricula;
use App\Models\Carrera;
use App\Mail\WelcomeMail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class UserRegistrationService
{
    /**
     * Mapeo completo de carreras TSU → Ingeniería/Licenciatura
     */
    private $mapeoCarreras = [
        // DIRECCIÓN DE TECNOLOGÍAS DE LA INFORMACIÓN
        'tidsm' => 'idgs',
        
        // DIRECCIÓN DE NEGOCIOS
        'tsu_admin' => 'lic_rrhh',
        'tsu_mercadotecnia' => 'lic_innovacion_mercado',
        'tsu_turismo' => 'lic_desarrollo_turistico',
        'tsu_gastronomia' => 'lic_gastronomia',
        'tsu_contaduria' => 'lic_contaduria',
        
        // DIRECCIÓN DE CIENCIAS AGROPECUARIAS
        'tsu_agro' => 'ing_agrobio',
        'tsu_procesos' => 'ing_procesos',
        'tsu_acuicultura' => 'ing_acuicultura',
    ];

    /**
     * Registra o valida un usuario basándose en su correo institucional
     * 
     * @param array $data Datos del usuario (nombre, email, password o google_id)
     * @param bool $fromGoogle Si viene de autenticación con Google
     * @return User
     * @throws \Exception
     */
    public function registerOrValidateUser(array $data, bool $fromGoogle = false)
    {
        $email = strtolower($data['email']);
        $nombre = $data['nombre'] ?? null;

        // ============================================
        // 1. VALIDAR DOMINIO DE LA UNIVERSIDAD
        // ============================================
        $dominio = substr(strrchr($email, "@"), 1);
        
        // VALIDACIÓN ESPECÍFICA para UT de la Costa
        if ($dominio !== 'utdelacosta.edu.mx') {
            throw new \Exception('Solo se permiten correos institucionales de @utdelacosta.edu.mx');
        }
        
        $universidad = Universidad::where('dominio', $dominio)->first();
        
        if (!$universidad) {
            throw new \Exception('El correo no pertenece a una universidad autorizada.');
        }

        // ============================================
        // 2. VALIDAR FORMATO DE MATRÍCULA
        // ============================================
        $userPart = explode('@', $email)[0]; // Ej: al05-023-0323
        
        // VALIDACIÓN ESPECÍFICA del formato al00-000-0000
        if (!preg_match('/^al\d{2}-\d{3}-\d{4}$/i', $userPart)) {
            throw new \Exception('Formato de matrícula inválido. Debe ser: al00-000-0000@utdelacosta.edu.mx');
        }
        
        // Validar también contra el patrón de la universidad (por si acaso)
        if (!preg_match($universidad->patron_matricula, $userPart)) {
            throw new \Exception('Formato de matrícula no válido.');
        }

        // ============================================
        // 3. OBTENER PREFIJO Y CARRERA BASE (TSU)
        // ============================================
        $prefijo = substr($userPart, 0, $universidad->longitud_prefijo); // Ej: al05
        
        $carreraPrefijo = CarreraPrefijoMatricula::with('carrera.direccionAcademica', 'carrera.nivelEstudio')
            ->where('universidad_id', $universidad->id)
            ->where('prefijo', $prefijo)
            ->first();
        
        if (!$carreraPrefijo) {
            throw new \Exception('Código de carrera no válido: ' . $prefijo);
        }

        // ============================================
        // 4. CALCULAR AÑO DE INGRESO
        // ============================================
        // Extraer los últimos 4 dígitos: -0323 → año 23 = 2023
        preg_match('/-(\d{4})$/', $userPart, $m);
        $ultimosCuatroDigitos = $m[1] ?? null;
        
        if (!$ultimosCuatroDigitos) {
            throw new \Exception('No se pudo determinar tu año de ingreso.');
        }
        
        // Los últimos 2 dígitos son el año: 0323 → 23 → 2023
        $anioCorto = substr($ultimosCuatroDigitos, 2, 2);
        $anioIngreso = 2000 + intval($anioCorto);

        // ============================================
        // 5. CALCULAR MESES DESDE EL INGRESO
        // ============================================
        $fechaIngreso = Carbon::createFromDate($anioIngreso, 9, 1);
        $mesesDesdeIngreso = $fechaIngreso->diffInMonths(now());

        // ============================================
        // 6. VERIFICAR SI YA EGRESÓ
        // ============================================
        // Plan 2024+: 3 años 4 meses = 40 meses (6 cuatrimestres TSU + 4 Ing)
        // Plan 2023-: 3 años 8 meses = 44 meses (6 cuatrimestres TSU + 5 Ing)
        $mesesLimite = $anioIngreso >= 2024 ? 40 : 44;
        
        if ($mesesDesdeIngreso >= $mesesLimite) {
            $fechaEgreso = $fechaIngreso->copy()->addMonths($mesesLimite);
            throw new \Exception('Estudiante egresado (fecha de egreso: ' . $fechaEgreso->format('d/m/Y') . '). No puedes registrarte.');
        }

        // ============================================
        // 7. DETERMINAR NIVEL ACADÉMICO REAL
        // ============================================
        $carreraBase = $carreraPrefijo->carrera;
        $carreraId = $carreraBase->id;
        
        // TSU dura 6 cuatrimestres = 24 meses
        $mesesTsu = 24;
        
        // Si el estudiante ya pasó el TSU, buscar la carrera de continuidad
        if ($mesesDesdeIngreso > $mesesTsu) {
            $codigoBase = $carreraBase->codigo;
            
            if (isset($this->mapeoCarreras[$codigoBase])) {
                $codigoContinuidad = $this->mapeoCarreras[$codigoBase];
                
                $carreraSuperior = Carrera::where('direccion_academica_id', $carreraBase->direccion_academica_id)
                    ->where('codigo', $codigoContinuidad)
                    ->whereHas('nivelEstudio', function($q) {
                        $q->whereIn('nombre', ['ingenieria', 'licenciatura']);
                    })
                    ->first();
                
                if ($carreraSuperior) {
                    $carreraId = $carreraSuperior->id;
                } else {
                    Log::warning("No se encontró carrera de continuidad", [
                        'codigo_buscado' => $codigoContinuidad,
                        'direccion_id' => $carreraBase->direccion_academica_id,
                        'carrera_base' => $codigoBase
                    ]);
                }
            }
        }

        // ============================================
        // 8. PREPARAR DATOS DEL USUARIO
        // ============================================
        $matricula = substr($userPart, 2); // al05-023-0323 → 05-023-0323
        
        $userData = [
            'nombre' => $nombre,
            'email' => $email,
            'username' => $userPart,
            'matricula' => $matricula,
            'universidad_id' => $universidad->id,
            'direccion_academica_id' => $carreraBase->direccion_academica_id,
            'carrera_id' => $carreraId,
            'anio_ingreso' => $anioIngreso,
            'estado' => 'activo',
            'rol_id' => 3, // 3 = estudiante
        ];

        // ============================================
        // 9. MANEJAR AUTENTICACIÓN CON GOOGLE
        // ============================================
        $isNewUser = false;
        
        if ($fromGoogle) {
            // BUSCAR SI EL USUARIO YA EXISTE
            $existingUser = User::where('email', $email)->first();
            
            if ($existingUser) {
                // Usuario existe: SOLO actualizar google_id y token
                $existingUser->update([
                    'google_id' => $data['google_id'] ?? $existingUser->google_id,
                    'google_token' => $data['google_token'] ?? $existingUser->google_token,
                    'email_verified_at' => $existingUser->email_verified_at ?? now(),
                ]);
                
                Log::info('Usuario existente actualizado con Google', ['email' => $email]);
                
                return $existingUser;
            }
            
            // Usuario nuevo con Google
            $isNewUser = true;
            $userData['email_verified_at'] = now();
            $userData['google_id'] = $data['google_id'] ?? null;
            $userData['google_token'] = $data['google_token'] ?? null;
            $userData['foto'] = null; 
            $userData['password'] = bcrypt(Str::random(24));
            
            Log::info('Nuevo usuario registrado con Google', ['email' => $email]);
        } else {
            $userData['password'] = Hash::make($data['password']);
            $userData['foto'] = null; 
        }

        // ============================================
        // 10. CREAR USUARIO
        // ============================================
        $user = User::create($userData);
        
        // Crear perfil vacío
        $user->profile()->create([]);

        // ============================================
        // 11. ENVIAR EMAIL DE BIENVENIDA
        // ============================================
        // CONDICIÓN MEJORADA: enviar si es nuevo usuario Y está verificado
        if ($isNewUser || ($user->wasRecentlyCreated && $user->email_verified_at)) {
            try {
                Mail::to($user->email)->send(new WelcomeMail($user));
                Log::info('📧 Correo de bienvenida enviado', ['email' => $user->email]);
            } catch (\Exception $e) {
                Log::error('❌ Error al enviar email de bienvenida', [
                    'email' => $user->email,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $user;
    }

    /**
     * Calcular el cuatrimestre actual del estudiante
     * 
     * @param int $anioIngreso
     * @return int Número de cuatrimestre (1-11)
     */
    public function calcularCuatrimestreActual($anioIngreso)
    {
        $fechaIngreso = Carbon::createFromDate($anioIngreso, 9, 1);
        $mesesDesdeIngreso = $fechaIngreso->diffInMonths(now());
        
        // Cada cuatrimestre = 4 meses
        $cuatrimestre = ceil($mesesDesdeIngreso / 4);
        
        return min($cuatrimestre, 11); // Máximo 11 cuatrimestres
    }
}