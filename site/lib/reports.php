<?php
/**
 * lib/reports.php — password-protected client reports at /reports/.
 *
 * Files live OUTSIDE the webroot and outside git (the repo is public), so
 * Apache can never serve one directly; every byte goes through this file.
 *
 *   ~/reports-content/<env>/
 *     _config/meta.json      title, description of /reports/
 *     <client>/
 *       _config/meta.json    name, logo (file in _config/), since (YYYY-MM-DD),
 *                            title, description, access_days, hidden
 *       _password.hash       password_hash() output; server only
 *       <report>.html        the report, one self-contained file
 *       <report>.json        title, description, date, status, updated,
 *                            prepared_for, prepared_by, hidden
 *
 * Everything shown comes from these files: add a folder and it appears. In a
 * page title, *word* renders in italics.
 *
 *   /reports/                    a card per client folder, open to anyone
 *   /reports/<client>/           client index: cards are visible, reports locked
 *   /reports/<client>/<report>/  one report (client password)
 *
 * One password opens all of a client's reports. A logged-in CMS user can open
 * everything without one.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/indexes.php'; // render_title_emphasis()

const REPORTS_MAX_FAILS   = 10;
const REPORTS_WINDOW_MINS = 15;

function reports_dir(): string
{
    global $CONFIG;
    return (string)($CONFIG['reports']['dir'] ?? dirname(__DIR__, 2) . '/reports-content/' . APP_ENV);
}

function reports_valid_slug(string $s): bool
{
    return preg_match('/^[a-z0-9][a-z0-9-]{0,99}$/D', $s) === 1;
}

function reports_read_json(string $file): array
{
    $data = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
    return is_array($data) ? $data : [];
}

/** Client settings with defaults, or null when the client doesn't exist. */
function reports_client(string $slug): ?array
{
    $dir = reports_dir() . '/' . $slug;
    if (!reports_valid_slug($slug) || !is_dir($dir)) {
        return null;
    }
    $m    = reports_read_json("$dir/_config/meta.json");
    $name = (string)($m['name'] ?? ucwords(str_replace('-', ' ', $slug)));
    return [
        'slug'        => $slug,
        'name'        => $name,
        'logo'        => reports_image("$dir/_config", (string)($m['logo'] ?? '')),
        'since'       => (string)($m['since'] ?? ''),
        'title'       => (string)($m['title'] ?? $name),
        'description' => (string)($m['description'] ?? ''),
        'access_days' => max(1, (int)($m['access_days'] ?? 30)),
        'hidden'      => !empty($m['hidden']),
    ];
}

/** @return array<int,array> clients shown on /reports/, by folder name */
function reports_clients(): array
{
    $dirs    = glob(reports_dir() . '/*', GLOB_ONLYDIR) ?: [];
    $clients = array_filter(array_map(static fn($d) => reports_client(basename($d)), $dirs));
    return array_values(array_filter($clients, static fn($c) => !$c['hidden']));
}

/** An image as a data: URI, since nothing in the folder has a URL. '' if missing. */
function reports_image(string $dir, string $name): string
{
    $types = ['svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp'];
    $file  = $dir . '/' . basename($name); // a name can't point outside _config/
    $type  = $types[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null;
    if ($type === null || !is_file($file)) {
        return '';
    }
    return "data:$type;base64," . base64_encode((string)file_get_contents($file));
}

/** Card data for one report (see partials/report-card.php), or null if missing. */
function reports_report(string $client, string $slug): ?array
{
    $base = reports_dir() . "/$client/$slug";
    if (!reports_valid_slug($slug) || !is_file("$base.html")) {
        return null;
    }
    $m     = reports_read_json("$base.json");
    $text  = static fn(string $key): string => is_scalar($m[$key] ?? null) ? trim((string)$m[$key]) : '';
    $month = DateTime::createFromFormat('!Y-m', $text('date'));
    // "Dec 24, 2026, 9:39 AM ET" → "Dec 24, 2026"
    $updated = (string)preg_replace('/,\s*\d{1,2}:\d{2}.*$/', '', $text('updated'));
    return [
        'slug'         => $slug,
        'url'          => "/reports/$client/$slug/",
        'title'        => $text('title') ?: ucwords(str_replace('-', ' ', $slug)),
        'description'  => $text('description'),
        'sort'         => $text('date'),
        'date'         => $month ? $month->format('M Y') : $text('date'),
        'draft'        => strtolower($text('status')) === 'draft',
        'prepared_for' => $text('prepared_for'),
        'prepared_by'  => $text('prepared_by'),
        'note'         => $updated !== '' ? "Last updated $updated" : '',
        'action'       => 'View report',
        'hidden'       => !empty($m['hidden']),
        'locked'       => false,
        'open'         => false,
        'error'        => '',
    ];
}

/** @return array<int,array> visible reports for a client, newest first */
function reports_list(string $client): array
{
    $out = [];
    foreach (glob(reports_dir() . "/$client/*.html") ?: [] as $file) {
        $report = reports_report($client, basename($file, '.html'));
        if ($report !== null && !$report['hidden']) {
            $out[] = $report;
        }
    }
    usort($out, static fn($a, $b) => strcmp($b['sort'], $a['sort']));
    return $out;
}

// ── Access ──────────────────────────────────────────────────────────

function reports_password_hash(string $client): string
{
    $file = reports_dir() . '/' . $client . '/_password.hash';
    return is_file($file) ? trim((string)file_get_contents($file)) : '';
}

/** Signed with the password hash, so changing the password revokes access. */
function reports_token(string $client, int $expires, string $hash): string
{
    return $expires . '.' . hash_hmac('sha256', "reports|$client|$expires", $hash);
}

function reports_has_access(string $client): bool
{
    $hash   = reports_password_hash($client);
    $cookie = $_COOKIE['amc_rpt_' . $client] ?? '';
    if ($hash !== '' && is_string($cookie)) {
        $expires = (int)strtok($cookie, '.');
        if ($expires > time() && hash_equals(reports_token($client, $expires, $hash), $cookie)) {
            return true;
        }
    }
    return reports_is_owner();
}

function reports_is_owner(): bool
{
    // Only touch the CMS session when the visitor already has one.
    return isset($_COOKIE[Auth::SESSION_NAME]) && Auth::current_user() !== null;
}

/** Without "Remember me", access ends with the browser session or after 12 hours. */
function reports_grant(array $client, bool $remember): void
{
    $expires = time() + ($remember ? $client['access_days'] * 86400 : 12 * 3600);
    setcookie(
        'amc_rpt_' . $client['slug'],
        reports_token($client['slug'], $expires, reports_password_hash($client['slug'])),
        [
            'expires'  => $remember ? $expires : 0,
            'path'     => '/reports/' . $client['slug'],
            'secure'   => APP_ENV !== 'local',
            'httponly' => true,
            'samesite' => 'Lax',
        ]
    );
}

/** Check a submitted password. Returns an error message, or '' on success. */
function reports_try_password(string $client, string $password): string
{
    $hash = reports_password_hash($client);
    if ($hash === '') {
        return 'These reports are not available yet.';
    }
    $ip   = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $mins = REPORTS_WINDOW_MINS;
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM report_access_attempts
          WHERE client = :c AND ip_address = :ip
            AND attempted_at > (NOW() - INTERVAL {$mins} MINUTE)"
    );
    $stmt->execute([':c' => $client, ':ip' => $ip]);
    if ((int)$stmt->fetchColumn() >= REPORTS_MAX_FAILS) {
        return "Too many attempts. Please try again in {$mins} minutes.";
    }
    if (password_verify($password, $hash)) {
        db()->exec('DELETE FROM report_access_attempts WHERE attempted_at < (NOW() - INTERVAL 7 DAY)');
        return '';
    }
    db()->prepare('INSERT INTO report_access_attempts (client, ip_address) VALUES (:c, :ip)')
        ->execute([':c' => $client, ':ip' => $ip]);
    return 'Incorrect password. Please try again.';
}

// ── Request handling ────────────────────────────────────────────────

/** Handle /reports, /reports/:client and /reports/:client/:report. Returns false for a 404. */
function handle_reports(string $clientSlug = '', string $reportSlug = ''): bool
{
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Cache-Control: private, no-store');

    if ($clientSlug === '') {
        $meta = reports_read_json(reports_dir() . '/_config/meta.json');
        reports_render('reports-clients', [
            'title'       => (string)($meta['title'] ?? 'Reports'),
            'description' => (string)($meta['description'] ?? ''),
            'clients'     => reports_clients(),
        ]);
        return true;
    }

    $client = reports_client($clientSlug);
    if ($client === null) {
        return false;
    }
    $unlocked = reports_has_access($clientSlug);

    if ($reportSlug === '') {
        $cards = array_map(
            static fn(array $r): array => ['locked' => !$unlocked] + $r,
            reports_list($clientSlug)
        );
        reports_render('reports-index', ['client' => $client, 'cards' => $cards]);
        return true;
    }

    $report = reports_report($clientSlug, $reportSlug);
    if ($report === null) {
        return false;
    }

    $error = '';
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $posted = $_POST['password'] ?? '';
        $error  = reports_try_password($clientSlug, is_string($posted) ? $posted : '');
        if ($error === '') {
            reports_grant($client, !empty($_POST['remember']));
        }
        if (str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => $error === '', 'error' => $error]);
            return true;
        }
        if ($error === '') {
            header('Location: ' . $report['url'], true, 303);
            return true;
        }
    }

    if (!$unlocked) {
        $card = ['locked' => true, 'open' => true, 'error' => $error] + $report;
        reports_render('reports-index', ['client' => $client, 'cards' => [$card]]);
        return true;
    }
    header('Content-Type: text/html; charset=utf-8');
    readfile(reports_dir() . "/$clientSlug/$reportSlug.html");
    return true;
}

function reports_render(string $template, array $ctx): void
{
    if (!defined('TEMPLATE_OK')) {
        define('TEMPLATE_OK', true);
    }
    header('Content-Type: text/html; charset=utf-8');
    $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    require dirname(__DIR__) . "/templates/$template.php";
}
