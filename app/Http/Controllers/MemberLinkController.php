<?php

namespace App\Http\Controllers;

use App\Pos\PosCustomers;
use App\Support\CustomerAuth;
use App\Support\QrService;
use App\Support\StaffAuth;
use App\Support\Store;
use Illuminate\Http\Request;

/**
 * /<slug>/c/<token> — what every member QR code opens (printed cards and the
 * QR in the app). Store staff signed in on the scanning phone land on the
 * customer's page; anyone else gets the customer app, with the member code
 * filled in on the sign-in page (they still confirm with the e-mailed code).
 */
class MemberLinkController extends Controller
{
    public function __invoke(Request $request, string $token, QrService $qr)
    {
        $client = Store::get();
        $code = $qr->verify($client->id, $token) ?? abort(404);
        $customer = (new PosCustomers())->findActiveByCode($code) ?? abort(404);

        if (StaffAuth::user($client->id) !== null) {
            return redirect()->route('staff.customer', ['customer' => $customer['id']]);
        }
        $me = CustomerAuth::current($client, $request);
        if ($me !== null && (string) $me['code'] === $code) {
            return redirect()->route('app.home');
        }

        return redirect()->route('app.login', ['code' => $code]);
    }
}
