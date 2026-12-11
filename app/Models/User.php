<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string|null $username
 * @property string|null $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string $role
 * @property int|null $location_id
 * @property string|null $firebase_uid
 * @property string|null $phone
 * @property bool $is_active
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string|null $location
 * @property-read Location|null $locationModel
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const MAIN_WAREHOUSE = 'Gudang Utama (Pusat)';

    public const OUTLETS = [
        'Outlet 1 - Kemang',
        'Outlet 2 - Sudirman',
        'Outlet 3 - Senopati',
        'Outlet 4 - Bintaro',
        'Outlet 5 - Kelapa Gading',
    ];

    public const LOCATIONS = [
        self::MAIN_WAREHOUSE,
        ...self::OUTLETS,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'location_id',
        'firebase_uid',
        'phone',
        'is_active',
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
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (User $user) {
            try {
                app(\App\Services\FirestoreService::class)->syncUser($user);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Firestore user sync failed: ' . $e->getMessage());
            }
        });

        static::deleted(function (User $user) {
            try {
                app(\App\Services\FirestoreService::class)->deleteUser($user->id);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Firestore user delete failed: ' . $e->getMessage());
            }
        });
    }

    public function firebaseAuthEmail(): string
    {
        return ! empty($this->email)
            ? $this->email
            : ($this->username . '@halfkopi.local');
    }

    public function locationModel()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function getLocationAttribute(): ?string
    {
        return $this->locationModel?->name;
    }

    public function isSuperAdmin(): bool
    {
        return in_array($this->role, ['admin_utama', 'admin']);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin_utama', 'admin', 'admin_gudang']);
    }

    public function isPegawai(): bool
    {
        return in_array($this->role, ['pegawai', 'admin_outlet', 'kasir']);
    }

    public function isKasir(): bool
    {
        return $this->role === 'kasir';
    }

    public function canAccessWms(): bool
    {
        return in_array($this->role, ['admin_utama', 'admin', 'admin_gudang', 'admin_outlet', 'pegawai']);
    }

    public function canAccessPos(): bool
    {
        return in_array($this->role, ['admin_utama', 'admin', 'kasir']);
    }

    public function assignedLocationId(): ?int
    {
        if (!empty($this->location_id)) {
            return (int) $this->location_id;
        }

        return $this->isAdmin()
            ? Location::mainId()
            : Location::where('is_main', false)->orderBy('id')->value('id');
    }

    public function assignedLocation(): string
    {
        if ($this->locationModel) {
            return $this->locationModel->name;
        }

        $locationId = $this->assignedLocationId();
        if ($locationId) {
            return (string) (Location::whereKey($locationId)->value('name') ?? self::MAIN_WAREHOUSE);
        }

        return $this->isAdmin() ? self::MAIN_WAREHOUSE : self::OUTLETS[0];
    }

    public function canAccessLocationId(?int $locationId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $locationId !== null && (int) $locationId === $this->assignedLocationId();
    }

    public function canAccessLocation(?string $location): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return ($location ?? self::MAIN_WAREHOUSE) === $this->assignedLocation();
    }

    public function stockTransactions()
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function apiTokens()
    {
        return $this->hasMany(ApiToken::class);
    }

    /**
     * Issue a new hashed Bearer API token for POS/external clients.
     *
     * @return array{tokenModel: ApiToken, plainTextToken: string}
     */
    public function createApiToken(string $name = 'pos-client', ?Carbon $expiresAt = null): array
    {
        $plainTextToken = Str::random(64);

        $tokenModel = $this->apiTokens()->create([
            'name' => $name,
            'token' => hash('sha256', $plainTextToken),
            'expires_at' => $expiresAt,
        ]);

        return [
            'tokenModel' => $tokenModel,
            'plainTextToken' => $plainTextToken,
        ];
    }
}
