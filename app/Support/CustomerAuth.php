<?php

namespace App\Support;

use App\Mail\CustomerOtpMail;
use App\Models\Client;
use App\Pos\PosCustomers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Customer app sign-in, per store:
 *
 *   1. begin(): the customer types their member code or full name; we find the
 *      POS customer and make a 6-digit code (10 min, 5 tries). It is e-mailed
 *      when they have an address, and store staff see it on the customer's page
 *      so they can read it out when the e-mail is slow or there is none.
 *   2. verify(): the right code starts a remember-me session — a random token in
 *      an HttpOnly cookie scoped to /<slug>, only its sha256 stored in
 *      customer_sessions.
 *
 * The customer's identity is their POS member code (tbl_customers.code).
 */
class CustomerAuth
{
    /** @var array<int,array<string,mixed>|false> per-request cache, by client id */
    private static array $current = [];

    private static function pendingKey(Client $c): string
    {
        return 'customer_pending.' . $c->id;
    }

    public static function cookieName(Client $c): string
    {
        return 'pm_c_' . $c->id;
    }

    /** Cookie path: the store's own URL, so stores never share a sign-in. */
    public static function cookiePath(Client $c): string
    {
        return '/' . trim((string) parse_url($c->url(), PHP_URL_PATH), '/');
    }

    /**
     * Step 1. Null when a code was sent, otherwise the message to show.
     */
    public static function begin(Client $client, string $identifier, string $ip): ?string
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return 'Enter your member code or your e-mail address.';
        }
        $matches = (new PosCustomers())->findForLogin($identifier);
        if ($matches === []) {
            return "We couldn't find a member with that code or e-mail. Check it, or ask our staff for your member code.";
        }
        if (count($matches) > 1) {
            return 'More than one member uses that e-mail address. Please sign in with your member code instead.';
        }
        $customer = $matches[0];
        $email = trim((string) $customer['email']);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $email = ''; // no usable address: the code is only shown to staff
        }

        // A code went out less than a minute ago (double tap, back button):
        // it is still valid, so go straight to entering it.
        if (self::resendWait($client, (string) $customer['code']) > 0) {
            session()->flash('ok', 'We made you a code a moment ago — check your e-mail or ask our staff.');
        } elseif (($error = self::sendCode($client, (string) $customer['code'], (string) $customer['name'], $email, $ip)) !== null) {
            return $error;
        }
        session()->put(self::pendingKey($client), [
            'code'  => (string) $customer['code'],
            'name'  => (string) $customer['name'],
            'email' => $email,
        ]);

        return null;
    }

    /** Send (or re-send) a code to the pending customer. Null on success. */
    public static function resend(Client $client, string $ip): ?string
    {
        $p = self::pending($client);
        if ($p === null) {
            return 'Please start again.';
        }

        return self::sendCode($client, $p['code'], $p['name'], $p['email'], $ip);
    }

    /** @return array{code:string,name:string,email:string}|null */
    public static function pending(Client $client): ?array
    {
        $p = session(self::pendingKey($client));
        if (!is_array($p)) {
            return null;
        }
        // A sign-in begun before codes were trimmed may still hold " ABC".
        $p['code'] = trim((string) ($p['code'] ?? ''));

        return $p;
    }

    public static function forgetPending(Client $client): void
    {
        session()->forget(self::pendingKey($client));
    }

    /** Seconds until another code may be requested (0 = now). */
    public static function resendWait(Client $client, string $code): int
    {
        $code = trim($code);
        $last = DB::table('customer_otps')
            ->where('client_id', $client->id)->where('customer_code', $code)
            ->max('created_at');
        if ($last === null) {
            return 0;
        }
        $wait = (int) config('pointmember.otp.resend_seconds') - now()->diffInSeconds($last, true);

        return max(0, (int) ceil($wait));
    }

    private static function sendCode(Client $client, string $code, string $name, string $email, string $ip): ?string
    {
        $code = trim($code);
        $cfg = (array) config('pointmember.otp');

        if (($wait = self::resendWait($client, $code)) > 0) {
            return "Please wait {$wait} seconds before asking for another code.";
        }
        $byCode = 'otp-code:' . $client->id . ':' . sha1($code);
        $byIp   = 'otp-ip:' . $ip;
        if (RateLimiter::tooManyAttempts($byCode, (int) $cfg['per_code_hour'])
            || RateLimiter::tooManyAttempts($byIp, (int) $cfg['per_ip_hour'])) {
            return 'Too many codes were requested. Please try again in an hour.';
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        RateLimiter::hit($byCode, 3600);
        RateLimiter::hit($byIp, 3600);
        // Only the newest code is valid.
        DB::table('customer_otps')
            ->where('client_id', $client->id)->where('customer_code', $code)->whereNull('used_at')
            ->update(['used_at' => now()]);
        DB::table('customer_otps')->insert([
            'client_id'     => $client->id,
            'customer_code' => $code,
            'email'         => $email,
            // Kept readable so staff can give it out; it lives 10 minutes and allows 5 tries.
            'code'          => $otp,
            'code_hash'     => Hash::make($otp),
            'expires_at'    => now()->addMinutes((int) $cfg['ttl_minutes']),
            'attempts'      => 0,
            'ip'            => $ip,
            'created_at'    => now(),
        ]);

        if ($email !== '') {
            try {
                Mail::to($email, $name)->send(new CustomerOtpMail($client, $name, $otp, (int) $cfg['ttl_minutes']));
            } catch (Throwable $e) {
                report($e);
                session()->flash('err', "We couldn't send the e-mail right now. Ask our staff for your code.");
            }
        }

        return null;
    }

    /**
     * Step 2. Null when signed in (the cookie is queued), otherwise the message.
     */
    public static function verify(Client $client, string $input, Request $request): ?string
    {
        $p = self::pending($client);
        if ($p === null) {
            return 'Please start again.';
        }
        $input = preg_replace('/\D/', '', $input) ?? '';
        $max = (int) config('pointmember.otp.max_attempts');

        $otp = DB::table('customer_otps')
            ->where('client_id', $client->id)->where('customer_code', $p['code'])->whereNull('used_at')
            ->orderByDesc('id')->first();
        if ($otp === null || now()->greaterThan($otp->expires_at)) {
            return 'This code has expired. Ask for a new one.';
        }
        if ((int) $otp->attempts >= $max) {
            return 'Too many wrong tries. Ask for a new code.';
        }
        $right = $otp->code !== null ? hash_equals((string) $otp->code, $input) : Hash::check($input, $otp->code_hash);
        if (strlen($input) !== 6 || !$right) {
            DB::table('customer_otps')->where('id', $otp->id)->increment('attempts');
            $left = $max - (int) $otp->attempts - 1;

            return $left > 0
                ? "That code isn't right. {$left} " . ($left === 1 ? 'try' : 'tries') . ' left.'
                : 'Too many wrong tries. Ask for a new code.';
        }

        DB::table('customer_otps')->where('id', $otp->id)->update(['used_at' => now()]);
        self::forgetPending($client);
        self::login($client, $p['code'], $request);

        return null;
    }

    /** Start a remember-me session for a member code and queue its cookie. */
    public static function login(Client $client, string $code, Request $request): void
    {
        $code = trim($code);
        $token = bin2hex(random_bytes(32));
        $days  = (int) config('pointmember.customer_session_days');
        DB::table('customer_sessions')->insert([
            'client_id'     => $client->id,
            'customer_code' => $code,
            'token_hash'    => hash('sha256', $token),
            'user_agent'    => mb_substr((string) $request->userAgent(), 0, 255),
            'created_at'    => now(),
            'last_seen_at'  => now(),
            'expires_at'    => now()->addDays($days),
        ]);
        if (!DB::table('customer_reads')->where('client_id', $client->id)->where('customer_code', $code)->exists()) {
            // Treat the last 30 days as news on a member's first sign-in.
            DB::table('customer_reads')->insert([
                'client_id' => $client->id, 'customer_code' => $code, 'last_read_at' => now()->subDays(30),
            ]);
        }
        Cookie::queue(cookie(
            self::cookieName($client), $token, $days * 24 * 60, self::cookiePath($client),
            null, $request->isSecure(), true, false, 'lax'
        ));
        self::$current[$client->id] = false; // re-read on next current()
    }

    /**
     * The signed-in customer (POS row) for this store, or null.
     *
     * @return array<string,mixed>|null
     */
    public static function current(Client $client, Request $request): ?array
    {
        if (array_key_exists($client->id, self::$current) && self::$current[$client->id] !== false) {
            return self::$current[$client->id] ?: null;
        }
        $token = (string) $request->cookie(self::cookieName($client), '');
        $customer = null;
        if (strlen($token) === 64) {
            $row = DB::table('customer_sessions')
                ->where('client_id', $client->id)
                ->where('token_hash', hash('sha256', $token))
                ->where('expires_at', '>', now())
                ->first();
            if ($row !== null) {
                $customer = (new PosCustomers())->findActiveByCode((string) $row->customer_code);
                if ($customer !== null && now()->diffInMinutes($row->last_seen_at, true) > 10) {
                    DB::table('customer_sessions')->where('id', $row->id)->update(['last_seen_at' => now()]);
                }
            }
        }
        self::$current[$client->id] = $customer ?? [];

        return $customer;
    }

    public static function logout(Client $client, Request $request): void
    {
        $token = (string) $request->cookie(self::cookieName($client), '');
        if ($token !== '') {
            DB::table('customer_sessions')->where('token_hash', hash('sha256', $token))->delete();
        }
        Cookie::queue(Cookie::forget(self::cookieName($client), self::cookiePath($client)));
        self::$current[$client->id] = [];
    }

    /**
     * The sign-in code a member is waiting for right now (unused, not expired,
     * tries left), for the staff customer page. Null when there is none.
     */
    public static function activeCode(Client $client, string $code): ?object
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }
        $otp = DB::table('customer_otps')
            ->where('client_id', $client->id)->where('customer_code', $code)
            ->whereNull('used_at')->whereNotNull('code')
            ->orderByDesc('id')->first();

        return $otp !== null && now()->lessThan($otp->expires_at)
            && (int) $otp->attempts < (int) config('pointmember.otp.max_attempts') ? $otp : null;
    }

    /** "p***@gmail.com" */
    public static function maskEmail(string $email): string
    {
        [$user, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $shown = mb_substr($user, 0, min(2, max(1, mb_strlen($user) - 1)));

        return $shown . str_repeat('*', max(3, mb_strlen($user) - mb_strlen($shown))) . '@' . $domain;
    }
}
