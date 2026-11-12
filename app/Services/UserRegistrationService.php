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
use App\Exceptions\RegistroRequiereDatosException;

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

        // UT de Nayarit: sus programas ya llevan el nombre de Ing/Lic desde el
        // primer cuatrimestre, así que no necesitan mapeo.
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
        // 1. IDENTIFICAR LA UNIVERSIDAD POR EL DOMINIO
        // ============================================
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \Exception('Escribe un correo válido.');
        }

        $dominio = substr(strrchr($email, "@"), 1);
        $universidad = Universidad::where('dominio', $dominio)->first();

        if (!$universidad) {
            $aceptados = Universidad::all()
                ->filter(fn($u) => $u->registro_abierto !== false)
                ->map(fn($u) => '@' . $u->dominio)->implode(', ');
            throw new \Exception('Solo se aceptan correos institucionales de las universidades de RedUT: ' . $aceptados . '.');
        }

        // Solo se cierra si está apagado a propósito (false). Si la columna aún no existe
        // (falta correr la migración) el registro sigue abierto como siempre.
        if ($universidad->registro_abierto === false) {
            throw new \Exception('El registro para estudiantes de la ' . $universidad->nombre . ' abrirá muy pronto.');
        }

        // ============================================
        // 2. LEER EL CORREO SEGÚN EL FORMATO DE CADA UNIVERSIDAD
        //    (prefijo de carrera, año de ingreso y matrícula)
        // ============================================
        $userPart = explode('@', $email)[0]; // Ej: al05-023-0323  |  pa-320046

        if ($universidad->patron_matricula && !preg_match($universidad->patron_matricula, $userPart)) {
            $ejemplo = $universidad->ejemplo_correo ? ' Ejemplo: ' . $universidad->ejemplo_correo : '';
            throw new \Exception('El formato del correo no corresponde a un correo de estudiante de la ' . $universidad->nombre . '.' . $ejemplo);
        }

        ['prefijo' => $prefijo, 'anio' => $anioIngreso, 'matricula' => $matricula] = $this->leerCorreo($universidad, $userPart);

        // ============================================
        // 3. CARRERA (por el prefijo del correo, o elegida por el estudiante
        //    en universidades cuyo correo no la identifica)
        // ============================================
        $carreraPrefijo = CarreraPrefijoMatricula::with('carrera.direccionAcademica', 'carrera.nivelEstudio')
            ->where('universidad_id', $universidad->id)
            ->where('prefijo', $prefijo)
            ->first();

        $carreraBase = $carreraPrefijo?->carrera;
        $requiere = [];

        if (!$carreraBase) {
            if ($anioIngreso) {
                // Si el correo trae el año (UTC), su prefijo de carrera SIEMPRE debe existir
                throw new \Exception('Tu carrera todavía no está disponible en RedUT (código "' . $prefijo . '"). Verifica tu correo.');
            }

            $elegida = !empty($data['carrera_id'])
                ? $this->carrerasSeleccionables($universidad)->firstWhere('id', (int) $data['carrera_id'])
                : null;

            if ($elegida) {
                $carreraBase = Carrera::with('direccionAcademica', 'nivelEstudio')->find($elegida->id);
            } else {
                $requiere[] = 'carrera_id';
            }
        }

        // ============================================
        // 4. AÑO DE INGRESO (del correo, o elegido por el estudiante)
        // ============================================
        // El correo no trae el año (UTNay) → lo elige el estudiante
        if (!$anioIngreso) {
            $anioElegido = (int) ($data['anio_ingreso'] ?? 0);
            if (in_array($anioElegido, $this->aniosIngresoValidos(), true)) {
                $anioIngreso = $anioElegido;
            } else {
                $requiere[] = 'anio_ingreso';
            }
        }

        if ($requiere) {
            throw new RegistroRequiereDatosException(
                $requiere,
                [
                    'anios'    => $this->aniosIngresoValidos(),
                    'carreras' => in_array('carrera_id', $requiere)
                        ? $this->carrerasSeleccionables($universidad)->map(fn($c) => ['id' => $c->id, 'nombre' => $c->nombre])->values()->all()
                        : [],
                ],
                [
                    'universidad' => $universidad->nombre,
                    'carrera'     => $carreraBase?->nombre,
                    'direccion'   => $carreraBase?->direccionAcademica?->nombre,
                ]
            );
        }

        if (!$anioIngreso) {
            throw new \Exception('No se pudo determinar tu año de ingreso desde el correo.');
        }

        // ============================================
        // 5. CALCULAR FECHAS ACADÉMICAS
        // ============================================
        // Los cursos inician siempre en Septiembre
        $fechaIngreso = Carbon::createFromDate($anioIngreso, 9, 1);
        $mesesDesdeIngreso = $fechaIngreso->diffInMonths(now());

        // Plan nuevo (>=2024): 3 años 4 meses = 40 meses | Plan antiguo: 3 años 8 meses = 44 meses
        $mesesLimite = $anioIngreso >= 2024 ? 40 : 44;
        $tipoPlan = $anioIngreso >= 2024 ? 'Nuevo (3 años 4 meses)' : 'Antiguo (3 años 8 meses)';

        // Programas que solo son TSU (sin continuidad a Ing/Lic), p. ej. TSU en Inteligencia Artificial (UTNay)
        $esSoloTsu = strtolower($carreraBase->nivelEstudio->nombre ?? '') === 'tsu'
            && !isset($this->mapeoCarreras[$carreraBase->codigo]);
        if ($esSoloTsu) {
            $mesesLimite = 24;
            $tipoPlan = 'TSU (2 años)';
        }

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
                // Programa con nombre de Ing/Lic desde el inicio (UTNay) o sin continuidad
                $nivelBase = strtolower($carreraBase->nivelEstudio->nombre ?? '');
                $nivel = $nivelBase === 'licenciatura' ? 'Licenciatura' : ($nivelBase === 'tsu' ? 'TSU' : 'Ingeniería');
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
            '_direccion_nombre'        => $carreraBase->direccionAcademica?->nombre ?? $carreraBase->direccionAcademica?->codigo ?? 'Sin dirección',
            '_nivel'                   => $nivel,
            '_tipo_plan'               => $tipoPlan,
            '_cuatrimestre_actual'     => $cuatrimestreActual,
            '_fecha_ingreso_formato'   => $fechaIngreso->format('d/m/Y'),
            '_fecha_graduacion_formato' => $fechaGraduacionEsperada->format('d/m/Y'),
        ];
    }

    // ============================================================
    // FORMATO DE CORREO DE CADA UNIVERSIDAD
    // Para agregar otra UT: registrar la universidad (UniversidadesSeeder),
    // sus carreras y prefijos, y agregar aquí cómo se lee su correo.
    // ============================================================

    /**
     * Devuelve ['prefijo' => código de carrera, 'anio' => año de ingreso (int|null), 'matricula' => string]
     *
     * @throws \Exception si el correo no tiene el formato de esa universidad
     */
    private function leerCorreo(Universidad $universidad, string $userPart): array
    {
        switch (strtoupper($universidad->codigo)) {

            // UT de la Costa: al05-023-0323
            //   al05 = alumno + carrera 05 | 023 = número | 03 fijo + 23 = año 2023
            case 'UTC':
                if (!preg_match('/^(al\d{2})-\d{3}-\d{2}(\d{2})$/i', $userPart, $m)) {
                    throw new \Exception('Formato inválido. Debe ser: al00-000-0000@' . $universidad->dominio);
                }
                return [
                    'prefijo'   => strtolower($m[1]),
                    'anio'      => 2000 + (int) $m[2],
                    'matricula' => substr($userPart, 2), // "05-023-0323"
                ];

            // UT de Nayarit: pa-320046  |  tu-XXXXXX
            //   letras = carrera (PA = Procesos Alimentarios/Alimentos, TU = Turismo)
            //   números = matrícula; NO traen el año de ingreso → el estudiante lo elige.
            case 'UTNAY':
                if (!preg_match('/^([a-z]{2,5})-(\d{4,8})$/i', $userPart, $m)) {
                    throw new \Exception('Formato inválido. Debe ser como: pa-000000@' . $universidad->dominio);
                }
                return [
                    'prefijo'   => strtolower($m[1]),
                    'anio'      => null,
                    'matricula' => strtolower($userPart), // "pa-320046"
                ];

            default:
                throw new \Exception('El registro para la ' . $universidad->nombre . ' todavía no está configurado.');
        }
    }

    /**
     * Años de ingreso que todavía no egresan (entrada el 1 de septiembre).
     * Ej. en nov-2026: [2026, 2025, 2024, 2023]
     */
    public function aniosIngresoValidos(): array
    {
        $hoy = now();
        $ultimo = $hoy->month >= 9 ? $hoy->year : $hoy->year - 1;
        $anios = [];
        for ($a = $ultimo; $a >= $ultimo - 4; $a--) {
            $limite = $a >= 2024 ? 40 : 44;
            if (Carbon::createFromDate($a, 9, 1)->addMonths($limite)->isFuture()) {
                $anios[] = $a;
            }
        }
        return $anios;
    }

    /**
     * Carreras que el estudiante puede elegir en su universidad: las de entrada
     * (no las de continuidad Ing/Lic que se asignan solas después del TSU).
     */
    public function carrerasSeleccionables(Universidad $universidad)
    {
        $continuidad = array_values($this->mapeoCarreras);

        return Carrera::whereHas('direccionAcademica', fn($q) => $q->where('universidad_id', $universidad->id))
            ->whereNotIn('codigo', $continuidad)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'codigo']);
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