<?php
/**
 * Image storage with automatic optimization.
 *
 * Every upload is validated, re-encoded with GD (which strips EXIF data and any
 * embedded payloads), auto-rotated, resized to a large and a thumbnail size and
 * then saved by the configured driver:
 *
 *   local       files under /uploads on this server
 *   cloudinary  Cloudinary cloud storage + CDN (signed REST API, no SDK needed)
 *   static      bundled sample images in /assets (never deleted)
 */
final class Storage
{
    /** @return string 'local' | 'cloudinary' */
    public static function driver(): string
    {
        return config('storage.driver') === 'cloudinary' ? 'cloudinary' : 'local';
    }

    /** Mime types accepted for upload (depends on what this GD build can read). */
    public static function allowedMimes(): array
    {
        $mimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
        if (function_exists('imagecreatefromwebp') && (gd_info()['WebP Support'] ?? false)) {
            $mimes['image/webp'] = 'webp';
        }
        return $mimes;
    }

    /**
     * Turn $_FILES['field'] (single or multiple) into a list of file arrays,
     * skipping empty slots.
     */
    public static function normalizeFiles(?array $field): array
    {
        if (!$field || !isset($field['name'])) {
            return [];
        }
        $files = [];
        if (is_array($field['name'])) {
            foreach ($field['name'] as $i => $name) {
                $files[] = [
                    'name'     => $name,
                    'type'     => $field['type'][$i] ?? '',
                    'tmp_name' => $field['tmp_name'][$i] ?? '',
                    'error'    => $field['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $field['size'][$i] ?? 0,
                ];
            }
        } else {
            $files[] = $field;
        }
        return array_values(array_filter($files, fn ($f) => (int) $f['error'] !== UPLOAD_ERR_NO_FILE));
    }

    /**
     * Validate, optimize and store an uploaded image.
     *
     * @return array{storage:string,file_key:string,url:string,thumb_url:string,width:int,height:int}
     * @throws RuntimeException with a message safe to show to the admin.
     */
    public static function store(array $file, string $folder = 'projects'): array
    {
        $name = $file['name'] ?? 'image';
        self::validate($file);

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $maxW = (int) config('uploads.max_width', 1920);
        $thumbW = (int) config('uploads.thumb_width', 720);
        $quality = (int) config('uploads.quality', 82);

        @ini_set('memory_limit', '512M');
        $image = self::load($file['tmp_name'], $mime);
        if (!$image) {
            throw new RuntimeException("“{$name}” could not be read as an image.");
        }
        $image = self::autoOrient($image, $file['tmp_name'], $mime);

        $ext = self::outputExtension();
        $large = self::resizeToFile($image, $maxW, $quality, $ext);
        $thumb = self::resizeToFile($image, $thumbW, max(60, $quality - 8), $ext);
        imagedestroy($image);

        $folder = preg_replace('/[^a-z0-9_-]/i', '', $folder) ?: 'misc';

        try {
            return self::driver() === 'cloudinary'
                ? self::storeCloudinary($large, $folder)
                : self::storeLocal($large, $thumb, $folder, $ext);
        } finally {
            @unlink($large['path']);
            @unlink($thumb['path']);
        }
    }

    /** Delete a stored image. Failures are logged, never fatal. */
    public static function delete(?string $storage, ?string $key, ?string $thumbUrl = null): void
    {
        try {
            if ($storage === 'local') {
                self::deleteLocalFile($key);
                self::deleteLocalFile($thumbUrl);
            } elseif ($storage === 'cloudinary' && $key) {
                self::cloudinaryRequest('image/destroy', ['public_id' => $key, 'invalidate' => 'true']);
            }
            // 'static' (bundled samples) and 'external' are never deleted.
        } catch (Throwable $e) {
            error_log('Storage delete failed: ' . $e->getMessage());
        }
    }

    /* ------------------------------------------------------------------ */

    private static function validate(array $file): void
    {
        $name = $file['name'] ?? 'image';
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            $messages = [
                UPLOAD_ERR_INI_SIZE   => 'is larger than the server allows',
                UPLOAD_ERR_FORM_SIZE  => 'is too large',
                UPLOAD_ERR_PARTIAL    => 'was only partially uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'could not be saved (missing temp folder)',
                UPLOAD_ERR_CANT_WRITE => 'could not be written to disk',
            ];
            throw new RuntimeException("“{$name}” " . ($messages[$error] ?? 'failed to upload') . '.');
        }
        if (!is_uploaded_file($file['tmp_name']) && PHP_SAPI !== 'cli') {
            throw new RuntimeException("“{$name}” is not a valid upload.");
        }
        $maxBytes = (int) config('uploads.max_mb', 15) * 1024 * 1024;
        if ($file['size'] > $maxBytes) {
            throw new RuntimeException("“{$name}” is larger than " . config('uploads.max_mb', 15) . ' MB.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::allowedMimes()[$mime])) {
            $allowed = strtoupper(implode(', ', array_unique(self::allowedMimes())));
            throw new RuntimeException("“{$name}” is not a supported image ({$allowed} only).");
        }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || $info[0] < 1 || $info[1] < 1) {
            throw new RuntimeException("“{$name}” is not a valid image.");
        }
        if ($info[0] * $info[1] > 50_000_000) {
            throw new RuntimeException("“{$name}” has too many pixels (max 50 megapixels).");
        }
    }

    private static function load(string $path, string $mime)
    {
        return match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png'  => @imagecreatefrompng($path),
            'image/gif'  => @imagecreatefromgif($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default      => false,
        };
    }

    private static function autoOrient($image, string $path, string $mime)
    {
        if ($mime !== 'image/jpeg' || !function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($path);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle !== 0) {
            $rotated = imagerotate($image, $angle, 0);
            if ($rotated) {
                imagedestroy($image);
                return $rotated;
            }
        }
        return $image;
    }

    private static function outputExtension(): string
    {
        return (function_exists('imagewebp') && (gd_info()['WebP Support'] ?? false)) ? 'webp' : 'jpg';
    }

    /** @return array{path:string,width:int,height:int} */
    private static function resizeToFile($src, int $maxWidth, int $quality, string $ext): array
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        $w = min($maxWidth, $sw);
        $h = (int) max(1, round($sh * $w / $sw));

        $dst = imagecreatetruecolor($w, $h);
        // Flatten transparency onto white (output formats are photographic).
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $sw, $sh);

        $tmp = tempnam(sys_get_temp_dir(), 'img');
        if ($ext === 'webp') {
            imagewebp($dst, $tmp, $quality);
        } else {
            imageinterlace($dst, true); // progressive JPEG
            imagejpeg($dst, $tmp, $quality);
        }
        imagedestroy($dst);
        return ['path' => $tmp, 'width' => $w, 'height' => $h];
    }

    private static function storeLocal(array $large, array $thumb, string $folder, string $ext): array
    {
        $baseDir = trim((string) config('storage.local.dir', 'uploads'), '/');
        $relDir = $baseDir . '/' . $folder . '/' . date('Y/m');
        $absDir = ROOT_PATH . '/' . $relDir;
        if (!is_dir($absDir) && !mkdir($absDir, 0755, true) && !is_dir($absDir)) {
            throw new RuntimeException('The uploads folder is not writable. Check permissions on /' . $baseDir . '.');
        }
        $name = date('d') . '-' . bin2hex(random_bytes(8));
        $mainRel = "{$relDir}/{$name}.{$ext}";
        $thumbRel = "{$relDir}/{$name}-thumb.{$ext}";
        if (!copy($large['path'], ROOT_PATH . '/' . $mainRel) || !copy($thumb['path'], ROOT_PATH . '/' . $thumbRel)) {
            throw new RuntimeException('Could not save the image to the uploads folder.');
        }
        @chmod(ROOT_PATH . '/' . $mainRel, 0644);
        @chmod(ROOT_PATH . '/' . $thumbRel, 0644);
        return [
            'storage'   => 'local',
            'file_key'  => $mainRel,
            'url'       => $mainRel,
            'thumb_url' => $thumbRel,
            'width'     => $large['width'],
            'height'    => $large['height'],
        ];
    }

    private static function deleteLocalFile(?string $relative): void
    {
        if (!$relative || preg_match('#^(https?:)?//#', $relative)) {
            return;
        }
        $uploads = realpath(ROOT_PATH . '/' . trim((string) config('storage.local.dir', 'uploads'), '/'));
        $file = realpath(ROOT_PATH . '/' . ltrim($relative, '/'));
        // Only ever delete files that live inside the uploads folder.
        if ($uploads && $file && str_starts_with($file, $uploads . DIRECTORY_SEPARATOR) && is_file($file)) {
            unlink($file);
        }
    }

    /* ---------- Cloudinary ---------- */

    private static function cloudinaryCredentials(): array
    {
        $c = config('storage.cloudinary', []);
        if (!empty($c['url']) && preg_match('#^cloudinary://([^:]+):([^@]+)@(.+)$#', $c['url'], $m)) {
            $c['api_key'] = $m[1];
            $c['api_secret'] = $m[2];
            $c['cloud_name'] = $m[3];
        }
        if (empty($c['cloud_name']) || empty($c['api_key']) || empty($c['api_secret'])) {
            throw new RuntimeException('Cloudinary storage is enabled but its credentials are missing.');
        }
        return $c;
    }

    private static function storeCloudinary(array $large, string $folder): array
    {
        $c = self::cloudinaryCredentials();
        $res = self::cloudinaryRequest('image/upload', [
            'folder' => trim(($c['folder'] ?? '') . '/' . $folder, '/'),
            'file'   => new CURLFile($large['path']),
        ]);
        if (empty($res['secure_url']) || empty($res['public_id'])) {
            throw new RuntimeException('Cloud upload failed: ' . ($res['error']['message'] ?? 'unknown error'));
        }
        $thumbW = (int) config('uploads.thumb_width', 720);
        $url = str_replace('/upload/', '/upload/f_auto,q_auto/', $res['secure_url']);
        $thumb = str_replace('/upload/', "/upload/c_limit,w_{$thumbW},f_auto,q_auto/", $res['secure_url']);
        return [
            'storage'   => 'cloudinary',
            'file_key'  => $res['public_id'],
            'url'       => $url,
            'thumb_url' => $thumb,
            'width'     => (int) ($res['width'] ?? $large['width']),
            'height'    => (int) ($res['height'] ?? $large['height']),
        ];
    }

    private static function cloudinaryRequest(string $endpoint, array $params): array
    {
        $c = self::cloudinaryCredentials();
        $params['timestamp'] = time();

        // Signature: all params except file/api_key, sorted, joined as k=v&k=v, + secret, sha1.
        $sign = array_filter($params, fn ($v, $k) => !in_array($k, ['file', 'api_key'], true), ARRAY_FILTER_USE_BOTH);
        ksort($sign);
        $pairs = [];
        foreach ($sign as $k => $v) {
            $pairs[] = $k . '=' . $v;
        }
        $params['signature'] = sha1(implode('&', $pairs) . $c['api_secret']);
        $params['api_key'] = $c['api_key'];

        $ch = curl_init('https://api.cloudinary.com/v1_1/' . rawurlencode($c['cloud_name']) . '/' . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $params,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 60,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            throw new RuntimeException('Could not reach cloud storage: ' . $err);
        }
        return json_decode((string) $body, true) ?: [];
    }
}
