<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SuperAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /** Creates the very first super admin; closed for good once one exists. */
    public function setup(Request $request)
    {
        if (SuperAdmin::exists()) {
            return redirect()->route('admin.login');
        }
        if ($request->isMethod('post')) {
            $data = $request->validate([
                'username' => ['required', 'regex:/^[A-Za-z0-9._@-]{3,64}$/'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ], ['username.regex' => '3–64 letters, digits or . _ @ -']);
            $admin = SuperAdmin::create([
                'username' => $data['username'],
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            ]);
            Auth::guard('admin')->login($admin);
            $request->session()->regenerate();

            return redirect()->route('admin.clients')->with('ok', 'Super admin created. Add your first client.');
        }

        return view('admin.setup');
    }

    public function showLogin()
    {
        if (!SuperAdmin::exists()) {
            return redirect()->route('admin.setup');
        }
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.clients');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $username = trim((string) $request->input('username'));
        if (Auth::guard('admin')->attempt(['username' => $username, 'password' => (string) $request->input('password')])) {
            $request->session()->regenerate();

            return redirect()->intended(route('admin.clients'));
        }

        return response()->view('admin.login', ['error' => 'Wrong username or password.', 'username' => $username], 401);
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
