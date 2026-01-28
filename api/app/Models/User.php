<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'data_nascimento',
        'sexo',
        'telefone',
        'perfil_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'data_nascimento' => 'date',
        ];
    }

    public function orders()
    {
        return $this->hasMany(\App\Models\Order::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(\App\Models\Subscription::class);
    }

    public function activeSubscription()
    {
        return $this->hasOne(\App\Models\Subscription::class)
            ->where('status', 'ATIVA')
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            });
    }

    public function isAdmin(): bool
    {
        return $this->is_admin === true;
    }

    public function notifications()
    {
        return $this->hasMany(\App\Models\Notification::class);
    }

    public function unreadNotifications()
    {
        return $this->hasMany(\App\Models\Notification::class)->where('read', false);
    }

    public function favorites()
    {
        return $this->hasMany(\App\Models\Favorite::class);
    }

    public function waitMagicSessions()
    {
        return $this->hasMany(\App\Models\WaitMagicSession::class);
    }

    public function llReservations()
    {
        return $this->hasMany(\App\Models\LlReservation::class);
    }

    public function perfil()
    {
        return $this->belongsTo(\App\Models\Perfil::class);
    }

    public function planejamentos()
    {
        return $this->hasMany(\App\Models\Planejamento::class);
    }

    /**
     * Verificar se o usuário pode acessar uma rota
     */
    public function podeAcessar(string $rota): bool
    {
        // Administradores sempre têm acesso ao dashboard
        if ($this->is_admin && strpos($rota, '/dashboard') === 0) {
            return true;
        }

        // Se tem perfil, verificar permissões do perfil
        if ($this->perfil) {
            return $this->perfil->podeAcessar($rota);
        }

        // Se não tem perfil, negar acesso (exceto páginas públicas)
        $paginasPublicas = ['/', '/destinos', '/atracoes', '/tempos', '/favoritos', '/planejamento', '/login', '/register'];
        return in_array($rota, $paginasPublicas);
    }
}
