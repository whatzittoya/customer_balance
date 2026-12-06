<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Pos\PosCustomers;
use App\Support\QrService;
use App\Support\Store;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

/**
 * Using a voucher. The customer shows the voucher QR in their app; staff scan
 * it (signed in on their phone) and confirm. Staff can also mark a voucher used
 * from the customer's page.
 */
class RedeemController extends Controller
{
    public function show(string $token, QrService $qr)
    {
        $client = Store::get();
        $t = $qr->verifyVoucher($client->id, $token) ?? abort(404);
        $voucher = Voucher::where('client_id', $client->id)->find($t['voucher_id']) ?? abort(404);
        $customer = (new PosCustomers())->findActiveByCode($t['code']);

        return view('staff.redeem', [
            'voucher'  => $voucher,
            'customer' => $customer,
            'code'     => $t['code'],
            'status'   => $customer !== null && $voucher->isForCode($t['code']) ? $voucher->statusFor($t['code']) : 'not-for-customer',
            'used'     => $voucher->redemptions()->where('customer_code', $t['code'])->first(),
        ]);
    }

    public function redeem(Request $request, QrService $qr)
    {
        $client = Store::get();
        $data = $request->validate(['voucher_id' => ['required', 'integer'], 'code' => ['required', 'string']]);
        $voucher = Voucher::where('client_id', $client->id)->find($data['voucher_id']) ?? abort(404);
        $customer = (new PosCustomers())->findActiveByCode($data['code']) ?? abort(404);

        if (!$voucher->isForCode($data['code'])) {
            return back()->with('err', 'This voucher is not for ' . $customer['name'] . '.');
        }
        $status = $voucher->statusFor($data['code']);
        if ($status !== 'available') {
            return back()->with('err', match ($status) {
                'used'     => 'Already used.',
                'expired'  => 'This voucher has expired.',
                'upcoming' => 'This voucher is not valid yet.',
                default    => 'This voucher is switched off.',
            });
        }
        $staff = (array) $request->attributes->get('staff');
        try {
            VoucherRedemption::create([
                'voucher_id' => $voucher->id, 'customer_code' => $data['code'], 'redeemed_at' => now(),
                'employee_id' => $staff['id'] ?? null, 'employee_name' => $staff['name'] ?? null,
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()->with('err', 'Already used.');
        }

        return back()->with('ok', '"' . $voucher->title . '" marked as used for ' . $customer['name'] . '.');
    }
}
