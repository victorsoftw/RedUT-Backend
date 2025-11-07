<?php

namespace App\Services;

use App\Models\User;
use App\Models\Universidad;
use App\Models\CarreraPrefijoMatricula;
use App\Mail\WelcomeMail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Carbon\Carbon;

class UserRegistrationService
{
    public function registerOrValidateUser(array $data, bool $fromGoogle = false)
    {
        $email = strtolower($data['email']);
        $nombre = $data['nombre'] ?? null;

        // Validar dominio
        $dominio = substr(strrchr($email, "@"), 1);
        $universidad = Universidad::where('dominio', $dominio)->first();
        if (!$universidad) {
            throw new \Exception('El correo no pertenece a una universidad autorizada.');
        }

        // Validar matrícula
        $userPart = explode('@', $email)[0];
        if (!preg_match($universidad->patron_matricula, $userPart)) {
            throw new \Exception('Formato de matrícula no válido.');
        }

        // Prefijo y carrera
        $prefijo = substr($userPart, 0, $universidad->longitud_prefijo);
        $carreraPrefijo = CarreraPrefijoMatricula::with('carrera.direccionAcademica')
            ->where('universidad_id', $universidad->id)
            ->where('prefijo', $prefijo)
            ->first();
        if (!$carreraPrefijo) {
            throw new \Exception('No se encontró carrera asociada a tu matrícula.');
        }

        // Año de ingreso
        preg_match('/-(\d{4})$/', $userPart, $m);
        $anioIngreso = isset($m[1]) ? 2000 + intval(substr($m[1], 2, 2)) : null;
        if (!$anioIngreso) {
            throw new \Exception('No se pudo determinar tu año de ingreso.');
        }

        // Verificar egresado
        $fechaIngreso = Carbon::createFromDate($anioIngreso, 9, 1);
        $meses = $fechaIngreso->diffInMonths(now());
        $limite = $anioIngreso >= 2024 ? 40 : 44;
        if ($meses >= $limite) {
            throw new \Exception('Estudiante egresado. No puede registrarse.');
        }

        // Crear o actualizar
        $matricula = substr($userPart, 2);
        $userData = [
            'nombre' => $nombre,
            'email' => $email,
            'username' => $userPart,
            'matricula' => $matricula,
            'universidad_id' => $universidad->id,
            'direccion_academica_id' => $carreraPrefijo->carrera->direccion_academica_id,
            'carrera_id' => $carreraPrefijo->carrera_id,
            'anio_ingreso' => $anioIngreso,
            'estado' => 'activo',
            'rol_id' => 2,
        ];

        if ($fromGoogle) {
            $userData['email_verified_at'] = now();
            $userData['google_id'] = $data['google_id'] ?? null;
            $userData['google_token'] = $data['google_token'] ?? null;
            $userData['foto'] = $data['foto'] ?? null;
            $userData['password'] = bcrypt(Str::random(24));
        } else {
            $userData['password'] = Hash::make($data['password']);
        }

        $user = User::updateOrCreate(['email' => $email], $userData);

        if ($user->wasRecentlyCreated && $user->email_verified_at) {
            Mail::to($user->email)->send(new WelcomeMail($user));
        }

        return $user;
    }
}
