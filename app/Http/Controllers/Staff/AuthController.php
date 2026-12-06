<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\StaffAuth;
use App\Support\Store;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function show()
    {
        if (StaffAuth::user(Store::get()->id) !== null) {
            return redirect()->route('staff.customers');
        }

        return view('staff.login');
    }

    public function login(Request $request)
    {
        $client = Store::get();
        $username = (string) $request->input('username', '');
        $error = StaffAuth::attempt($client->id, $username, (string) $request->input('pin', ''));
        if ($error === null) {
            $intended = (string) session()->pull('url.intended', '');
            // Only follow an intended URL inside this store.
            return str_starts_with($intended, $client->url('/'))
                ? redirect()->to($intended)
                : redirect()->route('staff.customers');
        }

        return response()->view('staff.login', ['error' => $error, 'username' => $username], 401);
    }

    public function logout()
    {
        StaffAuth::logout(Store::get()->id);

        return redirect()->route('staff.login');
    }
}
