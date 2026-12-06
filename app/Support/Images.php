<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Stores an uploaded image under public/uploads/<dir>/, re-encoded with GD:
 * the longest edge is capped (config pointmember.image_max_px) and anything
 * that isn't image data is dropped. PNG/WebP keep transparency; the rest
 * become JPEG. Returns the path relative to public/ (what the DB stores).
 */
class Images
{
    /**
     * A store's own app icon: must be square and at least 512 px (checked by
     * the controller). Saved as an opaque PNG of at most 1024 px; transparent
     * parts are filled with white, as phones would show them black otherwise.
     *
     * @return array{0:string,1:bool} relative path, and whether it had transparency
     */
    public static function storeAppIcon(UploadedFile $file, string $prefix): array
    {
        $src = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($src === false) {
            throw new RuntimeException('The file is not a readable image.');
        }
        [$w, $h] = [imagesx($src), imagesy($src)];
        $transparent = false;
        if (!imageistruecolor($src)) {
            imagepalettetotruecolor($src);
        }
        $step = max(1, (int) floor(min($w, $h) / 64));
        for ($y = 0; $y < $h && !$transparent; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                if (((imagecolorat($src, $x, $y) >> 24) & 0x7F) > 8) {
                    $transparent = true;
                    break;
                }
            }
        }
        $size = min(1024, $w, $h);
        $dst = imagecreatetruecolor($size, $size);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagealphablending($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $size, $size, $w, $h);

        $folder = public_path('uploads/appicons');
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }
        $slugPrefix = trim((string) preg_replace('/[^a-z0-9-]+/', '-', strtolower($prefix)), '-') ?: 'icon';
        $rel = 'uploads/appicons/' . $slugPrefix . '-' . bin2hex(random_bytes(5)) . '.png';
        $ok = imagepng($dst, public_path($rel), 7);
        imagedestroy($src);
        imagedestroy($dst);
        if (!$ok) {
            throw new RuntimeException('Could not save the image.');
        }

        return [$rel, $transparent];
    }

    public static function store(UploadedFile $file, string $dir, string $prefix, ?int $maxPx = null): string
    {
        $maxPx ??= (int) config('pointmember.image_max_px');
        $bytes = (string) file_get_contents($file->getRealPath());
        $info  = @getimagesizefromstring($bytes);
        $src   = $info === false ? false : @imagecreatefromstring($bytes);
        if ($src === false) {
            throw new RuntimeException('The file is not a readable image.');
        }

        [$w, $h] = [imagesx($src), imagesy($src)];
        $scale = min(1, $maxPx / max($w, $h));
        [$nw, $nh] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];

        $keepAlpha = in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true);
        $dst = imagecreatetruecolor($nw, $nh);
        if ($keepAlpha) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        } else {
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $ext = $info[2] === IMAGETYPE_WEBP ? 'webp' : ($keepAlpha ? 'png' : 'jpg');
        $folder = public_path('uploads/' . $dir);
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }
        $slugPrefix = trim((string) preg_replace('/[^a-z0-9-]+/', '-', strtolower($prefix)), '-') ?: 'img';
        $rel = 'uploads/' . $dir . '/' . $slugPrefix . '-' . bin2hex(random_bytes(5)) . '.' . $ext;

        $ok = match ($ext) {
            'webp'  => imagewebp($dst, public_path($rel), 85),
            'png'   => imagepng($dst, public_path($rel), 7),
            default => imagejpeg($dst, public_path($rel), 85),
        };
        imagedestroy($src);
        imagedestroy($dst);
        if (!$ok) {
            throw new RuntimeException('Could not save the image.');
        }

        return $rel;
    }

    /** Delete a file this app stored under public/uploads/<dir>/. */
    public static function delete(?string $rel, string $dir): void
    {
        if ($rel !== null && $rel !== '' && str_starts_with($rel, 'uploads/' . $dir . '/') && !str_contains($rel, '..')) {
            @unlink(public_path($rel));
        }
    }

    /**
     * A square PNG app icon from the store logo (or the store initial on the
     * theme colour), cached under public/uploads/icons/.
     */
    public static function appIcon(?string $logoRel, string $initial, string $hexBg, int $size, string $cacheKey, ?string $customRel = null): string
    {
        $rel = 'uploads/icons/' . $cacheKey . '-' . $size . '.png';
        if (is_file(public_path($rel))) {
            return $rel;
        }
        if (!is_dir(public_path('uploads/icons'))) {
            mkdir(public_path('uploads/icons'), 0755, true);
        }
        $img = imagecreatetruecolor($size, $size);
        $custom = $customRel !== null && $customRel !== '' && is_file(public_path($customRel))
            ? @imagecreatefromstring((string) file_get_contents(public_path($customRel))) : false;
        if ($custom !== false) {
            // The store's own icon: already square and opaque (see storeAppIcon), used full-bleed.
            imagecopyresampled($img, $custom, 0, 0, 0, 0, $size, $size, imagesx($custom), imagesy($custom));
            imagedestroy($custom);
            imagepng($img, public_path($rel));
            imagedestroy($img);

            return $rel;
        }
        $logo = $logoRel !== null && $logoRel !== '' && is_file(public_path($logoRel))
            ? @imagecreatefromstring((string) file_get_contents(public_path($logoRel))) : false;

        if ($logo !== false) {
            imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
            // Maskable icons keep their content inside the middle ~80%.
            $box = (int) round($size * 0.72);
            [$lw, $lh] = [imagesx($logo), imagesy($logo)];
            $s = min($box / $lw, $box / $lh);
            [$nw, $nh] = [(int) round($lw * $s), (int) round($lh * $s)];
            imagecopyresampled($img, $logo, (int) (($size - $nw) / 2), (int) (($size - $nh) / 2), 0, 0, $nw, $nh, $lw, $lh);
            imagedestroy($logo);
        } else {
            [$r, $g, $b] = sscanf($hexBg, '#%02x%02x%02x');
            imagefill($img, 0, 0, imagecolorallocate($img, $r, $g, $b));
            $font = base_path('vendor/endroid/qr-code/assets/open_sans.ttf');
            if (is_file($font) && function_exists('imagettftext')) {
                $fs = $size * 0.42;
                $bbox = imagettfbbox($fs, 0, $font, $initial);
                $tw = $bbox[2] - $bbox[0];
                $th = $bbox[1] - $bbox[7];
                imagettftext($img, $fs, 0, (int) (($size - $tw) / 2 - $bbox[0]), (int) (($size + $th) / 2 - $bbox[1]),
                    imagecolorallocate($img, 255, 255, 255), $font, $initial);
            }
        }
        imagepng($img, public_path($rel));
        imagedestroy($img);

        return $rel;
    }
}
