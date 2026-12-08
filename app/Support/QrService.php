<?php

namespace App\Support;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Label\Font\OpenSans;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use RuntimeException;
use ZipArchive;

/**
 * Signed QR tokens and QR images.
 *
 * Member tokens (<slug>/c/<token>) are byte-for-byte the format of the original
 * Slim app: base64url(code) . "." . first 16 chars of base64url(HMAC-SHA256(
 * "<clientId>|<code>", app_secret)). Changing that, or app_secret, breaks
 * every QR code already printed.
 *
 * Voucher tokens sign "v|<clientId>|<voucherId>|<code>" — the "v|" prefix
 * means a voucher token can never pass as a member token or the other way round.
 */
class QrService
{
    public function __construct(private ?string $secret = null)
    {
        $this->secret ??= (string) config('pointmember.app_secret');
        if (strlen($this->secret) < 16) {
            throw new RuntimeException('Set a long random POINT_APP_SECRET in .env (QR links are signed with it).');
        }
    }

    public function token(int $clientId, string $code): string
    {
        return self::b64url($code) . '.' . $this->signature($clientId . '|' . $code);
    }

    /** The member code inside a valid token, or null when it was tampered with. */
    public function verify(int $clientId, string $token): ?string
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }
        $code = base64_decode(strtr($parts[0], '-_', '+/'), true);
        if ($code === false || $code === '') {
            return null;
        }

        // Signed as printed (older codes may carry the POS's spaces); used trimmed.
        return hash_equals($this->signature($clientId . '|' . $code), $parts[1]) ? trim($code) : null;
    }

    public function voucherToken(int $clientId, int $voucherId, string $code): string
    {
        $payload = $voucherId . '|' . $code;

        return self::b64url($payload) . '.' . $this->signature('v|' . $clientId . '|' . $payload);
    }

    /** @return array{voucher_id:int,code:string}|null */
    public function verifyVoucher(int $clientId, string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }
        $payload = base64_decode(strtr($parts[0], '-_', '+/'), true);
        if ($payload === false || !preg_match('/^(\d+)\|(.+)$/s', $payload, $m)) {
            return null;
        }
        if (!hash_equals($this->signature('v|' . $clientId . '|' . $payload), $parts[1])) {
            return null;
        }

        return ['voucher_id' => (int) $m[1], 'code' => trim($m[2])];
    }

    /**
     * PNG bytes. The store logo, when there is one, sits in the middle — error
     * correction is High (30%) so the covered modules still decode.
     */
    public function png(string $data, ?string $logoFile = null, string $label = '', int $size = 600): string
    {
        $builder = Builder::create()
            ->writer(new PngWriter())
            ->data($data)
            ->errorCorrectionLevel(ErrorCorrectionLevel::High)
            ->size($size)
            ->margin(24)
            ->roundBlockSizeMode(RoundBlockSizeMode::Margin);

        if ($logoFile !== null && is_file($logoFile)) {
            $builder->logoPath($logoFile)
                ->logoResizeToWidth((int) round($size * 130 / 600))
                ->logoPunchoutBackground(true);
        }
        if ($label !== '') {
            $builder->labelText($label)->labelFont(new OpenSans(20));
        }

        return $builder->build()->getString();
    }

    /**
     * Zip of PNGs, one per item, written to a temp file. Returns its path.
     *
     * @param array<int,array{filename:string,png:string}> $items
     */
    public function zip(array $items): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is not enabled on this server.');
        }
        $path = tempnam(sys_get_temp_dir(), 'qr');
        $zip  = new ZipArchive();
        if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the zip file.');
        }
        $used = [];
        foreach ($items as $item) {
            $name = $item['filename'];
            $n = 2;
            while (isset($used[strtolower($name)])) {
                $name = preg_replace('/\.png$/', '', $item['filename']) . '_' . $n++ . '.png';
            }
            $used[strtolower($name)] = true;
            $zip->addFromString($name, $item['png']);
        }
        $zip->close();

        return $path;
    }

    /** A filesystem-safe PNG name from a customer's code and name. */
    public static function filename(string $code, string $name): string
    {
        // POS codes are often just the name again ("Andy Quinos") — don't repeat it.
        $raw  = strcasecmp(trim($code), trim($name)) === 0 || trim($name) === '' ? $code : $code . '_' . $name;
        $base = trim(preg_replace('/[^A-Za-z0-9._-]+/', '-', $raw) ?? '', '-_.');

        return ($base !== '' ? substr($base, 0, 80) : 'customer') . '.png';
    }

    private function signature(string $message): string
    {
        return substr(self::b64url(hash_hmac('sha256', $message, $this->secret, true)), 0, 16);
    }

    private static function b64url(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
