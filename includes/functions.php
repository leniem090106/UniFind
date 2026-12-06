<?php
/** UniFind - functions.php: các hàm dùng chung cho mọi trang. */
declare(strict_types=1);

// =========================== CSDL ===========================
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $sqlite = getenv('UNIFIND_TEST_SQLITE'); // chỉ dùng khi kiểm thử tự động, bỏ qua khi chạy bình thường
            if ($sqlite) {
                $pdo = new PDO('sqlite:' . $sqlite);
                $pdo->exec('PRAGMA foreign_keys = ON');
            } else {
                $dsn = 'mysql:host=' . cfg('db_host') . ';dbname=' . cfg('db_name') . ';charset=utf8mb4';
                $pdo = new PDO($dsn, (string) cfg('db_user'), (string) cfg('db_pass'));
            }
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        } catch (PDOException $ex) {
            http_response_code(500);
            error_log('DB: ' . $ex->getMessage());
            exit(cfg('debug')
                ? 'Không kết nối được CSDL: ' . e($ex->getMessage()) . '<br>Hãy bật MySQL trong XAMPP, import database/unifind.sql và kiểm tra config/config.php.'
                : 'Hệ thống đang bảo trì, vui lòng quay lại sau.');
        }
    }
    return $pdo;
}

/** Chạy câu lệnh có tham số (prepared statement) và trả về statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function q_all(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function q_one(string $sql, array $params = []): ?array { $r = q($sql, $params)->fetch(); return $r === false ? null : $r; }
function q_val(string $sql, array $params = []): mixed { $r = q($sql, $params)->fetchColumn(); return $r === false ? null : $r; }

// =========================== Hiển thị & đường dẫn ===========================
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    static $b = null;
    if ($b === null) {
        $doc = rtrim(str_replace('\\', '/', (string) realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''))), '/');
        $root = str_replace('\\', '/', (string) realpath(UF_ROOT));
        $b = ($doc !== '' && str_starts_with($root, $doc)) ? substr($root, strlen($doc)) : '';
    }
    return $b;
}
function url(string $path = ''): string { return base_path() . '/' . ltrim($path, '/'); }
function asset(string $path): string
{
    $f = UF_ROOT . '/assets/' . $path;
    return url('assets/' . $path) . (is_file($f) ? '?v=' . filemtime($f) : '');
}
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}
function icon(string $name, string $class = ''): string
{
    return '<svg class="icon ' . e($class) . '" aria-hidden="true" focusable="false"><use href="#i-' . e($name) . '"/></svg>';
}
function img_url(?string $path): string { return $path ? url($path) : ''; }

function time_ago(string $datetime): string
{
    $diff = time() - (int) strtotime($datetime);
    if ($diff < 60) return 'Vừa xong';
    if ($diff < 3600) return floor($diff / 60) . ' phút trước';
    if ($diff < 86400) return floor($diff / 3600) . ' giờ trước';
    if ($diff < 86400 * 30) return floor($diff / 86400) . ' ngày trước';
    return date('d/m/Y', (int) strtotime($datetime));
}
function fmt_date(string $d): string { return date('d/m/Y', (int) strtotime($d)); }

// =========================== Thông báo nhanh (flash) ===========================
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function render_flashes(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $ic = $f['type'] === 'success' ? 'check' : 'alert';
        $html .= '<div class="alert alert--' . e($f['type']) . '" role="status">' . icon($ic) . '<span>' . e($f['msg']) . '</span></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

// =========================== CSRF ===========================
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
/** Mọi form POST gọi hàm này đầu tiên. */
function csrf_check(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        abort(419);
    }
}
function is_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function post_str(string $key, int $max = 255): string
{
    $v = trim((string) ($_POST[$key] ?? ''));
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $v) ?? '';
    return mb_substr($v, 0, $max);
}
function get_str(string $key, int $max = 100): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

// =========================== Lỗi ===========================
function abort(int $code): never
{
    $msgs = [403 => 'Bạn không có quyền truy cập trang này.', 404 => 'Không tìm thấy trang bạn cần.',
             419 => 'Phiên làm việc đã hết hạn, hãy tải lại trang và thử lại.', 500 => 'Đã xảy ra lỗi hệ thống.'];
    http_response_code($code);
    while (ob_get_level() > 0) { ob_end_clean(); }
    $title = 'Lỗi ' . $code;
    $styles = ['login'];
    $message = $msgs[$code] ?? $msgs[500];
    require __DIR__ . '/error_page.php';
    exit;
}

// =========================== Đăng nhập / phân quyền ===========================
/** Người dùng đang đăng nhập (đọc lại từ CSDL mỗi lần để bị khóa là mất quyền ngay). */
function current_user(): ?array
{
    static $loaded = false, $user = null;
    if (!$loaded) {
        $loaded = true;
        if (!empty($_SESSION['uid'])) {
            $user = q_one('SELECT * FROM users WHERE id = ?', [(int) $_SESSION['uid']]);
            if ($user === null || $user['status'] !== 'active') {
                $user = null;
                unset($_SESSION['uid']);
            }
        }
    }
    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $user['id'];
    unset($_SESSION['csrf']);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_login(): array
{
    $u = current_user();
    if ($u === null) {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
            $base = base_path();
            $_SESSION['intended'] = ($base !== '' && str_starts_with($uri, $base)) ? substr($uri, strlen($base)) : $uri;
        }
        flash('info', 'Bạn cần đăng nhập để tiếp tục.');
        redirect('auth/login.php');
    }
    return $u;
}

/** Trang quản trị: người không phải quản trị nhận đúng trang 404 như đường dẫn không tồn tại (không lộ có trang quản trị). */
function require_admin(): array
{
    $u = current_user();
    if ($u === null || $u['role'] !== 'admin') {
        abort(404);
    }
    return $u;
}

/** Chỉ cho phép quay lại đường dẫn nội bộ dạng "user/xxx.php?a=b" (chống chuyển hướng sang web lạ). */
function safe_return(string $p): ?string
{
    return preg_match('#^/?[a-z0-9_\-/]+\.php(\?[A-Za-z0-9_=&%\-]*)?$#i', $p) ? ltrim($p, '/') : null;
}

// =========================== Kiểm tra mật khẩu ===========================
function password_problem(string $pw): ?string
{
    if (strlen($pw) < 8 || strlen($pw) > 64) return 'Mật khẩu cần từ 8 đến 64 ký tự.';
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) return 'Mật khẩu phải có cả chữ và số.';
    return null;
}

// =========================== Tải ảnh lên ===========================
/** @return array{0:?string,1:?string} [đường dẫn lưu (uploads/xxx.jpg) hoặc null, thông báo lỗi hoặc null] */
function save_upload(array $f): array
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Tải ảnh lên không thành công, hãy thử lại.'];
    $maxMb = (int) cfg('max_upload_mb', 3);
    if ($f['size'] > $maxMb * 1048576) return [null, "Ảnh quá lớn (tối đa {$maxMb}MB)."];
    if (!is_uploaded_file($f['tmp_name'])) return [null, 'Tệp tải lên không hợp lệ.'];

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || @getimagesize($f['tmp_name']) === false) {
        return [null, 'Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.'];
    }
    $name = 'uploads/' . bin2hex(random_bytes(16)) . '.jpg';
    $dest = UF_ROOT . '/' . $name;

    // Vẽ lại ảnh bằng GD: loại bỏ mã độc/EXIF ẩn trong tệp và thu nhỏ ảnh quá to
    if (function_exists('imagecreatefromstring')) {
        $im = @imagecreatefromstring((string) file_get_contents($f['tmp_name']));
        if ($im === false) return [null, 'Không đọc được ảnh này.'];
        $w = imagesx($im); $h = imagesy($im); $max = 1600;
        if (max($w, $h) > $max) {
            $r = $max / max($w, $h);
            $im2 = imagescale($im, (int) round($w * $r), (int) round($h * $r));
            if ($im2 !== false) $im = $im2;
        }
        $bg = imagecreatetruecolor(imagesx($im), imagesy($im));
        imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
        imagecopy($bg, $im, 0, 0, 0, 0, imagesx($im), imagesy($im));
        $ok = imagejpeg($bg, $dest, 85);
    } else {
        $ok = move_uploaded_file($f['tmp_name'], $dest);
    }
    return $ok ? [$name, null] : [null, 'Không lưu được ảnh, kiểm tra quyền ghi thư mục uploads.'];
}

/** Lưu nhiều ảnh từ một ô <input type="file" name="x[]" multiple>. Trả về [danh sách đường dẫn, lỗi]. */
function save_uploads(array $files, int $max = 3): array
{
    $list = [];
    $names = $files['name'] ?? [];
    if (!is_array($names)) { return [[], null]; }
    foreach (array_keys($names) as $i) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { continue; }
        $list[] = ['name' => $files['name'][$i], 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i],
                   'error' => $files['error'][$i], 'size' => $files['size'][$i]];
    }
    if (count($list) > $max) { return [[], "Chỉ được gửi tối đa {$max} ảnh."]; }
    $saved = [];
    foreach ($list as $f) {
        [$path, $err] = save_upload($f);
        if ($err !== null) {
            foreach ($saved as $s) { delete_upload($s); }
            return [[], $err];
        }
        if ($path !== null) { $saved[] = $path; }
    }
    return [$saved, null];
}

/** Xóa tệp ảnh của mọi yêu cầu thuộc một tin (gọi trước khi xóa tin). */
function delete_claim_images(int $postId): void
{
    foreach (q_all('SELECT ci.image FROM claim_images ci JOIN claims c ON c.id = ci.claim_id WHERE c.post_id = ?', [$postId]) as $r) {
        delete_upload($r['image']);
    }
}

function delete_upload(?string $path): void
{
    if ($path && preg_match('#^uploads/[a-f0-9]{32}\.jpg$#', $path) && is_file(UF_ROOT . '/' . $path)) {
        @unlink(UF_ROOT . '/' . $path);
    }
}

// =========================== Thành phần giao diện dùng lại ===========================
/** Thẻ một tin đăng (dùng ở trang chủ và trang tìm đồ). */
function post_card(array $p): string
{
    $lost = $p['type'] === 'lost';
    $media = $p['image']
        ? '<img src="' . e(img_url($p['image'])) . '" alt="' . e($p['title']) . '" loading="lazy">'
        : '<span class="item__ph">' . icon('image') . '</span>';
    return '<li><a class="item" href="' . e(url('user/detail.php?id=' . (int) $p['id'])) . '">'
        . '<span class="item__media">' . $media
        . '<span class="badge badge--' . ($lost ? 'lost' : 'found') . '">' . ($lost ? 'Mất đồ' : 'Nhặt được') . '</span>'
        . ($p['status'] !== 'open' ? '<span class="badge badge--done">' . ($p['status'] === 'returned' ? 'Đã trao trả' : 'Đã đóng') . '</span>' : '')
        . '</span><span class="item__body"><span class="item__title">' . e($p['title']) . '</span>'
        . '<span class="item__meta">' . icon('pin') . e($p['location_name']) . '</span>'
        . '<span class="item__meta">' . icon('clock') . e(time_ago($p['created_at'])) . '</span>'
        . '</span></a></li>';
}

/** Số yêu cầu nhận đồ đang chờ người dùng xử lý (hiện ở chuông thông báo). */
function pending_claims_for(int $userId): int
{
    return (int) q_val("SELECT COUNT(*) FROM claims c JOIN posts p ON p.id = c.post_id WHERE p.user_id = ? AND c.status = 'pending'", [$userId]);
}

/** Thanh phân trang đơn giản. */
function pagination(int $total, int $page, int $per, string $baseQuery): string
{
    $pages = (int) ceil($total / $per);
    if ($pages <= 1) return '';
    $html = '<nav class="pager" aria-label="Phân trang">';
    for ($i = 1; $i <= $pages; $i++) {
        if ($i === $page) {
            $html .= '<span class="pager__cur" aria-current="page">' . $i . '</span>';
        } elseif ($i <= 2 || $i > $pages - 2 || abs($i - $page) <= 1) {
            $html .= '<a href="?' . e($baseQuery . ($baseQuery ? '&' : '') . 'page=' . $i) . '">' . $i . '</a>';
        } elseif (!str_ends_with($html, '<span>…</span>')) {
            $html .= '<span>…</span>';
        }
    }
    return $html . '</nav>';
}
