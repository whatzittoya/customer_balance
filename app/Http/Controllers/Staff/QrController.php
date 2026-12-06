<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Pos\PosCustomers;
use App\Support\QrService;
use App\Support\Store;
use Illuminate\Http\Request;

class QrController extends Controller
{
    private const MAX = 500;

    public function index()
    {
        $customers = new PosCustomers();

        return view('staff.qr_bulk', [
            'customers'  => $customers->activeList('', 1, null)['rows'],
            'duplicates' => $customers->duplicateCodes(),
            'max'        => self::MAX,
        ]);
    }

    public function zip(Request $request, QrService $qr)
    {
        $client = Store::get();
        $rows = (new PosCustomers())->findManyWithCode((array) $request->input('ids', []));
        if ($rows === []) {
            return redirect()->route('staff.qr')->with('err', 'Select at least one customer that has a code.');
        }
        if (count($rows) > self::MAX) {
            return redirect()->route('staff.qr')->with('err', 'Up to ' . self::MAX . ' QR codes per download — select fewer.');
        }
        @set_time_limit(300);
        $logo = $client->logo_path ? public_path($client->logo_path) : null;
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'filename' => QrService::filename((string) $row['code'], (string) $row['name']),
                'png'      => $qr->png($client->url('/c/' . $qr->token($client->id, (string) $row['code'])), $logo, (string) $row['code']),
            ];
        }
        $path = $qr->zip($items);

        return response()->download($path, $client->slug . '-qr-' . date('Ymd-His') . '.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }
}
