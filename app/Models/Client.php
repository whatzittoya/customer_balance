<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A store ("client"): name, URL slug, logo and which POS database is theirs.
 */
class Client extends Model
{
    /** Slugs that would shadow the app's own paths. */
    public const RESERVED_SLUGS = [
        'admin', 'uploads', 'assets', 'vendor', 'config', 'src', 'templates', 'sql',
        'setup', 'index.php', 'up', 'storage', 'build', 'favicon.ico', 'robots.txt', 'api',
    ];

    /** Tables a POS database must have to be paired with a store. */
    public const REQUIRED_TABLES = ['tbl_customers', 'tbl_employees', 'tbl_point_transactions'];

    protected $fillable = ['name', 'slug', 'logo_path', 'db_name', 'active', 'pos_sync'];

    protected $casts = [
        'active'       => 'boolean',
        'pos_sync'     => 'boolean',
        'sync_key'     => 'encrypted',
        'last_sync_at' => 'datetime',
    ];

    protected $hidden = ['sync_key'];

    public function users(): HasMany
    {
        return $this->hasMany(ClientUser::class);
    }

    public function themeRow(): HasOne
    {
        return $this->hasOne(ClientTheme::class);
    }

    /** The store's theme, with defaults when it was never saved. */
    public function theme(): ClientTheme
    {
        return $this->themeRow ?? new ClientTheme(['client_id' => $this->id]);
    }

    public function banners(): HasMany
    {
        return $this->hasMany(ClientBanner::class)->orderBy('sort')->orderBy('id');
    }

    public function tiers(): HasMany
    {
        return $this->hasMany(ClientTier::class)->orderBy('min_spend')->orderBy('id');
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(ClientAnnouncement::class);
    }

    /** Public URL of the logo, or null when there is none (or the file is gone). */
    public function logoUrl(): ?string
    {
        $path = (string) $this->logo_path;

        return $path !== '' && is_file(public_path($path)) ? asset($path) : null;
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr((string) $this->name, 0, 1));
    }

    /**
     * The key the sync app sends: "<clientId>.<secret>". Made on first use;
     * rotateSyncKey() replaces it (installed sync apps then stop until re-downloaded).
     */
    public function syncKey(): string
    {
        if ((string) $this->sync_key === '') {
            $this->rotateSyncKey();
        }

        return $this->id . '.' . $this->sync_key;
    }

    public function rotateSyncKey(): void
    {
        $this->sync_key = bin2hex(random_bytes(24));
        $this->save();
    }

    /** URL inside this store, e.g. url('/{slug}/customers'). */
    public function url(string $path = ''): string
    {
        return url($this->slug . $path);
    }
}
