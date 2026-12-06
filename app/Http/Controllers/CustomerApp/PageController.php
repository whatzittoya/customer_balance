<?php

namespace App\Http\Controllers\CustomerApp;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Pos\PosTransactions;
use App\Support\Feed;
use App\Support\QrService;
use App\Support\Store;
use App\Support\Tiers;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** The member's pages in the store's customer app. */
class PageController extends Controller
{
    /** @return array<string,mixed> */
    private function me(Request $request): array
    {
        return (array) $request->attributes->get('customer');
    }

    public function home(Request $request)
    {
        $client = Store::get();
        $me = $this->me($request);
        $code = (string) $me['code'];

        return view('app.home', [
            'theme'    => $client->theme(),
            'tier'     => Tiers::for($client, $code),
            'banners'  => $client->banners()->where('active', true)->get(),
            'vouchers' => $this->memberVouchers($client->id, $code)->filter(fn ($v) => in_array($v->status, ['available', 'upcoming'], true))->values(),
            'recent'   => (new PosTransactions())->historyForCode($code, 5),
            'unread'   => Feed::unreadCount($client, $code),
            'preview'  => false,
        ]);
    }

    /**
     * What the home page looks like with the saved theme, for the store
     * admin's phone preview. Sample member, real banners/tiers/vouchers.
     */
    public function preview()
    {
        $client = Store::get();
        $tiers = $client->tiers()->get();
        $spend = $tiers->count() > 1
            ? ((float) $tiers[0]->min_spend + (float) $tiers[1]->min_spend) * 0.6
            : (float) ($tiers->first()->min_spend ?? 0);
        $sample = ['name' => 'Sample Member', 'code' => 'MEMBER01', 'balance' => 250000, 'phone1' => '0812-0000-0000', 'email' => 'member@example.com'];

        $vouchers = Voucher::where('client_id', $client->id)->where('active', true)->where('audience', 'all')
            ->orderByDesc('id')->limit(10)->get()
            ->filter(fn ($v) => !$v->isExpired())->each(fn ($v) => $v->status = $v->notStartedYet() ? 'upcoming' : 'available')->values();

        return view('app.home', [
            'customer' => $sample,
            'theme'    => $client->theme(),
            'tier'     => Tiers::place($tiers, $spend) + ['tiers' => $tiers, 'spend' => $spend, 'window' => (string) $client->theme()->tier_window],
            'banners'  => $client->banners()->where('active', true)->get(),
            'vouchers' => $vouchers,
            'recent'   => [
                ['date' => now()->subDays(1), 'remark' => 'CONSUME', 'amount' => -45000, 'outlet' => '', 'paymentMethod' => ''],
                ['date' => now()->subDays(6), 'remark' => 'TOPUP', 'amount' => 200000, 'outlet' => '', 'paymentMethod' => 'Cash'],
            ],
            'unread'   => 3,
            'preview'  => true,
        ]);
    }

    public function vouchers(Request $request)
    {
        $client = Store::get();
        $all = $this->memberVouchers($client->id, (string) $this->me($request)['code']);
        $tab = in_array($request->query('tab'), ['used', 'expired'], true) ? $request->query('tab') : 'available';
        $groups = [
            'available' => $all->filter(fn ($v) => in_array($v->status, ['available', 'upcoming'], true))->values(),
            'used'      => $all->where('status', 'used')->values(),
            'expired'   => $all->where('status', 'expired')->values(),
        ];

        return view('app.vouchers', ['tab' => $tab, 'groups' => $groups, 'theme' => $client->theme()]);
    }

    public function voucher(Request $request, int $voucher, QrService $qr)
    {
        $client = Store::get();
        $code = (string) $this->me($request)['code'];
        $v = Voucher::forCustomer($client->id, $code)->find($voucher) ?? abort(404);
        $v->status = $v->statusFor($code);

        return view('app.voucher', [
            'voucher' => $v,
            'theme'   => $client->theme(),
            'used'    => $v->redemptions()->where('customer_code', $code)->first(),
        ]);
    }

    /** QR the store staff scan to mark a voucher used. */
    public function voucherQr(Request $request, int $voucher, QrService $qr)
    {
        $client = Store::get();
        $code = (string) $this->me($request)['code'];
        $v = Voucher::forCustomer($client->id, $code)->find($voucher) ?? abort(404);
        $url = route('staff.redeem.show', ['token' => $qr->voucherToken($client->id, $v->id, $code)]);

        return response($qr->png($url, null, '', 480), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store']);
    }

    /** The member's own QR (the same link printed member cards carry). */
    public function memberQr(Request $request, QrService $qr)
    {
        $client = Store::get();
        $code = (string) $this->me($request)['code'];
        $png = $qr->png(
            $client->url('/c/' . $qr->token($client->id, $code)),
            $client->logo_path ? public_path($client->logo_path) : null,
            $code,
            480
        );

        return response($png, 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'private, max-age=600']);
    }

    public function notifications(Request $request)
    {
        $client = Store::get();
        $code = (string) $this->me($request)['code'];
        $items = Feed::items($client, $code);
        Feed::markRead($client, $code);
        $tab = in_array($request->query('tab'), ['info', 'transaction'], true) ? $request->query('tab') : 'all';

        return view('app.notifications', ['items' => $items, 'tab' => $tab]);
    }

    public function history(Request $request)
    {
        $client = Store::get();

        return view('app.history', [
            'history' => (new PosTransactions())->historyForCode((string) $this->me($request)['code']),
            'theme'   => $client->theme(),
        ]);
    }

    public function profile(Request $request)
    {
        $client = Store::get();
        $code = (string) $this->me($request)['code'];
        $vouchers = $this->memberVouchers($client->id, $code);

        return view('app.profile', [
            'theme'        => $client->theme(),
            'tier'         => Tiers::for($client, $code),
            'voucherCount' => $vouchers->filter(fn ($v) => $v->status === 'available')->count(),
            'txCount'      => (new PosTransactions())->countForCode($code),
            'unread'       => Feed::unreadCount($client, $code),
        ]);
    }

    public function tiers(Request $request)
    {
        $client = Store::get();

        return view('app.tiers', [
            'theme' => $client->theme(),
            'tier'  => Tiers::for($client, (string) $this->me($request)['code']),
        ]);
    }

    /** Vouchers this member can see, each with ->status set. */
    private function memberVouchers(int $clientId, string $code): Collection
    {
        return Voucher::forCustomer($clientId, $code)
            ->with(['redemptions' => fn ($q) => $q->where('customer_code', $code)])
            ->orderByRaw('valid_until IS NULL, valid_until')->orderByDesc('id')->get()
            ->each(function (Voucher $v) {
                $v->status = $v->redemptions->isNotEmpty() ? 'used'
                    : ($v->isExpired() ? 'expired' : ($v->notStartedYet() ? 'upcoming' : 'available'));
            });
    }
}
