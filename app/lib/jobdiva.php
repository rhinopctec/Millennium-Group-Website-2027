<?php
/**
 * Keeps the job list equal to the jobs posted on the JobDiva candidate portal, through JobDiva's official API
 * (documentation: https://api.jobdiva.com/jobdiva-api.html).
 *
 * A job with a JobDiva number (ref) belongs to JobDiva: it is added, updated and closed here automatically.
 * Jobs without a number are your own and are never touched. Staff can hide a JobDiva job (active = 2) and choose its field.
 *
 * JobDiva also returns client names, contacts and rates. Only the fields in JOBDIVA_FIELDS are ever read or saved.
 */
const JOBDIVA_FIELDS = [   // ours => JobDiva names, best first (compared without spaces, underscores and capitals)
    'ref'   => ['JOBID', 'ID'],
    'code'  => ['JOBDIVANO', 'JOBDIVAREF', 'JOBDIVAREFNO', 'JOBDIVAREFERENCENO', 'JOBREFNO', 'REFNO'],
    'title' => ['POSTINGTITLE', 'PORTALTITLE', 'JOBTITLE', 'TITLE'],
    'city'  => ['CITY', 'JOBCITY'],
    'state' => ['STATE', 'JOBSTATE', 'STATEID'],
    'place' => ['LOCATION', 'JOBLOCATION'],
    'body'  => ['POSTINGDESCRIPTION', 'PORTALDESCRIPTION', 'PORTALJOBDESCRIPTION', 'JOBPOSTINGDESCRIPTION'],
    'inner' => ['JOBDESCRIPTION', 'DESCRIPTION'],   // only used when jobs.jobdiva.use_job_description is on
];

function jobdiva_on(): bool
{
    foreach (['client_id', 'username', 'password'] as $key) {
        $value = trim((string)cfg('jobs.jobdiva.' . $key, ''));
        if ($value === '' || stripos($value, 'CHANGE ME') !== false) {
            return false;
        }
    }
    return function_exists('curl_init');
}

/** Last result: ['tried' => time, 'worked' => time, 'error' => text, 'open' => n, 'added' => n, 'closed' => n, 'skipped' => [codes]]. */
function jobdiva_status(): array
{
    $file = DATA_DIR . '/jobdiva.json';
    $saved = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
    return (is_array($saved) ? $saved : []) + ['tried' => 0, 'worked' => 0, 'error' => '', 'open' => 0, 'added' => 0, 'closed' => 0, 'skipped' => []];
}

function jobdiva_every(): int
{
    return max(10, (int)cfg('jobs.jobdiva.every_minutes', 30)) * 60;
}

/** True when this server can work after the page was sent, so visits alone keep the list fresh. */
function jobdiva_by_visits(): bool
{
    return function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request');
}

/** Call on a public page: when the list is due, update it after the page has been sent to the visitor. */
function jobdiva_sync_soon(): void
{
    if (!jobdiva_on() || !jobdiva_by_visits() || time() - jobdiva_status()['tried'] < jobdiva_every()) {
        return;
    }
    register_shutdown_function(function () {
        finish_then(fn() => jobdiva_sync());
    });
}

/** Update the list now. Returns the new status; when anything goes wrong the job list stays as it was. */
function jobdiva_sync(): array
{
    $status = jobdiva_status();
    if (!jobdiva_on()) {
        return ['error' => 'The JobDiva sign-in is not filled in yet (jobs.jobdiva in app/config.php).'] + $status;
    }
    $lock = @fopen(DATA_DIR . '/jobdiva.lock', 'c');
    if (!$lock) {
        return ['error' => 'PHP cannot write to app/data.'] + $status;
    }
    if (!flock($lock, LOCK_EX | LOCK_NB)) {
        return ['error' => 'An update is already running.'] + $status;
    }
    $status['tried'] = time();
    file_put_contents(DATA_DIR . '/jobdiva.json', json_encode($status), LOCK_EX);
    try {
        $status = jobdiva_save(jobdiva_fetch()) + ['tried' => $status['tried'], 'worked' => time(), 'error' => ''];
    } catch (Throwable $e) {
        $status['error'] = $e->getMessage();
        error_log('Millennium Group JobDiva update: ' . $e->getMessage());
    }
    file_put_contents(DATA_DIR . '/jobdiva.json', json_encode($status, JSON_INVALID_UTF8_SUBSTITUTE), LOCK_EX);
    flock($lock, LOCK_UN);
    return $status;
}

/** The jobs on the portal: ref => [code, title, place, body]. 'body' is '' when JobDiva has no public text. */
function jobdiva_fetch(): array
{
    $jobs = [];
    foreach (jobdiva_rows(jobdiva_get('/api/bi/PortalJobsList', ['portalID' => jobdiva_portal()])) as $row) {
        $ref = jobdiva_pick($row, 'ref');
        if (ctype_digit($ref)) {
            $jobs[$ref] = $row;
        }
    }
    if (!$jobs) {
        throw new RuntimeException('JobDiva returned no portal jobs, so the job list was left as it was.');
    }
    foreach (array_chunk(array_keys($jobs), 20) as $refs) {
        foreach (jobdiva_rows(jobdiva_get('/api/bi/JobsDetail', ['jobIds' => $refs])) as $row) {
            $ref = jobdiva_pick($row, 'ref');
            if (isset($jobs[$ref])) {
                $jobs[$ref] = array_filter($jobs[$ref], fn($v) => jobdiva_text($v) !== '') + $row;   // the portal's own values win
            }
        }
    }
    $GLOBALS['JOBDIVA_NAMES'] = array_keys(array_merge(...array_values($jobs)));   // shown by sync-jobs.php --check
    $inner = (bool)cfg('jobs.jobdiva.use_job_description', false);
    return array_map(function (array $row) use ($inner) {
        $city = jobdiva_pick($row, 'city');
        $state = jobdiva_pick($row, 'state');
        $place = $city !== '' && $state !== '' && !preg_match('/\b' . preg_quote($state, '/') . '\b/i', $city) ? "$city, $state" : ($city ?: (jobdiva_pick($row, 'place') ?: $state));
        $body = jobdiva_pick($row, 'body');
        return [
            'code'  => mb_substr(jobdiva_pick($row, 'code'), 0, 20),
            'title' => mb_substr(jobdiva_plain(jobdiva_pick($row, 'title')), 0, 140),
            'place' => mb_substr($place, 0, 120),
            'body'  => mb_strcut(jobdiva_plain($body !== '' || !$inner ? $body : jobdiva_pick($row, 'inner')), 0, 60000),
        ];
    }, $jobs);
}

/** Write the portal jobs to the database in one step and close the ones that are gone. */
function jobdiva_save(array $jobs): array
{
    $pdo = db();
    $now = sql_now();
    $have = [];
    foreach ($pdo->query("SELECT id, ref, active FROM jobs WHERE ref <> '' ORDER BY id") as $row) {
        $have[$row['ref']] = $row;
    }
    $result = ['open' => 0, 'added' => 0, 'closed' => 0, 'skipped' => []];
    $pdo->beginTransaction();
    try {
        foreach ($jobs as $ref => $job) {
            $ref = (string)$ref;   // PHP turns numeric keys into integers
            $old = $have[$ref] ?? null;
            if (!$old && ($job['title'] === '' || $job['body'] === '')) {
                $result['skipped'][] = $job['code'] ?: $ref;
                continue;
            }
            if ($old) {
                // Empty values keep what is already on the site. A job hidden by staff (2) stays hidden.
                $set = array_filter($job, fn($v) => $v !== '');
                $set['active'] = (int)$old['active'] === 2 ? 2 : 1;
                $pdo->prepare('UPDATE jobs SET ' . implode(' = ?, ', array_keys($set)) . " = ?, updated_at = $now WHERE id = ?")->execute([...array_values($set), $old['id']]);
                $result['open'] += $set['active'] === 1 ? 1 : 0;
            } else {
                $pdo->prepare('INSERT INTO jobs (ref, code, title, place, field, body) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$ref, $job['code'], $job['title'], $job['place'], jobdiva_field($job['title'], $job['body']), $job['body']]);
                $result['added']++;
                $result['open']++;
            }
        }
        foreach ($have as $ref => $old) {
            if (!isset($jobs[$ref]) && (int)$old['active'] !== 0) {
                $pdo->prepare("UPDATE jobs SET active = 0, updated_at = $now WHERE id = ?")->execute([$old['id']]);
                $result['closed']++;
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $result;
}

/** The career field for a new job, from its title and then its text. Staff can change it; updates keep their choice. */
function jobdiva_field(string $title, string $body): string
{
    $words = [
        'military'  => 'veteran|military|skillbridge',
        'human'     => 'recruit\w*|human resources?|hr|talent acquisition|payroll|benefits',
        'mortgage'  => 'mortgage|loans?|underwrit\w*|originat\w*|closer|funder|bank\w*|escrow|title examiner|insurance|life/health|claims?',
        'finance'   => 'account(ant|ing)|financ\w*|audit\w*|bookkeep\w*|tax|controller|accounts (payable|receivable)|treasury',
        'design'    => 'ux|ui|graphic|designer|creative|copywriter|illustrator|video|animator',
        'data'      => 'data (analyst|analytics|scientist|science|engineer)|business intelligence|power ?bi|tableau|statistic\w*',
        'marketing' => 'marketing|brand|seo|social media|advertising|public relations|campaign',
        'tech'      => 'software|developer|engineer|programmer|cyber\w*|security (analyst|engineer|specialist)|information security|iam|cloud|devops|network|systems?|database|sql|java|technical|technology|it|product (manager|owner|analyst)|digital|scrum|agile|architect|business analyst|project manager|qa|tester|help ?desk',
        'admin'     => 'admin\w*|clerk|clerical|data entry|recepti\w*|front desk|coordinator|assistant|customer service|call center|office|secretary',
    ];
    foreach ($words as $field => $pattern) {
        if (preg_match('~\b(' . $pattern . ')\b~i', $title)) {
            return $field;
        }
    }
    $best = ['admin' => 0];
    foreach ($words as $field => $pattern) {
        $best[$field] = preg_match_all('~\b(' . $pattern . ')\b~i', $body);
    }
    arsort($best);
    return reset($best) > 0 ? (string)key($best) : 'admin';
}

/** The candidate portal number: from the settings, or the only portal the account has. */
function jobdiva_portal(): string
{
    $id = trim((string)cfg('jobs.jobdiva.portal_id', ''));
    if ($id !== '') {
        return $id;
    }
    $portals = [];
    foreach ((array)jobdiva_get('/apiv2/jobdiva/getPortals', []) as $key => $value) {
        if (ctype_digit((string)$key) || (is_scalar($value) && ctype_digit((string)$value))) {
            $number = ctype_digit((string)$key) && (int)$key > 0 ? (string)$key : (string)$value;
            $portals[$number] = $number === (string)$key ? (is_scalar($value) ? (string)$value : '') : (string)$key;
        }
    }
    if (count($portals) === 1) {
        return (string)array_key_first($portals);
    }
    $list = implode(', ', array_map(fn($n, $name) => "$n ($name)", array_keys($portals), $portals));
    throw new RuntimeException($portals ? "JobDiva has more than one portal: $list. Put the right number in jobs.jobdiva.portal_id."
        : 'JobDiva did not say which portal to use. Ask JobDiva support for the portal ID and put it in jobs.jobdiva.portal_id.');
}

/** One API call. Messages never contain the address, because the sign-in address holds the password. */
function jobdiva_get(string $path, array $query)
{
    static $tokens = [];
    $version = strpos($path, '/apiv2/') === 0 ? '/apiv2' : '/api';
    if (!isset($tokens[$version])) {
        $raw = jobdiva_http($version . '/authenticate', ['clientid' => trim((string)cfg('jobs.jobdiva.client_id')),
            'username' => trim((string)cfg('jobs.jobdiva.username')), 'password' => (string)cfg('jobs.jobdiva.password')], '');
        $token = json_decode($raw, true);
        $token = is_array($token) ? (string)($token['token'] ?? '') : trim(is_string($token) ? $token : $raw);
        if ($token === '' || preg_match('/[\s<{]/', $token)) {
            throw new RuntimeException('JobDiva did not accept the sign-in. Check client_id, username and password.');
        }
        $tokens[$version] = $token;
    }
    $data = json_decode(jobdiva_http($path, $query, $tokens[$version]), true);
    if (!is_array($data)) {
        throw new RuntimeException('JobDiva sent an answer that could not be read (' . basename($path) . ').');
    }
    return $data;
}

function jobdiva_http(string $path, array $query, string $token): string
{
    $parts = [];
    foreach ($query as $key => $value) {
        foreach ((array)$value as $one) {
            $parts[] = $key . '=' . rawurlencode((string)$one);
        }
    }
    $ch = curl_init(rtrim((string)cfg('jobs.jobdiva.api_url', 'https://api.jobdiva.com'), '/') . $path . ($parts ? '?' . implode('&', $parts) : ''));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 45,
        CURLOPT_HTTPHEADER => array_merge(['Accept: application/json, text/plain, */*'], $token !== '' ? ['Authorization: ' . $token] : [])]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $problem = curl_errno($ch);
    unset($ch);
    if ($code === 200 && is_string($raw)) {
        return $raw;
    }
    $what = basename($path);
    if ($code === 0) {
        throw new RuntimeException("JobDiva could not be reached ($what, network error $problem).");
    }
    throw new RuntimeException($what === 'authenticate' ? "JobDiva did not accept the sign-in (HTTP $code). Check client_id, username and password."
        : ($code === 401 || $code === 403 ? "The JobDiva API user has no permission for $what (HTTP $code). Ask JobDiva support to allow it." : "JobDiva answered $what with HTTP $code."));
}

/** Rows as [NAME => value]. JobDiva sends a list of objects, or a table whose first row holds the names. */
function jobdiva_rows(array $answer): array
{
    $data = $answer['data'] ?? $answer;
    if (!is_array($data) || !$data) {
        return [];
    }
    if (!array_is_list($data)) {
        $data = [$data];
    }
    $clean = fn($name) => preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$name));
    if (is_array($data[0]) && array_is_list($data[0])) {
        $names = array_map($clean, array_shift($data));
        return array_map(fn($row) => array_combine($names, array_slice(array_pad((array)$row, count($names), ''), 0, count($names))), $data);
    }
    return array_map(fn($row) => array_combine(array_map($clean, array_keys((array)$row)), array_values((array)$row)), $data);
}

function jobdiva_text($value): string
{
    return is_scalar($value) ? trim((string)$value) : '';
}

function jobdiva_pick(array $row, string $ours): string
{
    foreach (JOBDIVA_FIELDS[$ours] as $name) {
        if (jobdiva_text($row[$name] ?? '') !== '') {
            return jobdiva_text($row[$name]);
        }
    }
    return '';
}

/** JobDiva's HTML as the plain text job_html() reads: "## " headings and "- " list items. */
function jobdiva_plain(string $html): string
{
    if (preg_match('/<[a-z!\/]/i', $html)) {
        $html = preg_replace(['~<(script|style)\b.*?</\1>~is', '~\s+~u', '~<h[1-6][^>]*>~i', '~<li[^>]*>~i', '~<br[^>]*>|</?(p|div|ul|ol|li|h[1-6]|tr|table)\b[^>]*>~i'],
            [' ', ' ', "\n## ", "\n- ", "\n"], $html) ?? '';
    }
    $text = str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $lines = preg_split('/\R/u', $text) ?: [];
    $out = [];
    $mark = '';
    foreach ($lines as $line) {
        $line = trim(preg_replace('/^\s*[•·▪●◦*]\s*/u', '- ', $line) ?? '');
        if ($line === '##' || $line === '-') {   // the text of this heading or item is on the next line
            $mark = $line . ' ';
            continue;
        }
        if ($line !== '') {
            $out[] = $mark . $line;
            $mark = '';
        }
    }
    return implode("\n", $out);
}
