<?php
/**
 * lib/reports.php — password-protected client reports at /reports/.
 *
 * Files live OUTSIDE the webroot and outside git (the repo is public), so
 * Apache can never serve one directly; every byte goes through this file.
 *
 *   ~/reports-content/<env>/<client>/
 *     _client.json      name, intro, since (YYYY-MM-DD), access_days
 *     _logo.svg         optional; shown on the client's card on /reports/
 *     _password.hash    password_hash() output; server only
 *     <report>.html     the report, one self-contained file
 *     <report>.json     title, description, date, status, updated,
 *                       prepared_for, prepared_by, hidden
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
    $c    = reports_read_json(reports_dir() . '/' . $slug . '/_client.json');
    $logo = reports_dir() . '/' . $slug . '/_logo.svg';
    return [
        'slug'        => $slug,
        'name'        => (string)($c['name'] ?? ucwords(str_replace('-', ' ', $slug))),
        'intro'       => (string)($c['intro'] ?? ''),
        'since'       => (string)($c['since'] ?? ''),
        'logo'        => is_file($logo) ? 'data:image/svg+xml;base64,' . base64_encode((string)file_get_contents($logo)) : '',
        'access_days' => max(1, (int)($c['access_days'] ?? 30)),
    ];
}

/** @return array<int,array> every client, by folder name */
function reports_clients(): array
{
    $dirs = glob(reports_dir() . '/*', GLOB_ONLYDIR) ?: [];
    return array_values(array_filter(array_map(static fn($d) => reports_client(basename($d)), $dirs)));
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
        'logo'         => '',
        'description'  => $text('description'),
        'sort'         => $text('date'),
        'date'         => $month ? $month->format('M Y') : $text('date'),
        'draft'        => strtolower($text('status')) === 'draft',
        'prepared_for' => $text('prepared_for'),
        'prepared_by'  => $text('prepared_by'),
        'note'         => $updated !== '' ? "Last updated $updated" : '',
        'compact'      => false,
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
        reports_render('Client *Reports*', 'Independent research and advisory on design practice, prepared for client organizations.', '', array_map('reports_client_card', reports_clients()));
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
        reports_render($client['name'] . ' *Reports*', $client['intro'], 'report', $cards);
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
        reports_render($client['name'] . ' *Reports*', $client['intro'], 'report', [$card]);
        return true;
    }
    header('Content-Type: text/html; charset=utf-8');
    readfile(reports_dir() . "/$clientSlug/$reportSlug.html");
    return true;
}

/** A client as a card on /reports/. */
function reports_client_card(array $client): array
{
    $count = count(reports_list($client['slug']));
    $since = DateTime::createFromFormat('!Y-m-d', $client['since']);
    return [
        'slug'         => $client['slug'],
        'url'          => '/reports/' . $client['slug'] . '/',
        'title'        => $client['name'],
        'logo'         => $client['logo'],
        'description'  => $count . ($count === 1 ? ' report' : ' reports'),
        'date'         => '',
        'draft'        => false,
        'prepared_for' => '',
        'prepared_by'  => '',
        'note'         => $since ? 'Client since ' . $since->format('M j, Y') : '',
        'compact'      => true,
        'action'       => 'View reports',
        'locked'       => false,
        'open'         => false,
        'error'        => '',
    ];
}

function reports_render(string $heading, string $intro, string $noun, array $cards): void
{
    if (!defined('TEMPLATE_OK')) {
        define('TEMPLATE_OK', true);
    }
    header('Content-Type: text/html; charset=utf-8');
    $e   = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $ctx = compact('heading', 'intro', 'noun', 'cards');
    require dirname(__DIR__) . '/templates/reports-index.php';
}
