<?php

namespace App\Services;

use App\Interfaces\IAuditoriaService;
use App\Interfaces\ICuentaService;
use App\Mail\EnlaceCuentaMail;
use App\Models\TokenCuenta;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class CuentaService implements ICuentaService
{
    public function __construct(private readonly IAuditoriaService $auditoria)
    {
    }

    public function emitirToken(User $usuario, string $tipo, ?User $creador = null): string
    {
        $usuario->tokensCuenta()->delete();   // un solo enlace vigente por persona

        $token = Str::random(64);

        TokenCuenta::create([
            'user_id'    => $usuario->id,
            'tipo'       => $tipo,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHours(TokenCuenta::VIGENCIA_HORAS[$tipo]),
            'created_by' => $creador?->id,
        ]);

        return $token;
    }

    public function buscarVigente(string $token): ?TokenCuenta
    {
        $registro = TokenCuenta::query()
            ->with('usuario.rol')
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if (! $registro || ! $registro->estaVigente() || ! $registro->usuario?->activo) {
            return null;
        }

        return $registro;
    }

    public function establecerContrasena(string $token, string $contrasena): ?User
    {
        return DB::transaction(function () use ($token, $contrasena) {
            $registro = TokenCuenta::query()->lockForUpdate()->where('token_hash', hash('sha256', $token))->first();

            if (! $registro || ! $registro->estaVigente()) {
                return null;
            }

            $usuario = User::query()->with('rol')->lockForUpdate()->find($registro->user_id);

            if (! $usuario || ! $usuario->activo) {
                return null;
            }

            $primeraVez = $usuario->estaPendiente();

            $usuario->forceFill([
                'password'          => $contrasena,        // el cast "hashed" la guarda con hash
                'activado_at'       => $usuario->activado_at ?? now(),
                'intentos_fallidos' => 0,
                'bloqueado_hasta'   => null,
                'remember_token'    => null,
            ])->save();

            $usuario->tokensCuenta()->delete();            // el enlace es de un solo uso

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $usuario->id)->delete();
            }

            $this->auditoria->registrar(
                accion: 'usuario.contrasena_establecida',
                descripcion: $primeraVez ? 'Activó su cuenta y creó su contraseña' : 'Restableció su contraseña',
                entidadTipo: 'usuario',
                entidadId: $usuario->id,
                usuario: $usuario,
            );

            return $usuario;
        });
    }

    public function enviarCorreo(User $usuario, string $token, string $tipo): bool
    {
        try {
            Mail::to($usuario->email)->send(new EnlaceCuentaMail(
                $usuario,
                route('cuenta.activar', ['token' => $token]),
                $tipo,
                TokenCuenta::VIGENCIA_HORAS[$tipo],
            ));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
