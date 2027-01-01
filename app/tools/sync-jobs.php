<?php
/**
 * Update the jobs from JobDiva:   php app/tools/sync-jobs.php
 * Look without changing anything: php app/tools/sync-jobs.php --check
 * Cron, every 30 minutes:         0,30 * * * * php /path/to/app/tools/sync-jobs.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require __DIR__ . '/../bootstrap.php';
if (in_array('--check', $argv, true)) {
    try {
        foreach (jobdiva_on() ? jobdiva_fetch() : throw new RuntimeException('The JobDiva sign-in is not filled in yet (jobs.jobdiva in app/config.php).') as $ref => $j) {
            printf("%s  %-9s  %s | %s | %s\n    %s\n", $ref, $j['code'], $j['title'], $j['place'], JOB_FIELDS[jobdiva_field($j['title'], $j['body'])],
                $j['body'] === '' ? 'NO PUBLIC TEXT: this job is skipped' : mb_strimwidth(str_replace("\n", ' / ', $j['body']), 0, 160, '...'));
        }
        echo "Field names JobDiva sent: ", implode(', ', $GLOBALS['JOBDIVA_NAMES']), "\nNothing was changed.\n";
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
}
if (in_array('--scheduled', $argv, true) && !jobdiva_on()) {
    exit(0);   // updates are off: nothing to do and nothing to report
}
$s = jobdiva_sync();
if ($s['error'] !== '') {
    fwrite(STDERR, $s['error'] . "\n");
    exit(1);
}
printf("%d open, %d added, %d closed, %d skipped\n", $s['open'], $s['added'], $s['closed'], count($s['skipped']));
