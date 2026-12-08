<?php

namespace App\Http\Controllers\CustomerApp;

use App\Http\Controllers\Controller;
use App\Support\CustomerAuth;
use App\Support\Store;
use Illuminate\Http\Request;

/** Member code or e-mail -> 6-digit code by e-mail -> signed in for 90 days. */
class AuthController extends Controller
{
    public function show(Request $request)
    {
        $client = Store::get();
        if (CustomerAuth::current($client, $request) !== null) {
            return redirect()->route('app.home');
        }

        return view('app.login', ['identifier' => (string) $request->query('code', old('identifier', ''))]);
    }

    public function send(Request $request)
    {
        $client = Store::get();
        $identifier = (string) $request->input('identifier', '');
        $error = CustomerAuth::begin($client, $identifier, (string) $request->ip());
        if ($error !== null) {
            return back()->withInput()->with('err', $error);
        }

        return redirect()->route('app.verify');
    }

    public function showVerify(Request $request)
    {
        $client = Store::get();
        $pending = CustomerAuth::pending($client) ?? null;
        if ($pending === null) {
            return redirect()->route('app.login');
        }

        return view('app.verify', [
            'masked' => $pending['email'] !== '' ? CustomerAuth::maskEmail($pending['email']) : '',
            'name'   => $pending['name'],
            'wait'   => CustomerAuth::resendWait($client, $pending['code']),
        ]);
    }

    public function verify(Request $request)
    {
        $client = Store::get();
        $error = CustomerAuth::verify($client, (string) $request->input('otp', ''), $request);
        if ($error !== null) {
            return CustomerAuth::pending($client) === null
                ? redirect()->route('app.login')->with('err', $error)
                : back()->with('err', $error);
        }

        return redirect()->route('app.home');
    }

    public function resend(Request $request)
    {
        $client = Store::get();
        $error = CustomerAuth::resend($client, (string) $request->ip());
        if (CustomerAuth::pending($client) === null) {
            return redirect()->route('app.login');
        }

        $done = CustomerAuth::pending($client)['email'] !== '' ? 'We sent you a new code.' : 'A new code is ready. Ask our staff for it.';

        return back()->with($error === null ? 'ok' : 'err', $error ?? $done);
    }

    public function restart()
    {
        CustomerAuth::forgetPending(Store::get());

        return redirect()->route('app.login');
    }

    public function logout(Request $request)
    {
        CustomerAuth::logout(Store::get(), $request);

        return redirect()->route('app.login')->with('ok', 'You are signed out.');
    }
}
