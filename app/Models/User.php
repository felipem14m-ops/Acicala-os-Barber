<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Services\ImageStorage;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'avatar_path', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    /** Valor por defecto también en memoria (no solo en la BD). */
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Foto para mostrar en la web: la propia del usuario o, si es barbero sin foto
     * de perfil, la foto de su ficha de barbero.
     */
    public function avatarUrl(): ?string
    {
        $path = $this->avatar_path ?: ($this->relationLoaded('barber') ? $this->barber?->photo_path : null);

        return ImageStorage::url($path);
    }

    /**
     * Resumen de visitas del cliente para "Mi perfil".
     *
     * @return array{visits: int, upcoming: int, barbers: int}
     */
    public function clientStats(): array
    {
        $completed = fn () => $this->appointments()->where('status', AppointmentStatus::Completed);

        return [
            'visits' => $completed()->count(),
            'upcoming' => $this->appointments()->blocking()->where('starts_at', '>=', now())->count(),
            'barbers' => $completed()->distinct()->count('barber_id'),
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
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('is_active', $s === 'active'));
    }

    public function barber(): HasOne
    {
        return $this->hasOne(Barber::class);
    }

    /** Citas reservadas por este usuario como cliente. */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'client_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'client_id');
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function hasRole(UserRole|string ...$roles): bool
    {
        foreach ($roles as $role) {
            $value = $role instanceof UserRole ? $role->value : $role;
            if ($this->role->value === $value) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isBarber(): bool
    {
        return $this->role === UserRole::Barber;
    }

    public function isClient(): bool
    {
        return $this->role === UserRole::Client;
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
