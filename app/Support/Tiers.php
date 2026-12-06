<?php

namespace App\Support;

use App\Models\Client;
use App\Models\ClientTier;
use App\Pos\PosTransactions;

/**
 * Where a member stands: spend (CONSUME total over the store's tier window),
 * their current tier (highest min_spend reached), the next one and progress.
 */
class Tiers
{
    /**
     * @return array{spend:float,current:?ClientTier,next:?ClientTier,progress:float,remaining:float,tiers:\Illuminate\Support\Collection,window:string}
     */
    public static function for(Client $client, string $code): array
    {
        $tiers  = $client->tiers()->get();
        $window = (string) $client->theme()->tier_window;
        $spend  = $tiers->isEmpty() ? 0.0 : (new PosTransactions())->spendForCode(
            $code,
            $window === '12m' ? now()->subYear() : null
        );

        return self::place($tiers, $spend) + ['tiers' => $tiers, 'window' => $window, 'spend' => $spend];
    }

    /**
     * @param \Illuminate\Support\Collection<int,ClientTier> $tiers sorted by min_spend
     * @return array{current:?ClientTier,next:?ClientTier,progress:float,remaining:float}
     */
    public static function place($tiers, float $spend): array
    {
        $current = null;
        $next = null;
        foreach ($tiers as $t) {
            if ($spend >= (float) $t->min_spend) {
                $current = $t;
            } elseif ($next === null) {
                $next = $t;
            }
        }
        $from = $current ? (float) $current->min_spend : 0.0;
        $progress = $next === null ? 1.0 : (($spend - $from) / max(1.0, (float) $next->min_spend - $from));

        return [
            'current'   => $current,
            'next'      => $next,
            'progress'  => max(0.0, min(1.0, $progress)),
            'remaining' => $next === null ? 0.0 : max(0.0, (float) $next->min_spend - $spend),
        ];
    }
}
