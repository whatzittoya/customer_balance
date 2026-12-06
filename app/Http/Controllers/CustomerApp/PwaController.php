<?php

namespace App\Http\Controllers\CustomerApp;

use App\Http\Controllers\Controller;
use App\Support\Images;
use App\Support\Store;

/** Makes each store's customer app installable (manifest, icons, service worker). */
class PwaController extends Controller
{
    public function manifest()
    {
        $client = Store::get();
        $theme = $client->theme();
        $icon = fn (int $size, string $purpose) => [
            'src' => route('app.icon', ['size' => $size]) . '?v=' . self::iconVersion(),
            'sizes' => $size . 'x' . $size, 'type' => 'image/png', 'purpose' => $purpose,
        ];

        return response()->json([
            'id'               => $client->url('/app/'),
            'name'             => $client->name,
            'short_name'       => trim(mb_substr($client->name, 0, 12)),
            'description'      => $client->name . ' membership: balance, vouchers and news.',
            'start_url'        => $client->url('/app/'),
            'scope'            => $client->url('/app/'),
            'display'          => 'standalone',
            'orientation'      => 'portrait',
            'background_color' => '#f6f6f8',
            'theme_color'      => $theme->color('primary_color'),
            'icons'            => [$icon(192, 'any'), $icon(512, 'any'), $icon(512, 'maskable')],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'no-cache'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function icon(int $size)
    {
        abort_unless(in_array($size, [180, 192, 512], true), 404);
        $client = Store::get();
        $rel = Images::appIcon(
            $client->logo_path, $client->initial(), $client->theme()->color('primary_color'),
            $size, $client->slug . '-' . self::iconVersion(), $client->theme()->icon_path
        );

        return response()->file(public_path($rel), ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=604800']);
    }

    /**
     * Service worker, scoped to /<slug>/app/. Pages are network-first: a
     * balance is never shown from cache as if it were current — offline, the
     * member gets the offline page instead. Static images are cache-first.
     */
    public function serviceWorker()
    {
        $client = Store::get();
        $version = substr(sha1($client->id . '|' . self::iconVersion() . '|' . filemtime(__FILE__)), 0, 10);
        $offline = route('app.offline');
        $js = <<<JS
const CACHE = 'pm-{$client->slug}-{$version}';
const OFFLINE = '{$offline}';
self.addEventListener('install', e => {
  e.waitUntil(caches.open(CACHE).then(c => c.add(new Request(OFFLINE, {cache: 'reload'}))).then(() => self.skipWaiting()));
});
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(keys => Promise.all(
    keys.filter(k => k.startsWith('pm-{$client->slug}-') && k !== CACHE).map(k => caches.delete(k))
  )).then(() => self.clients.claim()));
});
self.addEventListener('fetch', e => {
  const req = e.request;
  if (req.method !== 'GET') return;
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
    return;
  }
  const url = new URL(req.url);
  if (url.origin === location.origin && /\/uploads\/|\.(png|jpe?g|webp|svg|css|js)$/.test(url.pathname) && !/qr\.png$/.test(url.pathname)) {
    e.respondWith(caches.open(CACHE).then(c => c.match(req).then(hit => hit || fetch(req).then(res => {
      if (res.ok) c.put(req, res.clone());
      return res;
    }))));
  }
});
JS;

        return response($js, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache',
            'Service-Worker-Allowed' => parse_url($client->url('/app/'), PHP_URL_PATH),
        ]);
    }

    public function offline()
    {
        return view('app.offline');
    }

    /** Changes when the icon, logo or colours change, so installed icons refresh. */
    public static function iconVersion(): string
    {
        $client = Store::get();

        return substr(sha1((string) $client->theme()->icon_path . '|' . $client->logo_path . '|' . $client->theme()->color('primary_color')), 0, 8);
    }
}
