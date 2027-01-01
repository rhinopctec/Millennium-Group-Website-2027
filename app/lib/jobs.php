<?php
/** Job openings. Staff edit them at /admin/jobs.php; people apply on the JobDiva candidate portal. */

// Career fields. The icons are assets/img/fields/KEY.png; the pictures are in TEAM_PICTURES below.
const JOB_FIELDS = [
    'tech' => 'Technology', 'marketing' => 'Marketing', 'finance' => 'Finance & Accounting',
    'mortgage' => 'Mortgage & Banking', 'admin' => 'Admin & Clerical', 'human' => 'Human Resources',
    'design' => 'Creative & Design', 'data' => 'Data Analytics', 'military' => 'Military Transition',
];

/** Open jobs, newest job code first. Every word of $q must appear in the title, place, code or description. */
function jobs_find(string $q = '', string $field = '', int $limit = 200): array
{
    $sql = 'SELECT * FROM jobs WHERE active = 1';
    $args = [];
    if (isset(JOB_FIELDS[$field])) {
        $sql .= ' AND field = ?';
        $args[] = $field;
    }
    foreach (array_slice(preg_split('/[\s,]+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 6) as $word) {
        $sql .= " AND (title LIKE ? ESCAPE '!' OR place LIKE ? ESCAPE '!' OR code LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!')";
        array_push($args, ...array_fill(0, 4, like_pattern($word)));
    }
    $st = db()->prepare($sql . ' ORDER BY code DESC, id DESC LIMIT ' . $limit);
    $st->execute($args);
    return $st->fetchAll();
}

/** Open jobs per field: ['tech' => 8, ...]. */
function jobs_count(): array
{
    return array_map('intval', db()->query('SELECT field, COUNT(*) FROM jobs WHERE active = 1 GROUP BY field')->fetchAll(PDO::FETCH_KEY_PAIR));
}

function job_url(array $job): string
{
    return url('/job.php?id=' . (int)$job['id']);
}

/** Where people apply: this job on the candidate portal, or the contact form when it has no portal number. */
function job_apply_url(array $job): string
{
    $portal = (string)cfg('jobs.portal_url', '');
    return $portal !== '' && $job['ref'] !== '' ? $portal . '#/jobs/' . rawurlencode($job['ref']) : url('/contact.php?topic=jobseeker');
}

/** Description as HTML. Plain text in: "- " starts a list item; short lines before a list or ending in ":" become headings. */
function job_html(string $body): string
{
    $lines = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', $body))), 'strlen'));
    $html = '';
    $list = false;
    foreach ($lines as $i => $line) {
        if (strpos($line, '- ') === 0) {
            $html .= ($list ? '' : '<ul>') . '<li>' . e(substr($line, 2)) . '</li>';
            $list = true;
            continue;
        }
        if ($list) {
            $html .= '</ul>';
            $list = false;
        }
        if (preg_match('/^#{1,6}\s+(.+)$/u', $line, $m)) {
            $html .= '<h2>' . e(rtrim($m[1], ':')) . '</h2>';
            continue;
        }
        $nextIsList = strpos($lines[$i + 1] ?? '', '- ') === 0;
        $heading = mb_strlen($line) <= 70 && !preg_match('/[.!?]$/', $line)
            && ($nextIsList || substr($line, -1) === ':' || preg_match('/^(key |required |preferred |job |additional )?(responsibilities|qualifications|requirements|description)$/i', $line));
        $html .= $heading ? '<h2>' . e(rtrim($line, ':')) . '</h2>' : '<p>' . e($line) . '</p>';
    }
    return $html . ($list ? '</ul>' : '');
}

/** Fill a new, empty jobs table with the openings that were on the old website. */
function jobs_seed(PDO $pdo): void
{
    $file = APP_DIR . '/content/jobs.json';
    if (!is_file($file) || (int)$pdo->query('SELECT COUNT(*) FROM jobs')->fetchColumn() > 0) {
        return;
    }
    $st = $pdo->prepare('INSERT INTO jobs (ref, code, title, place, field, body) VALUES (?, ?, ?, ?, ?, ?)');
    $pdo->beginTransaction();
    foreach ((array)json_decode((string)file_get_contents($file), true) as $j) {
        $st->execute([$j['ref'], $j['code'], $j['title'], $j['place'], $j['field'], $j['body']]);
    }
    $pdo->commit();
}

/** What each page shows: page or career field => [picture (assets/img/team-NAME.jpg), description]. */
const TEAM_PICTURES = [
    'hero'       => ['screening', 'Two Millennium Group recruiters reviewing resumes'],
    'jobs'       => ['hiring', 'Two recruiters holding a sign that says We’re hiring'],
    'services'   => ['planning', 'Two recruiters planning at a glass board with notes'],
    'hire'       => ['handshake', 'A recruiter shaking hands with a new hire while a colleague claps'],
    'government' => ['confident', 'A recruiter with arms crossed, smiling'],
    'about'      => ['duo', 'Two Millennium Group recruiters standing back to back'],
    'contact'    => ['phone', 'Millie, a recruiter, on the phone at her desk'],
    'support'    => ['computer', 'A Millennium Group team member working at a computer'],
    'tech'       => ['computer', 'A recruiter working at a computer'],
    'marketing'  => ['jobfair', 'Two recruiters welcoming a visitor at a job fair'],
    'finance'    => ['review', 'Two recruiters going over a report with charts'],
    'mortgage'   => ['handshake', 'A recruiter shaking hands with a new hire'],
    'admin'      => ['phone', 'A recruiter on the phone, writing in a planner'],
    'human'      => ['interview', 'Two recruiters interviewing a candidate'],
    'design'     => ['planning', 'Two recruiters planning at a glass board with notes'],
    'data'       => ['thumbs', 'A recruiter with a tablet giving a thumbs up'],
    'military'   => ['welcome', 'Two recruiters welcoming a new employee with a badge'],
    'staff'      => ['waving', ''],
    'thinking'   => ['thinking', ''],
    'millie'     => ['millie', 'Millie, the Millennium Group recruiting guide, on the phone'],
];

function team_pic(string $name): string
{
    return url('/assets/img/team-' . (TEAM_PICTURES[$name] ?? TEAM_PICTURES['hero'])[0] . '.jpg');
}

function team_alt(string $name): string
{
    return (TEAM_PICTURES[$name] ?? TEAM_PICTURES['hero'])[1];
}

/** One row in a list of jobs. */
function job_row(array $j): string
{
    return '<li class="job"><span class="job-icon"><img src="' . e(url('/assets/img/fields/' . $j['field'] . '.png')) . '" alt="" width="34" height="34" loading="lazy"></span>'
        . '<div class="job-main"><h3><a href="' . e(job_url($j)) . '">' . e($j['title']) . '</a></h3><p>' . e(JOB_FIELDS[$j['field']] ?? '') . '</p></div>'
        . '<p class="job-place">' . icon('pin') . e($j['place']) . '</p><p class="job-code">' . e($j['code']) . '</p>'
        . '<span class="job-go" aria-hidden="true">' . icon('arrow') . '</span></li>';
}
