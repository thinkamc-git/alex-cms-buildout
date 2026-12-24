<?php
/**
 * lib/reports.php — password-protected client reports at /reports/.
 *
 * Files live OUTSIDE the webroot and outside git (the repo is public), so
 * Apache can never serve one directly; every byte goes through this file.
 *
 *   ~/reports-content/<env>/<client>/
 *     _client.json      name, heading, message, button, access_days
 *     _password.hash    password_hash() output; server only
 *     <report>.html     the report, one self-contained file
 *     <report>.json     title, description, date, tags, hidden
 *
 *   /reports/                    all clients (CMS login)
 *   /reports/<client>/           client index (client password)
 *   /reports/<client>/<report>/  one report (same password)
 *
 * A logged-in CMS user can open everything without a client password.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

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
    if (!reports_valid_slug($slug) || !is_dir(reports_dir() . '/' . $slug)) {
        return null;
    }
    $c = reports_read_json(reports_dir() . '/' . $slug . '/_client.json');
    return [
        'slug'        => $slug,
        'name'        => (string)($c['name'] ?? ucwords(str_replace('-', ' ', $slug))),
        'heading'     => (string)($c['heading'] ?? 'Reports'),
        'message'     => (string)($c['message'] ?? 'Enter the password to continue.'),
        'button'      => (string)($c['button'] ?? 'Continue'),
        'access_days' => max(1, (int)($c['access_days'] ?? 30)),
    ];
}

/** @return array<int,array> every client, by folder name */
function reports_clients(): array
{
    $dirs = glob(reports_dir() . '/*', GLOB_ONLYDIR) ?: [];
    return array_values(array_filter(array_map(static fn($d) => reports_client(basename($d)), $dirs)));
}

/** @return array<int,array> visible reports for a client, newest first */
function reports_list(string $client): array
{
    $out = [];
    foreach (glob(reports_dir() . '/' . $client . '/*.html') ?: [] as $file) {
        $slug = basename($file, '.html');
        $meta = reports_read_json(substr($file, 0, -5) . '.json');
        if (!reports_valid_slug($slug) || !empty($meta['hidden'])) {
            continue;
        }
        $out[] = [
            'slug'        => $slug,
            'url'         => "/reports/$client/$slug/",
            'title'       => (string)($meta['title'] ?? ucwords(str_replace('-', ' ', $slug))),
            'description' => (string)($meta['description'] ?? ''),
            'date'        => (string)($meta['date'] ?? ''),
            'tags'        => array_values(array_filter((array)($meta['tags'] ?? []), 'is_string')),
        ];
    }
    usort($out, static fn($a, $b) => strcmp($b['date'], $a['date']));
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

function reports_grant(array $client): void
{
    $expires = time() + $client['access_days'] * 86400;
    setcookie(
        'amc_rpt_' . $client['slug'],
        reports_token($client['slug'], $expires, reports_password_hash($client['slug'])),
        [
            'expires'  => $expires,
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
    return 'That password is not right. Please try again.';
}

// ── Request handling ────────────────────────────────────────────────

/** Handle /reports, /reports/:client and /reports/:client/:report. Returns false for a 404. */
function handle_reports(string $clientSlug = '', string $report = ''): bool
{
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Cache-Control: private, no-store');

    if ($clientSlug === '') {
        Auth::require_login();
        reports_render('reports-index', ['client' => null, 'clients' => reports_clients()]);
        return true;
    }

    $client = reports_client($clientSlug);
    if ($client === null || ($report !== '' && !reports_valid_slug($report))) {
        return false;
    }
    $self = "/reports/$clientSlug/" . ($report !== '' ? "$report/" : '');

    if (!reports_has_access($clientSlug)) {
        $error = '';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $posted = $_POST['password'] ?? '';
            $error  = reports_try_password($clientSlug, is_string($posted) ? $posted : '');
            if ($error === '') {
                reports_grant($client);
                header('Location: ' . $self, true, 303);
                return true;
            }
        }
        reports_render('reports-login', ['client' => $client, 'error' => $error, 'action' => $self]);
        return true;
    }

    if ($report === '') {
        reports_render('reports-index', ['client' => $client, 'reports' => reports_list($clientSlug)]);
        return true;
    }
    $file = reports_dir() . "/$clientSlug/$report.html";
    if (!is_file($file)) {
        return false;
    }
    header('Content-Type: text/html; charset=utf-8');
    readfile($file);
    return true;
}

function reports_render(string $template, array $ctx): void
{
    if (!defined('TEMPLATE_OK')) {
        define('TEMPLATE_OK', true);
    }
    header('Content-Type: text/html; charset=utf-8');
    $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    require dirname(__DIR__) . '/templates/' . $template . '.php';
}
