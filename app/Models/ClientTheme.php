<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Look of a store's customer app: two colours, how the balance is labelled and
 * formatted, a welcome line and the window tiers are measured over. The layout
 * itself is the same for every store.
 */
class ClientTheme extends Model
{
    protected $primaryKey = 'client_id';

    public $incrementing = false;

    protected $fillable = [
        'client_id', 'primary_color', 'secondary_color', 'balance_label',
        'balance_format', 'welcome_text', 'tier_window',
        'icon_path',
    ];

    public const DEFAULTS = [
        'primary_color'   => '#6d28d9',
        'secondary_color' => '#4f46e5',
        'balance_label'   => 'Saldo',
        'balance_format'  => 'money',
        'tier_window'     => 'lifetime',
    ];

    protected $attributes = self::DEFAULTS;

    public static function isHex(?string $v): bool
    {
        return is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) === 1;
    }

    /** Hex colour safe to inline in CSS (falls back to the default). */
    public function color(string $key): string
    {
        $v = (string) $this->{$key};

        return self::isHex($v) ? strtolower($v) : (string) (self::DEFAULTS[$key] ?? '#6d28d9');
    }

    /** Black or white, whichever reads better on the given colour. */
    public static function onColor(string $hex): string
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
        $lum = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $lum > 0.62 ? '#111827' : '#ffffff';
    }

    /** CSS custom properties for the customer app. */
    public function cssVars(): string
    {
        $p = $this->color('primary_color');
        $s = $this->color('secondary_color');

        return sprintf('--primary:%s;--secondary:%s;--on-primary:%s;--on-secondary:%s;', $p, $s, self::onColor($p), self::onColor($s));
    }
}
