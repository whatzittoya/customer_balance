<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ClientAnnouncement;
use App\Models\Voucher;
use App\Pos\PosCustomers;
use App\Pos\PosTransactions;
use App\Support\CustomerAuth;
use App\Support\QrService;
use App\Support\Store;
use App\Support\Tiers;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = new PosCustomers();
        $q = trim((string) $request->query('q', ''));

        return view('staff.customers', [
            'q'          => $q,
            'list'       => $customers->activeList($q, (int) $request->query('page', 1)),
            'total'      => $customers->totalBalance(),
            'duplicates' => $customers->duplicateCodes(),
        ]);
    }

    public function show(int $customer, QrService $qr)
    {
        $client = Store::get();
        $customers = new PosCustomers();
        $row = $customers->find($customer) ?? abort(404);
        $code = trim((string) $row['code']);

        $vouchers = $code === '' ? collect() : Voucher::forCustomer($client->id, $code)
            ->with(['redemptions' => fn ($q) => $q->where('customer_code', $code)])
            ->orderByDesc('id')->get();

        return view('staff.customer', [
            'customer'   => $row,
            'history'    => (new PosTransactions())->historyForCode($code),
            'memberUrl'  => $code !== '' ? $client->url('/c/' . $qr->token($client->id, $code)) : null,
            'sharedWith' => $code !== '' ? (int) ($customers->duplicateCodes()[$code] ?? 0) : 0,
            'vouchers'   => $vouchers,
            'tier'       => $code !== '' ? Tiers::for($client, $code) : null,
            'otp'        => CustomerAuth::activeCode($client, $code),
            'messages'   => $code === '' ? collect() : ClientAnnouncement::where('client_id', $client->id)
                ->where('customer_code', $code)->latest()->limit(10)->get(),
        ]);
    }

    public function qrPng(Request $request, int $customer, QrService $qr)
    {
        $client = Store::get();
        $row = (new PosCustomers())->find($customer);
        if ($row === null || trim((string) $row['code']) === '') {
            abort(404);
        }
        $png = $qr->png(
            $client->url('/c/' . $qr->token($client->id, (string) $row['code'])),
            $client->logo_path ? public_path($client->logo_path) : null,
            (string) $row['code']
        );
        $headers = ['Content-Type' => 'image/png', 'Cache-Control' => 'private, max-age=300'];
        if ($request->boolean('dl')) {
            $headers['Content-Disposition'] = 'attachment; filename="' . QrService::filename((string) $row['code'], (string) $row['name']) . '"';
        }

        return response($png, 200, $headers);
    }

    /** QR code of the customer app's address, for posters and the counter. */
    public function appQr(Request $request, QrService $qr)
    {
        $client = Store::get();
        $png = $qr->png($client->url('/app/'), $client->logo_path ? public_path($client->logo_path) : null);
        $headers = ['Content-Type' => 'image/png', 'Cache-Control' => 'private, max-age=3600'];
        if ($request->boolean('dl')) {
            $headers['Content-Disposition'] = 'attachment; filename="' . $client->slug . '-member-app-qr.png"';
        }

        return response($png, 200, $headers);
    }

    /** Staff set the e-mail address customers receive their sign-in codes at. */
    public function saveEmail(Request $request, int $customer)
    {
        $row = (new PosCustomers())->find($customer) ?? abort(404);
        $data = $request->validate(['email' => ['nullable', 'email:rfc', 'max:191']]);
        (new PosCustomers())->setEmail((int) $row['id'], trim((string) ($data['email'] ?? '')));

        return back()->with('ok', 'E-mail for ' . $row['name'] . ' saved.');
    }

    /** A message (Info notification) to just this customer. Store admins only. */
    public function message(Request $request, int $customer)
    {
        $row = (new PosCustomers())->find($customer) ?? abort(404);
        $code = trim((string) $row['code']) ?: abort(404);
        $data = $request->validate(['title' => ['required', 'string', 'max:160'], 'body' => ['nullable', 'string', 'max:2000']]);
        ClientAnnouncement::create([
            'client_id' => Store::get()->id, 'customer_code' => $code,
            'title' => $data['title'], 'body' => $data['body'] ?? null,
            'created_by_employee_id' => $request->attributes->get('staff')['id'] ?? null,
        ]);

        return back()->with('ok', 'Message sent to ' . $row['name'] . '.');
    }
}
