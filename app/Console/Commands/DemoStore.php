<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\ClientAnnouncement;
use App\Models\ClientBanner;
use App\Models\ClientTheme;
use App\Models\ClientTier;
use App\Models\ClientUser;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Models\VoucherTarget;
use App\Pos\PosEmployees;
use App\Support\Images;
use App\Support\Store;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Builds a complete demo store in its own POS database: staff logins,
 * 5 customers with a point ledger, theme, logo and app icon, tiers, vouchers,
 * banners and announcements. The database must already exist (on cPanel it is
 * created through UAPI) and be reachable with the app's DB user.
 *
 *   php artisan pointmember:demo --db=qaccount_pointdemo --fresh
 */
class DemoStore extends Command
{
    protected $signature = 'pointmember:demo
        {--db=qaccount_pointdemo : POS database for the demo store (must exist)}
        {--slug=demo : URL slug of the demo store}
        {--name=Demo Coffee : Store name}
        {--fresh : Remove an earlier demo store with this slug and empty the demo POS tables first}';

    protected $description = 'Create a demo store with its own POS database, customers, history, vouchers and images';

    private const PRIMARY   = '#6f4e37';
    private const SECONDARY = '#c08552';
    private const OUTLETS   = ['Demo Coffee Sudirman', 'Demo Coffee Renon'];

    private const CUSTOMERS = [
        // code, name, e-mail, phone, total spend to reach, months a member
        ['DEMO001', 'Andi Pratama', 'whosendall@gmail.com', '081200000001', 1850000, 8],
        ['DEMO002', 'Sari Wulandari', 'toolsdigitalisasi@gmail.com', '081200000002', 820000, 7],
        ['DEMO003', 'Budi Santoso', 'whosendall1@gmail.com', '081200000003', 310000, 5],
        ['DEMO004', 'Maya Putri', 'whosendall+demo4@gmail.com', '081200000004', 1320000, 6],
        ['DEMO005', 'Rizky Ramadhan', 'toolsdigitalisasi+demo5@gmail.com', '081200000005', 160000, 3],
    ];

    private string $font;

    public function handle(): int
    {
        $db   = (string) $this->option('db');
        $slug = strtolower((string) $this->option('slug'));
        $name = (string) $this->option('name');

        $this->font = base_path('vendor/endroid/qr-code/assets/open_sans.ttf');
        if (!is_file($this->font) || !function_exists('imagettftext')) {
            $this->error('GD with FreeType and vendor/endroid/qr-code/assets/open_sans.ttf are needed.');

            return self::FAILURE;
        }
        if (!preg_match('/^[A-Za-z0-9_]+$/', $db) || $db === config('database.connections.mysql.database')) {
            $this->error("Refusing to use database '{$db}'.");

            return self::FAILURE;
        }
        if (Client::where('db_name', $db)->where('slug', '<>', $slug)->exists()) {
            $this->error("Database '{$db}' already belongs to another store.");

            return self::FAILURE;
        }

        $existing = Client::where('slug', $slug)->first();
        if ($existing !== null && !$this->option('fresh')) {
            $this->error("A store with slug '{$slug}' exists. Use --fresh to rebuild it.");

            return self::FAILURE;
        }

        Store::connect($db);
        $pos = DB::connection('pos');
        try {
            $pos->getPdo();
        } catch (\Throwable $e) {
            $this->error("Cannot connect to '{$db}': " . $e->getMessage());

            return self::FAILURE;
        }

        $this->createPosTables();
        if ($pos->table('tbl_customers')->exists() && !$this->option('fresh')) {
            $this->error("'{$db}' already has customers. Use --fresh to empty it.");

            return self::FAILURE;
        }

        if ($existing !== null) {
            $this->removeStore($existing);
        }
        foreach (['tbl_point_transactions', 'tbl_customers', 'tbl_employees'] as $t) {
            $pos->statement("TRUNCATE TABLE {$t}");
        }

        // ---------------------------------------------------------------- store
        $client = Client::create([
            'name' => $name, 'slug' => $slug, 'db_name' => $db, 'active' => true,
            'logo_path' => $this->logo($slug),
        ]);
        ClientTheme::create([
            'client_id'       => $client->id,
            'primary_color'   => self::PRIMARY,
            'secondary_color' => self::SECONDARY,
            'balance_label'   => 'Saldo',
            'balance_format'  => 'money',
            'welcome_text'    => 'Selamat datang di ' . $name . '! Kumpulkan belanja, naik tier, nikmati promonya.',
            'tier_window'     => 'lifetime',
            'icon_path'       => $this->appIcon($slug),
        ]);

        // ---------------------------------------------------------------- staff
        $emp = new PosEmployees($pos);
        $adminId = $emp->create(['name' => 'Demo Admin', 'code' => 'ADMIN', 'jobTitle' => 'Store Manager', 'pin' => '1234', 'active' => true]);
        $kasirId = $emp->create(['name' => 'Demo Kasir', 'code' => 'KASIR', 'jobTitle' => 'Cashier', 'pin' => '5678', 'active' => true]);
        ClientUser::setRole($client->id, $adminId, 'admin');
        ClientUser::setRole($client->id, $kasirId, 'cashier');

        // ---------------------------------------------------------------- customers + ledger
        mt_srand(20261206);
        $summary = [];
        foreach (self::CUSTOMERS as $i => [$code, $cname, $email, $phone, $spend, $months]) {
            $since = now()->startOfDay()->subMonths($months);
            $rows = $this->ledger($code, $cname, $since, $spend, $i);
            $balance = array_sum(array_column($rows, 'amount'));
            $pos->table('tbl_customers')->insert([
                'active' => DB::raw("b'1'"), 'name' => $cname, 'code' => $code, 'email' => $email,
                'phone1' => $phone, 'created' => $since->toDateString(), 'type' => 'MEMBER',
                'balance' => $balance, 'calculated' => DB::raw("b'1'"), 'refunded' => DB::raw("b'0'"),
            ]);
            foreach (array_chunk($rows, 100) as $chunk) {
                $pos->table('tbl_point_transactions')->insert($chunk);
            }
            $summary[] = [$code, $cname, $email, number_format($balance, 0, ',', '.'), number_format($spend, 0, ',', '.'), count($rows)];
        }

        // ---------------------------------------------------------------- tiers
        foreach ([
            ['Silver', 0, '#94a3b8', "Gratis upgrade size sekali sebulan\nPromo khusus member"],
            ['Gold', 500000, '#d4a017', "Diskon 10% semua minuman\nGratis 1 pastry di hari ulang tahun\nPromo khusus member"],
            ['Platinum', 1500000, '#334155', "Diskon 15% semua menu\nGratis 1 minuman setiap bulan\nAkses menu baru lebih dulu\nPromo khusus member"],
        ] as [$tname, $min, $color, $benefits]) {
            ClientTier::create(['client_id' => $client->id, 'name' => $tname, 'min_spend' => $min, 'color' => $color, 'benefits' => $benefits]);
        }

        // ---------------------------------------------------------------- vouchers
        $vouchers = [
            ['Gratis Kopi Susu', 'Satu Kopi Susu Gula Aren ukuran regular, gratis.', 'Berlaku untuk dine-in dan take away. Satu kali pakai per member.', 'all', null, now()->addMonths(2), 20, 'Gratis Kopi Susu', 'Kopi Susu Gula Aren regular', 'voucher-kopi-susu'],
            ['Diskon 20% Pastry', 'Potongan 20% untuk semua pastry: croissant, danish, dan cinnamon roll.', 'Maksimal 2 pastry per transaksi. Tidak bisa digabung dengan promo lain.', 'all', null, now()->addMonth()->endOfMonth(), 9, 'Diskon 20%', 'Untuk semua pastry', 'voucher-pastry'],
            ['Buy 1 Get 1 Latte', 'Beli satu Caffe Latte, gratis satu lagi.', 'Khusus member terpilih. Berlaku Senin sampai Kamis.', 'selected', null, now()->addWeeks(3), 4, 'Buy 1 Get 1', 'Caffe Latte, Senin - Kamis', 'voucher-b1g1'],
            ['Birthday Treat', 'Hadiah ulang tahun: satu minuman pilihan dan satu slice cake.', 'Tunjukkan voucher ini di kasir. Satu kali pakai.', 'selected', null, now()->addMonths(3), 30, 'Birthday Treat', 'Minuman + slice cake', 'voucher-birthday'],
            ['Promo Akhir Tahun', 'Semua minuman signature Rp 25.000 selama akhir tahun.', 'Berlaku di semua outlet Demo Coffee.', 'all', now()->addWeek(), now()->addWeek()->addDays(21), 1, 'Promo Akhir Tahun', 'Signature Rp 25.000', 'voucher-akhir-tahun'],
        ];
        $made = [];
        foreach ($vouchers as $k => [$title, $desc, $terms, $aud, $from, $until, $daysAgo, $headline, $sub, $photo]) {
            $v = new Voucher([
                'client_id' => $client->id, 'title' => $title, 'description' => $desc, 'terms' => $terms,
                'image_path' => $this->promoImage('vouchers', $slug, 1200, 675, $headline, $sub, $photo),
                'valid_from' => $from?->toDateString(), 'valid_until' => $until->toDateString(),
                'audience' => $aud, 'active' => true, 'created_by_employee_id' => $adminId,
            ]);
            $v->created_at = now()->subDays($daysAgo)->setTime(9, 15);
            $v->updated_at = $v->created_at;
            $v->save();
            $made[$title] = $v;
        }
        foreach (['DEMO001', 'DEMO002'] as $code) {
            VoucherTarget::create(['voucher_id' => $made['Buy 1 Get 1 Latte']->id, 'customer_code' => $code]);
        }
        VoucherTarget::create(['voucher_id' => $made['Birthday Treat']->id, 'customer_code' => 'DEMO003']);
        VoucherRedemption::create([
            'voucher_id' => $made['Birthday Treat']->id, 'customer_code' => 'DEMO003',
            'redeemed_at' => now()->subDays(12)->setTime(15, 40), 'employee_id' => $kasirId, 'employee_name' => 'Demo Kasir',
        ]);

        // ---------------------------------------------------------------- banners
        foreach ([
            ['Menu Baru: Es Kopi Pandan', 'Segar, wangi, cuma di Demo Coffee', 'banner-es-kopi'],
            ['Top Up Saldo, Dapat Bonus', 'Top up Rp 500.000 bonus Rp 50.000', 'banner-topup'],
            ['Naik ke Tier Gold', 'Diskon 10% setiap hari untuk member Gold', 'banner-tier'],
        ] as $k => [$headline, $sub, $photo]) {
            ClientBanner::create([
                'client_id' => $client->id, 'sort' => $k, 'active' => true, 'link_url' => null,
                'image_path' => $this->promoImage('banners', $slug, 1200, 600, $headline, $sub, $photo),
            ]);
        }

        // ---------------------------------------------------------------- announcements
        foreach ([
            [null, 'Outlet Renon buka sampai jam 23.00', 'Mulai minggu ini outlet Demo Coffee Renon buka lebih lama, setiap hari sampai jam 23.00.', 6],
            [null, 'Bonus top up bulan ini', 'Top up saldo minimal Rp 500.000 dan dapatkan bonus saldo Rp 50.000. Berlaku sampai akhir bulan.', 2],
            ['DEMO001', 'Terima kasih, member Platinum!', 'Sebagai member Platinum, kamu dapat satu minuman gratis setiap bulan. Tunjukkan aplikasi ini di kasir.', 1],
        ] as [$code, $title, $body, $daysAgo]) {
            $a = new ClientAnnouncement([
                'client_id' => $client->id, 'customer_code' => $code, 'title' => $title, 'body' => $body,
                'created_by_employee_id' => $adminId,
            ]);
            $a->created_at = now()->subDays($daysAgo)->setTime(10, 0);
            $a->updated_at = $a->created_at;
            $a->save();
        }

        // ---------------------------------------------------------------- summary
        $this->info("Demo store '{$name}' ready: " . $client->url());
        $this->line('Staff login: ' . $client->url('/login') . '   Customer app: ' . $client->url('/app'));
        $this->table(['Staff', 'Code', 'PIN', 'Role'], [['Demo Admin', 'ADMIN', '1234', 'admin'], ['Demo Kasir', 'KASIR', '5678', 'cashier']]);
        $this->table(['Code', 'Name', 'E-mail', 'Balance', 'Spend', 'Ledger rows'], $summary);

        return self::SUCCESS;
    }

    /** The three POS tables the app needs, as in a Quinos POS database (without its foreign keys). */
    private function createPosTables(): void
    {
        $pos = DB::connection('pos');
        $pos->statement("CREATE TABLE IF NOT EXISTS `tbl_customers` (
            `id` bigint(20) NOT NULL AUTO_INCREMENT, `active` bit(1) NOT NULL, `address` varchar(255) DEFAULT NULL,
            `birthday` date DEFAULT NULL, `cardNo` varchar(255) DEFAULT NULL, `code` varchar(255) DEFAULT NULL,
            `country` varchar(255) DEFAULT NULL, `created` date DEFAULT NULL, `email` varchar(255) DEFAULT NULL,
            `expired` date DEFAULT NULL, `fax` varchar(255) DEFAULT NULL, `gender` varchar(255) DEFAULT NULL,
            `image` longblob DEFAULT NULL, `name` varchar(255) DEFAULT NULL, `notes` longtext DEFAULT NULL,
            `phone1` varchar(255) DEFAULT NULL, `phone2` varchar(255) DEFAULT NULL, `postcode` varchar(255) DEFAULT NULL,
            `state` varchar(255) DEFAULT NULL, `suburb` varchar(255) DEFAULT NULL, `type` varchar(255) DEFAULT NULL,
            `member_id` bigint(20) DEFAULT NULL, `arDue` float DEFAULT NULL, `arLimit` float DEFAULT NULL,
            `balance` double DEFAULT NULL, `calculated` bit(1) DEFAULT NULL, `refunded` bit(1) DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `member_id` (`member_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=latin1");
        $pos->statement("CREATE TABLE IF NOT EXISTS `tbl_employees` (
            `id` bigint(20) NOT NULL AUTO_INCREMENT, `active` bit(1) NOT NULL, `address` varchar(255) DEFAULT NULL,
            `attendanceCard` varchar(255) DEFAULT NULL, `birthday` date DEFAULT NULL, `code` varchar(255) DEFAULT NULL,
            `country` varchar(255) DEFAULT NULL, `driver` bit(1) NOT NULL, `email` varchar(255) DEFAULT NULL,
            `fax` varchar(255) DEFAULT NULL, `gender` varchar(255) DEFAULT NULL, `image` longblob DEFAULT NULL,
            `jobTitle` varchar(255) DEFAULT NULL, `joined` date DEFAULT NULL, `loginCard` varchar(255) DEFAULT NULL,
            `name` varchar(255) DEFAULT NULL, `notes` longtext DEFAULT NULL, `phone1` varchar(255) DEFAULT NULL,
            `phone2` varchar(255) DEFAULT NULL, `pin` varchar(255) DEFAULT NULL, `postcode` varchar(255) DEFAULT NULL,
            `resigned` bit(1) NOT NULL, `shortName` varchar(255) DEFAULT NULL, `state` varchar(255) DEFAULT NULL,
            `suburb` varchar(255) DEFAULT NULL, `security_id` bigint(20) DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `pin` (`pin`,`loginCard`,`attendanceCard`), KEY `security_id` (`security_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=latin1");
        $pos->statement("CREATE TABLE IF NOT EXISTS `tbl_point_transactions` (
            `id` bigint(20) NOT NULL AUTO_INCREMENT, `amount` float NOT NULL, `code` varchar(255) DEFAULT NULL,
            `customerName` varchar(255) DEFAULT NULL, `date` datetime DEFAULT NULL, `member` varchar(255) DEFAULT NULL,
            `remark` varchar(255) DEFAULT NULL, `customerCode` varchar(255) DEFAULT NULL,
            `employeeName` varchar(255) DEFAULT NULL, `invoiceId` bigint(20) DEFAULT NULL,
            `memberName` varchar(255) DEFAULT NULL, `outlet` varchar(255) DEFAULT NULL,
            `paymentMethod` varchar(255) DEFAULT NULL, `paymentRemark` varchar(255) DEFAULT NULL,
            `station` varchar(255) DEFAULT NULL, PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=latin1");
    }

    /**
     * A believable ledger: an opening top-up, purchases spread from $since to
     * the last day or two until $spend is reached, top-ups whenever the balance
     * runs low, plus one adjustment or refund on some members.
     *
     * @return array<int,array<string,mixed>>
     */
    private function ledger(string $code, string $name, Carbon $since, float $spend, int $i): array
    {
        $prices = [28000, 32000, 38000, 45000, 52000, 64000, 78000, 96000, 125000, 158000];
        $topups = [[200000, 'CASH TOPUP'], [300000, 'QRIS'], [500000, 'TRANSFER'], [500000, 'QRIS'], [1000000, 'TRANSFER']];
        $staff  = ['Demo Kasir', 'Demo Kasir', 'Demo Admin'];

        // The purchases first, so their dates can be spread evenly.
        $buys = [];
        $total = 0;
        while ($total < $spend) {
            $p = $prices[mt_rand(0, count($prices) - 1)];
            if ($spend > 1000000) {
                $p = max($p, $prices[mt_rand(3, count($prices) - 1)]);
            }
            $buys[] = $p;
            $total += $p;
        }
        $first = $since->copy()->addDay();
        $last  = now()->startOfDay()->subDays($i < 2 ? 1 : 2 + $i);
        $span  = max(1, $first->diffInDays($last));

        $rows = [];
        $balance = 0.0;
        $add = function (Carbon $at, string $remark, float $amount, string $method = '', string $note = '') use (&$rows, &$balance, $code, $name, $staff) {
            $balance += $amount;
            $rows[] = [
                'amount' => $amount, 'code' => null, 'customerName' => $name, 'date' => $at->toDateTimeString(),
                'member' => null, 'remark' => $remark, 'customerCode' => $code,
                'employeeName' => $staff[mt_rand(0, count($staff) - 1)],
                'invoiceId' => $remark === 'CONSUME' ? 26000000 + mt_rand(1000, 99999) : 0,
                'memberName' => '', 'outlet' => self::OUTLETS[mt_rand(0, 1)],
                'paymentMethod' => $method, 'paymentRemark' => $note, 'station' => 'POS-' . mt_rand(1, 2),
            ];
        };

        [$amt, $method] = $topups[min(count($topups) - 1, $spend > 1000000 ? 4 : ($spend > 500000 ? 2 : 0))];
        $add($since->copy()->setTime(10, 5), 'TOPUP', $amt, $method);

        $n = count($buys);
        foreach ($buys as $k => $price) {
            $day = $first->copy()->addDays((int) round($span * ($n === 1 ? 1 : $k / ($n - 1))));
            $at = $day->setTime(mt_rand(8, 20), mt_rand(0, 59));
            if ($balance < $price) {
                [$amt, $method] = $topups[mt_rand(0, count($topups) - 1)];
                $add($at->copy()->subMinutes(mt_rand(3, 20)), 'TOPUP', $amt, $method);
            }
            $add($at, 'CONSUME', -$price);
            if ($i === 0 && $k === intdiv($n, 2)) {
                $add($at->copy()->addHours(2), 'ADJUSTMENT', 50000, '', 'Bonus top up Rp 500.000');
            }
            if ($i === 1 && $k === intdiv($n, 3)) {
                $add($at->copy()->addMinutes(25), 'REFUND', $price, '', 'Pesanan salah, dikembalikan');
            }
        }
        usort($rows, static fn ($a, $b) => strcmp($a['date'], $b['date']));

        return $rows;
    }

    /** Remove an earlier demo store: its images, cached icons and every row (FKs cascade). */
    private function removeStore(Client $c): void
    {
        $theme = $c->themeRow;
        Images::delete($c->logo_path, 'logos');
        Images::delete($theme?->icon_path, 'appicons');
        foreach ($c->banners as $b) {
            Images::delete($b->image_path, 'banners');
        }
        foreach ($c->vouchers as $v) {
            Images::delete($v->image_path, 'vouchers');
        }
        foreach (glob(public_path('uploads/icons/' . $c->slug . '-*')) ?: [] as $f) {
            @unlink($f);
        }
        $c->delete();
        $this->line("Removed the earlier '{$c->slug}' store.");
    }

    // ------------------------------------------------------------------ images

    private function path(string $dir, string $prefix, string $ext = 'png'): string
    {
        if (!is_dir(public_path('uploads/' . $dir))) {
            mkdir(public_path('uploads/' . $dir), 0755, true);
        }

        return 'uploads/' . $dir . '/' . $prefix . '-' . bin2hex(random_bytes(5)) . '.' . $ext;
    }

    /** @return array{0:int,1:int,2:int} */
    private static function rgb(string $hex): array
    {
        return sscanf($hex, '#%02x%02x%02x');
    }

    private function color(\GdImage $im, string $hex, int $alpha = 0): int
    {
        [$r, $g, $b] = self::rgb($hex);

        return imagecolorallocatealpha($im, $r, $g, $b, $alpha);
    }

    /** A coffee cup, centred on ($cx, $cy), $s wide, in one colour. */
    private function cup(\GdImage $im, int $cx, int $cy, int $s, int $col, int $bg): void
    {
        $w = $s;
        $h = (int) ($s * 0.78);
        $top = $cy - (int) ($h * 0.45);
        // Body: a rounded-bottom cup.
        imagefilledrectangle($im, $cx - $w / 2, $top, $cx + $w / 2, $top + (int) ($h * 0.55), $col);
        imagefilledellipse($im, $cx, $top + (int) ($h * 0.55), $w, (int) ($h * 0.75), $col);
        // Handle.
        $this->arc($im, $cx + (int) ($w * 0.5), $top + (int) ($h * 0.32), (int) ($w * 0.42), (int) ($h * 0.42), -90, 90, max(3, (int) ($s * 0.09)), $col);
        // Saucer.
        imagefilledellipse($im, $cx, $top + (int) ($h * 0.95), (int) ($w * 1.45), (int) ($h * 0.16), $col);
        // Steam: three S-curves.
        $t = max(3, (int) ($s * 0.06));
        foreach ([-0.22, 0.0, 0.22] as $dx) {
            $x = $cx + (int) ($w * $dx);
            $this->arc($im, $x, $top - (int) ($h * 0.22), (int) ($s * 0.14), (int) ($h * 0.22), 90, 270, $t, $col);
            $this->arc($im, $x, $top - (int) ($h * 0.44), (int) ($s * 0.14), (int) ($h * 0.22), -90, 90, $t, $col);
        }
        // Coffee surface.
        imagefilledellipse($im, $cx, $top, $w, (int) ($h * 0.18), $bg);
    }

    /** A thick, smooth elliptical arc drawn as a row of round dots (GD's thick arcs are jagged). */
    private function arc(\GdImage $im, int $cx, int $cy, int $w, int $h, int $from, int $to, int $thick, int $col): void
    {
        for ($a = $from; $a <= $to; $a += 1) {
            $r = deg2rad($a);
            imagefilledellipse($im, (int) round($cx + cos($r) * $w / 2), (int) round($cy + sin($r) * $h / 2), $thick, $thick, $col);
        }
    }

    /** Transparent round logo: brown disc, cream cup, used on staff pages and in QR codes. */
    private function logo(string $slug): string
    {
        $s = 512;
        $im = imagecreatetruecolor($s, $s);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
        imagealphablending($im, true);
        imagefilledellipse($im, $s / 2, $s / 2, $s - 8, $s - 8, $this->color($im, self::PRIMARY));
        imageellipse($im, $s / 2, $s / 2, $s - 48, $s - 48, $this->color($im, '#f5e6d3', 60));
        $this->cup($im, $s / 2 - 16, (int) ($s * 0.46), 200, $this->color($im, '#f5e6d3'), $this->color($im, self::PRIMARY));
        $this->text($im, 'DEMO COFFEE', 34, $s / 2, (int) ($s * 0.82), $this->color($im, '#f5e6d3'), true);
        $rel = $this->path('logos', $slug);
        imagepng($im, public_path($rel), 7);
        imagedestroy($im);

        return $rel;
    }

    /** Opaque square app icon (1024 px), like Images::storeAppIcon produces. */
    private function appIcon(string $slug): string
    {
        $s = 1024;
        $im = imagecreatetruecolor($s, $s);
        $this->gradient($im, self::PRIMARY, '#3b2a1e');
        $this->cup($im, $s / 2 - 30, (int) ($s * 0.47), 400, $this->color($im, '#f5e6d3'), $this->color($im, '#4a3426'));
        $this->text($im, 'DEMO', 70, $s / 2, (int) ($s * 0.85), $this->color($im, '#f5e6d3'), true);
        $rel = $this->path('appicons', $slug);
        imagepng($im, public_path($rel), 7);
        imagedestroy($im);

        return $rel;
    }

    /** A promo picture: gradient, decorative circles, a cup and the headline. */
    /**
     * A promo picture: one of the photos in resources/demo (cover-cropped),
     * darkened towards the left so the headline reads, plus the headline.
     */
    private function promoImage(string $dir, string $slug, int $w, int $h, string $headline, string $sub, string $photo): string
    {
        $file = resource_path('demo/' . $photo . '.jpg');
        $src = is_file($file) ? @imagecreatefromjpeg($file) : false;
        if ($src === false) {
            throw new RuntimeException("Missing demo photo resources/demo/{$photo}.jpg");
        }
        $im = imagecreatetruecolor($w, $h);
        [$sw, $sh] = [imagesx($src), imagesy($src)];
        $scale = max($w / $sw, $h / $sh);
        [$cw, $ch] = [(int) round($w / $scale), (int) round($h / $scale)];
        imagecopyresampled($im, $src, 0, 0, (int) (($sw - $cw) / 2), (int) (($sh - $ch) / 2), $w, $h, $cw, $ch);
        imagedestroy($src);

        // Dark wash: strong on the left, gone by ~80% of the width.
        imagealphablending($im, true);
        for ($x = 0; $x < $w; $x++) {
            $t = min(1, $x / ($w * 0.8));
            imageline($im, $x, 0, $x, $h, imagecolorallocatealpha($im, 20, 12, 6, (int) (25 + 102 * $t * $t)));
        }

        $cream = $this->color($im, '#f5e6d3');
        $x = (int) ($w * 0.09);
        $this->text($im, strtoupper('Demo Coffee'), (int) ($h * 0.045), $x, (int) ($h * 0.2), $this->color($im, '#f5e6d3', 30));
        $size = (int) ($h * 0.11);
        $lines = $this->wrap($headline, $size, (int) ($w * 0.58));
        $y = (int) ($h * 0.42) - (count($lines) - 1) * (int) ($size * 0.65);
        foreach ($lines as $line) {
            $this->text($im, $line, $size, $x, $y, $cream);
            $y += (int) ($size * 1.35);
        }
        $this->text($im, $sub, (int) ($h * 0.05), $x, $y + (int) ($h * 0.04), $this->color($im, '#f5e6d3', 20));

        $rel = $this->path($dir, $slug, 'jpg');
        imagejpeg($im, public_path($rel), 88);
        imagedestroy($im);

        return $rel;
    }

    private function gradient(\GdImage $im, string $fromHex, string $toHex): void
    {
        [$w, $h] = [imagesx($im), imagesy($im)];
        [$r1, $g1, $b1] = self::rgb($fromHex);
        [$r2, $g2, $b2] = self::rgb($toHex);
        $steps = $w + $h;
        for ($d = 0; $d < $steps; $d += 2) {
            $t = $d / $steps;
            $c = imagecolorallocate($im, (int) ($r1 + ($r2 - $r1) * $t), (int) ($g1 + ($g2 - $g1) * $t), (int) ($b1 + ($b2 - $b1) * $t));
            imageline($im, $d, 0, $d - $h, $h, $c);
            imageline($im, $d + 1, 0, $d + 1 - $h, $h, $c);
        }
    }

    /** Draw text; $x is the left edge, or the centre when $center. $y is the baseline. */
    private function text(\GdImage $im, string $text, int $size, int $x, int $y, int $col, bool $center = false): void
    {
        if ($center) {
            $box = imagettfbbox($size, 0, $this->font, $text);
            $x -= (int) (($box[2] - $box[0]) / 2) + $box[0];
        }
        imagettftext($im, $size, 0, $x, $y, $col, $this->font, $text);
    }

    /** @return array<int,string> */
    private function wrap(string $text, int $size, int $maxWidth): array
    {
        $lines = [];
        $line = '';
        foreach (explode(' ', $text) as $word) {
            $try = $line === '' ? $word : $line . ' ' . $word;
            $box = imagettfbbox($size, 0, $this->font, $try);
            if ($line !== '' && $box[2] - $box[0] > $maxWidth) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }
}
