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
        'admin' => 'lic_rrhh',
        'mercadotecnia' => 'lic_innovacion_mercado',
        'turismo' => 'lic_desarrollo_turistico',
        'gastronomia' => 'lic_gastronomia',
        'contaduria' => 'lic_contaduria',
        
        // DIRECCIÓN DE CIENCIAS AGROPECUARIAS
        'agro' => 'ing_agrobio',
        'procesos' => 'ing_procesos',
        'acuicultura' => 'ing_acuicultura',
    ];

    // ============================================================
    // MÉTODO PRINCIPAL PARA REGISTRO POR EMAIL (RF-010 SEGURO)
    // Valida todo el correo PERO NO crea al usuario en BD.
    // Retorna el array de datos para guardar en caché.
    // ============================================================

    /**
     * Valida el correo institucional y extrae todos los datos del estudiante
     * SIN crear ningún registro en la base de datos.
     * 
     * Los campos prefijados con '_' son solo para mostrar en UI y no se guardan.
     * 
     * @throws \Exception con mensaje amigable si hay algún problema
     */
    public function validateAndExtractData(array $data): array
    {
        $email = strtolower(trim($data['email']));
        $nombre = trim($data['nombre'] ?? '');

        // ============================================
        // 1. VALIDAR DOMINIO DE LA UNIVERSIDAD
        // ============================================
        $dominio = substr(strrchr($email, "@"), 1);

        // Validación específica para UT de la Costa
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

        if (!preg_match('/^al\d{2}-\d{3}-\d{4}$/i', $userPart)) {
            throw new \Exception('Formato de matrícula inválido. Debe ser: al00-000-0000@utdelacosta.edu.mx');
        }

        if (!preg_match($universidad->patron_matricula, $userPart)) {
            throw new \Exception('Formato de matrícula no válido para esta universidad.');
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
            throw new \Exception('Código de carrera no reconocido: "' . $prefijo . '". Verifica tu correo.');
        }

        // ============================================
        // 4. CALCULAR AÑO DE INGRESO
        // ============================================
        // Extraer los últimos 4 dígitos: al05-023-0323 → 0323 → año 23 = 2023
        preg_match('/(\d{4})$/', $userPart, $m);
        $ultimosCuatroDigitos = $m[1] ?? null;

        if (!$ultimosCuatroDigitos) {
            throw new \Exception('No se pudo determinar tu año de ingreso desde la matrícula.');
        }

        $anioCorto = substr($ultimosCuatroDigitos, 2, 2); // Ej: "23"
        $anioIngreso = 2000 + intval($anioCorto);          // 2023

        // ============================================
        // 5. CALCULAR FECHAS ACADÉMICAS
        // ============================================
        // Los cursos inician siempre en Septiembre
        $fechaIngreso = Carbon::createFromDate($anioIngreso, 9, 1);
        $mesesDesdeIngreso = $fechaIngreso->diffInMonths(now());

        // Plan nuevo (>=2024): 3 años 4 meses = 40 meses | Plan antiguo: 3 años 8 meses = 44 meses
        $mesesLimite = $anioIngreso >= 2024 ? 40 : 44;
        $tipoPlan = $anioIngreso >= 2024 ? 'Nuevo (3 años 4 meses)' : 'Antiguo (3 años 8 meses)';

        // ============================================
        // 6. VERIFICAR SI YA EGRESÓ
        // ============================================
        if ($mesesDesdeIngreso >= $mesesLimite) {
            $fechaEgreso = $fechaIngreso->copy()->addMonths($mesesLimite);
            throw new \Exception(
                'Esta matrícula corresponde a un egresado (fecha de graduación: ' .
                $fechaEgreso->format('d/m/Y') .
                '). Los egresados no pueden registrarse en RedUT.'
            );
        }

        // ============================================
        // 7. DETERMINAR NIVEL ACADÉMICO ACTUAL (TSU o ING)
        // ============================================
        $carreraBase = $carreraPrefijo->carrera;
        $carreraId = $carreraBase->id;
        $nivel = 'TSU'; // Por defecto

        // TSU dura 6 cuatrimestres = 24 meses
        $mesesTsu = 24;

        if ($mesesDesdeIngreso > $mesesTsu) {
            // El estudiante ya pasó a Ingeniería/Licenciatura
            $codigoBase = $carreraBase->codigo;

            if (isset($this->mapeoCarreras[$codigoBase])) {
                $codigoContinuidad = $this->mapeoCarreras[$codigoBase];

                $carreraSuperior = Carrera::where('direccion_academica_id', $carreraBase->direccion_academica_id)
                    ->where('codigo', $codigoContinuidad)
                    ->with('nivelEstudio')
                    ->first();

                if ($carreraSuperior) {
                    $carreraId = $carreraSuperior->id;
                    $nivelNombre = strtolower($carreraSuperior->nivelEstudio->nombre ?? '');
                    $nivel = ($nivelNombre === 'licenciatura') ? 'Licenciatura' : 'Ingeniería';
                } else {
                    $nivel = 'Ingeniería';
                    Log::warning('No se encontró carrera de continuidad', [
                        'codigo_buscado' => $codigoContinuidad,
                        'direccion_id'   => $carreraBase->direccion_academica_id,
                        'carrera_base'   => $codigoBase,
                    ]);
                }
            } else {
                $nivel = 'Ingeniería';
            }
        }

        // Obtener carrera final para mostrar en UI
        $carreraFinal = ($carreraId !== $carreraBase->id)
            ? Carrera::with('direccionAcademica')->find($carreraId)
            : $carreraBase;

        // ============================================
        // 8. CALCULAR CUATRIMESTRE Y FECHA GRADUACIÓN
        // ============================================
        $cuatrimestreActual = min((int) ceil($mesesDesdeIngreso / 4), 11);
        $fechaGraduacionEsperada = $fechaIngreso->copy()->addMonths($mesesLimite);
        $matricula = substr($userPart, 2); // Quitar "al" → "05-023-0323"

        // ============================================
        // 9. RETORNAR DATOS (sin guardar nada en BD)
        // ============================================
        return [
            // === Campos para BD ===
            'nombre'                   => $nombre,
            'email'                    => $email,
            'username'                 => $userPart,
            'matricula'                => $matricula,
            'password'                 => $data['password'] ?? null,  // Se hashea en createUserFromData()
            'universidad_id'           => $universidad->id,
            'direccion_academica_id'   => $carreraBase->direccion_academica_id,
            'carrera_id'               => $carreraId,
            'anio_ingreso'             => $anioIngreso,
            'fecha_ingreso'            => $fechaIngreso->toDateString(),
            'fecha_graduacion_esperada' => $fechaGraduacionEsperada->toDateString(),
            'duracion_plan_meses'      => $mesesLimite,
            'nivel_actual'             => $nivel,
            'estado'                   => 'activo',
            'rol_id'                   => 4,

            // === Campos solo para mostrar en UI (prefijo _) ===
            '_universidad_nombre'      => $universidad->nombre,
            '_universidad_nombre_corto' => $universidad->nombre_corto ?? $universidad->nombre,
            '_carrera_nombre'          => $carreraFinal?->nombre ?? $carreraBase->nombre,
            '_direccion_nombre'        => $carreraBase->direccionAcademica?->codigo ?? 'Sin dirección',
            '_nivel'                   => $nivel,
            '_tipo_plan'               => $tipoPlan,
            '_cuatrimestre_actual'     => $cuatrimestreActual,
            '_fecha_ingreso_formato'   => $fechaIngreso->format('d/m/Y'),
            '_fecha_graduacion_formato' => $fechaGraduacionEsperada->format('d/m/Y'),
        ];
    }

    // ============================================================
    // CREAR USUARIO EN BD (solo se llama tras verificar email)
    // ============================================================

    /**
     * Crea el usuario en la base de datos a partir de datos ya validados.
     * Separa automáticamente los campos de display (prefijados con _).
     * 
     * @param array $userData Datos del método validateAndExtractData()
     * @param bool  $markVerified Si debe marcar email_verified_at = now()
     */
    public function createUserFromData(array $userData, bool $markVerified = true): User
    {
        // Separar campos de display (prefijo _) de campos de BD
        $dbData = array_filter(
            $userData,
            fn($key) => !str_starts_with($key, '_'),
            ARRAY_FILTER_USE_KEY
        );

        // Hashear contraseña
        if (!empty($dbData['password'])) {
            $dbData['password'] = Hash::make($dbData['password']);
        } else {
            // Para usuarios Google o casos sin password, generar uno aleatorio
            $dbData['password'] = Hash::make(Str::random(32));
        }

        // Marcar como verificado
        if ($markVerified) {
            $dbData['email_verified_at'] = now();
        }

        // Crear usuario
        $user = User::create($dbData);

        // Crear perfil vacío asociado
        $user->profile()->create([]);

        Log::info('✅ Usuario creado desde datos validados', [
            'id'    => $user->id,
            'email' => $user->email,
        ]);

        return $user;
    }

    // ============================================================
    // GOOGLE OAUTH — Valida + crea directamente (Google ya verificó)
    // ============================================================

    /**
     * Para autenticación con Google:
     * - Si el usuario ya existe, actualiza sus credenciales de Google.
     * - Si es nuevo, valida el correo, crea el usuario y envía bienvenida.
     */
    public function registerOrValidateUser(array $data, bool $fromGoogle = false): User
    {
        $email = strtolower(trim($data['email']));

        // Si el usuario ya existe, actualizar solo tokens de Google
        $existingUser = User::where('email', $email)->first();

        if ($existingUser) {
            $existingUser->update([
                'google_id'          => $data['google_id'] ?? $existingUser->google_id,
                'google_token'       => $data['google_token'] ?? $existingUser->google_token,
                'email_verified_at'  => $existingUser->email_verified_at ?? now(),
            ]);

            Log::info('Usuario existente autenticado con Google', ['email' => $email]);
            return $existingUser;
        }

        // Usuario nuevo con Google → validar y crear
        $userData = $this->validateAndExtractData($data);

        // Agregar campos específicos de Google
        $userData['google_id']    = $data['google_id'] ?? null;
        $userData['google_token'] = $data['google_token'] ?? null;
        $userData['foto']         = $data['foto'] ?? null;
        // No password explícito; createUserFromData generará uno aleatorio

        $user = $this->createUserFromData($userData, markVerified: true);

        // Enviar email de bienvenida (DESACTIVADO TEMPORALMENTE)
        /*
        try {
            Mail::to($user->email)->send(new WelcomeMail($user));
            Log::info('✅ Email de bienvenida enviado (Google)', ['email' => $email]);
        } catch (\Exception $e) {
            Log::error('❌ Error al enviar email de bienvenida (Google)', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
        }
        */

        return $user;
    }

    // ============================================================
    // UTILITARIOS
    // ============================================================

    /**
     * Calcula el cuatrimestre actual del estudiante (1-11)
     */
    public function calcularCuatrimestreActual(int $anioIngreso): int
    {
        $fechaIngreso = Carbon::createFromDate($anioIngreso, 9, 1);
        $mesesDesdeIngreso = $fechaIngreso->diffInMonths(now());
        $cuatrimestre = (int) ceil($mesesDesdeIngreso / 4);
        return min($cuatrimestre, 11);
    }
}