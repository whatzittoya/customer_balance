<?php

namespace App\Support;

use App\Models\Client;
use App\Models\ClientAnnouncement;
use App\Models\Voucher;
use App\Pos\PosTransactions;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A member's notifications, built on the fly:
 *   - "transaction": their POS ledger rows (top-ups, purchases, ...)
 *   - "info": store announcements (to everyone or to them) and new vouchers
 * Unread = newer than customer_reads.last_read_at.
 */
class Feed
{
    /**
     * @return array<int,array{type:string,icon:string,title:string,body:?string,at:Carbon,url:?string,unread:bool}>
     */
    public static function items(Client $client, string $code, int $limit = 100): array
    {
        $theme = $client->theme();
        $since = self::lastRead($client, $code);
        $items = [];

        foreach ((new PosTransactions())->historyForCode($code, $limit) as $tx) {
            if (!$tx['date']) {
                continue;
            }
            $amt = abs((float) $tx['amount']);
            $value = Balance::format($theme, $amt);
            $where = trim((string) $tx['outlet']) !== '' ? ' at ' . trim((string) $tx['outlet']) : '';
            $title = match (strtoupper(trim((string) $tx['remark']))) {
                'TOPUP'      => "You topped up {$value}. Thank you!",
                'CONSUME'    => "You used {$value}{$where}.",
                'REFUND'     => "{$value} was refunded to your balance.",
                'ADJUSTMENT' => 'Your balance was adjusted by ' . Balance::signed($theme, (float) $tx['amount']) . '.',
                default      => PosTransactions::label($tx['remark']) . ': ' . Balance::signed($theme, (float) $tx['amount']),
            };
            $items[] = [
                'type' => 'transaction', 'icon' => (float) $tx['amount'] < 0 ? 'out' : 'in',
                'title' => $title, 'body' => null, 'at' => Carbon::parse($tx['date']), 'url' => null,
            ];
        }

        $news = ClientAnnouncement::where('client_id', $client->id)
            ->where(fn ($q) => $q->whereNull('customer_code')->orWhere('customer_code', $code))
            ->latest()->limit($limit)->get();
        foreach ($news as $a) {
            $items[] = [
                'type' => 'info', 'icon' => 'info', 'title' => $a->title, 'body' => $a->body,
                'at' => $a->created_at, 'url' => null,
            ];
        }

        foreach (Voucher::forCustomer($client->id, $code)->latest()->limit(30)->get() as $v) {
            if ($v->isExpired()) {
                continue;
            }
            $items[] = [
                'type' => 'info', 'icon' => 'voucher', 'title' => 'New voucher for you: ' . $v->title,
                'body' => $v->valid_until ? 'Valid until ' . $v->valid_until->format('j M Y') : null,
                'at' => $v->created_at, 'url' => $client->url('/app/vouchers/' . $v->id),
            ];
        }

        usort($items, static fn ($a, $b) => $b['at'] <=> $a['at']);
        $items = array_slice($items, 0, $limit);
        foreach ($items as &$it) {
            $it['unread'] = $it['at']->greaterThan($since);
        }

        return $items;
    }

    public static function unreadCount(Client $client, string $code): int
    {
        return count(array_filter(self::items($client, $code, 60), static fn ($i) => $i['unread']));
    }

    public static function markRead(Client $client, string $code): void
    {
        DB::table('customer_reads')->upsert(
            [['client_id' => $client->id, 'customer_code' => $code, 'last_read_at' => now()]],
            ['client_id', 'customer_code'],
            ['last_read_at']
        );
    }

    private static function lastRead(Client $client, string $code): Carbon
    {
        $at = DB::table('customer_reads')->where('client_id', $client->id)->where('customer_code', $code)->value('last_read_at');

        return $at ? Carbon::parse($at) : now()->subDays(30);
    }
}
