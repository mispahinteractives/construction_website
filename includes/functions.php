<?php
/**
 * Shared helper functions.
 */

/** Read a config value using dot notation, e.g. config('company.name'). */
function config(string $key, $default = null)
{
    $value = $GLOBALS['__config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/** URL path of the site root, without trailing slash ('' when installed at the web root). */
function base_path(): string
{
    static $path = null;
    if ($path !== null) {
        return $path;
    }
    $configured = config('base_url');
    if ($configured) {
        $path = rtrim((string) parse_url($configured, PHP_URL_PATH), '/');
        return $path;
    }
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $root = realpath(ROOT_PATH) ?: ROOT_PATH;
    $path = ($docRoot && str_starts_with($root, $docRoot))
        ? str_replace('\\', '/', substr($root, strlen($docRoot)))
        : '';
    $path = rtrim($path, '/');
    return $path;
}

/** Absolute-path URL for a site path, e.g. url('projects.php'). */
function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

/** Fully qualified URL (for canonical / Open Graph tags). */
function absolute_url(string $path = ''): string
{
    $configured = config('base_url');
    if ($configured) {
        return rtrim($configured, '/') . '/' . ltrim($path, '/');
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return (is_https() ? 'https' : 'http') . '://' . $host . url($path);
}

/** Asset URL with cache-busting version. */
function asset(string $path): string
{
    $file = ROOT_PATH . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

/** Turn a stored image path/URL into something usable in src="". */
function img_src(?string $value): string
{
    if (!$value) {
        return url('assets/images/placeholder.svg');
    }
    if (preg_match('#^(https?:)?//#i', $value)) {
        return $value;
    }
    return url($value);
}

/** HTML-escape. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    $target = preg_match('#^(https?:)?//#', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $sent);
}

/* ---------- Flash messages ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

/** Keep submitted values across a redirect so forms can be re-filled. */
function old(string $key, $default = '')
{
    return $_SESSION['_old'][$key] ?? $default;
}

function set_old(array $data): void
{
    $_SESSION['_old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

/* ---------- Text helpers ---------- */

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            $text = $converted;
        }
    }
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim((string) $text, '-');
    return $text !== '' ? $text : 'item';
}

/** Slug that is unique within $table (ignoring the row $ignoreId). */
function unique_slug(string $table, string $title, ?int $ignoreId = null): string
{
    $allowed = ['projects', 'services', 'categories'];
    if (!in_array($table, $allowed, true)) {
        throw new InvalidArgumentException('Invalid table for slug.');
    }
    $base = slugify($title);
    $slug = $base;
    $i = 2;
    while (true) {
        $sql = "SELECT id FROM {$table} WHERE slug = ?" . ($ignoreId ? ' AND id <> ?' : '') . ' LIMIT 1';
        $params = $ignoreId ? [$slug, $ignoreId] : [$slug];
        if (!db_value($sql, $params)) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

function excerpt(?string $text, int $length = 140): string
{
    $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $text)));
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $length - 1), " ,.;:") . '…';
}

/** Paragraph-format plain text stored from a textarea. */
function nl2p(?string $text): string
{
    $paragraphs = preg_split('/\n\s*\n/', trim((string) $text));
    $out = '';
    foreach ($paragraphs as $p) {
        if (trim($p) !== '') {
            $out .= '<p>' . nl2br(e(trim($p))) . '</p>';
        }
    }
    return $out;
}

function status_label(string $status): string
{
    return $status === 'ongoing' ? 'Ongoing' : 'Completed';
}

function years_of_experience(): int
{
    return max(1, (int) date('Y') - (int) config('company.founded', 2003));
}

function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' h ago';
    if ($diff < 604800) return floor($diff / 86400) . ' d ago';
    return date('M j, Y', strtotime($datetime));
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/* ---------- Data access used by several pages ---------- */

function get_categories(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = db_all('SELECT * FROM categories ORDER BY sort_order, name');
    }
    return $cache;
}

function get_active_services(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = db_all('SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order, title');
    }
    return $cache;
}

/**
 * Published projects with category and cover image.
 * Options: featured (bool), limit (int), exclude (int), category_id (int)
 */
function get_projects(array $opts = []): array
{
    $where = ['p.is_published = 1'];
    $params = [];
    if (!empty($opts['featured'])) {
        $where[] = 'p.is_featured = 1';
    }
    if (!empty($opts['exclude'])) {
        $where[] = 'p.id <> ?';
        $params[] = (int) $opts['exclude'];
    }
    if (!empty($opts['category_id'])) {
        $where[] = 'p.category_id = ?';
        $params[] = (int) $opts['category_id'];
    }
    $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                COALESCE(ci.url, fi.url) AS cover_url,
                COALESCE(ci.thumb_url, fi.thumb_url) AS cover_thumb,
                (SELECT COUNT(*) FROM project_images x WHERE x.project_id = p.id) AS image_count
            FROM projects p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN project_images ci ON ci.id = p.cover_image_id
            LEFT JOIN project_images fi ON fi.id = (
                SELECT y.id FROM project_images y WHERE y.project_id = p.id
                ORDER BY (y.kind = \'gallery\') DESC, y.sort_order, y.id LIMIT 1)
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY p.is_featured DESC, p.sort_order, p.created_at DESC';
    if (!empty($opts['limit'])) {
        $sql .= ' LIMIT ' . (int) $opts['limit'];
    }
    return db_all($sql, $params);
}

function get_project_images(int $projectId, ?string $kind = null): array
{
    $sql = 'SELECT * FROM project_images WHERE project_id = ?';
    $params = [$projectId];
    if ($kind) {
        $sql .= ' AND kind = ?';
        $params[] = $kind;
    }
    return db_all($sql . ' ORDER BY sort_order, id', $params);
}

/** Remove a project's images from storage, then the project row (images cascade). */
function delete_project(int $id): void
{
    foreach (get_project_images($id) as $img) {
        Storage::delete($img['storage'], $img['file_key'], $img['thumb_url']);
    }
    db_exec('DELETE FROM projects WHERE id = ?', [$id]);
}

function delete_project_image(int $imageId): void
{
    $img = db_row('SELECT * FROM project_images WHERE id = ?', [$imageId]);
    if (!$img) {
        return;
    }
    Storage::delete($img['storage'], $img['file_key'], $img['thumb_url']);
    db_exec('UPDATE projects SET cover_image_id = NULL WHERE cover_image_id = ?', [$imageId]);
    db_exec('DELETE FROM project_images WHERE id = ?', [$imageId]);
    // Promote the next image to cover if the cover was removed.
    db_exec(
        "UPDATE projects SET cover_image_id = (SELECT id FROM project_images WHERE project_id = ? ORDER BY (kind = 'gallery') DESC, sort_order, id LIMIT 1)
         WHERE id = ? AND cover_image_id IS NULL",
        [$img['project_id'], $img['project_id']]
    );
}
