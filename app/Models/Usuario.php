<?php

namespace App\Models;

use App\Enums\EstadoCita;
use App\Enums\RolUsuario;
use App\Services\AlmacenImagenes;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    protected $table = 'usuarios';

    /** @use HasFactory<UsuarioFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'ruta_avatar', 'password', 'role', 'activo'];

    protected $hidden = ['password', 'remember_token'];

    /** Valor por defecto también en memoria (no solo en la BD). */
    protected $attributes = ['activo' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => RolUsuario::class,
            'activo' => 'boolean',
        ];
    }

    /**
     * Foto para mostrar en la web: la propia del usuario o, si es barbero sin foto
     * de perfil, la foto de su ficha de barbero.
     */
    public function avatarUrl(): ?string
    {
        $path = $this->ruta_avatar ?: ($this->relationLoaded('barber') ? $this->barber?->ruta_foto : null);

        return AlmacenImagenes::url($path);
    }

    /**
     * Resumen de visitas del cliente para "Mi perfil".
     *
     * @return array{visits: int, upcoming: int, barbers: int}
     */
    public function clientStats(): array
    {
        $completed = fn () => $this->appointments()->where('status', EstadoCita::Completed);

        return [
            'visits' => $completed()->count(),
            'upcoming' => $this->appointments()->blocking()->where('inicia_en', '>=', now())->count(),
            'barbers' => $completed()->distinct()->count('barbero_id'),
        ];
    }

    /**
     * Búsqueda del administrador por texto (nombre, correo, teléfono), rol y estado.
     *
     * @param  array{q?: ?string, role?: ?string, status?: ?string}  $filters
     */
    public function scopeAdminFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like));
            })
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('activo', $s === 'active'));
    }

    public function barber(): HasOne
    {
        return $this->hasOne(Barbero::class);
    }

    /** Citas reservadas por este usuario como cliente. */
    public function appointments(): HasMany
    {
        return $this->hasMany(Cita::class, 'cliente_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Resena::class, 'cliente_id');
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(TokenDispositivo::class);
    }

    public function hasRole(RolUsuario|string ...$roles): bool
    {
        foreach ($roles as $role) {
            $value = $role instanceof RolUsuario ? $role->value : $role;
            if ($this->role->value === $value) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->role === RolUsuario::Admin;
    }

    public function isBarber(): bool
    {
        return $this->role === RolUsuario::Barber;
    }

    public function isClient(): bool
    {
        return $this->role === RolUsuario::Client;
    }

    /** Número para WhatsApp (canal de notificación). */
    public function routeNotificationForWhatsApp(): ?string
    {
        return $this->phone;
    }

    /** Tokens para push (canal FCM). */
    public function routeNotificationForFcm(): array
    {
        return $this->deviceTokens()->pluck('token')->all();
    }
}
