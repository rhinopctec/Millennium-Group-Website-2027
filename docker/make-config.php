<?php
// Writes config.php from the sample, using the answers given to install.sh or install-lamp.sh. Runs once.
$s = file_get_contents(getenv('SAMPLE') ?: '/var/www/html/app/config.sample.php');
$set = function (string $pattern, string $value) use (&$s) {
    $s = preg_replace_callback($pattern, fn($m) => $m[1] . var_export($value, true), $s, -1, $n);
    if ($n !== 1) { fwrite(STDERR, "config.sample.php changed: $pattern\n"); exit(1); }
};
$set("/('url' +=> )'https:[^']*'/", rtrim((string)getenv('SITE_URL'), '/'));
if (getenv('DB_USER')) {   // install-lamp.sh uses MySQL, Docker uses SQLite
    $set("/('driver' +=> 'mysql',\n\s*'host' +=> )'127\.0\.0\.1'/", (string)getenv('DB_HOST'));
    $set("/('name' +=> )'millgroup'/", (string)getenv('DB_NAME'));
    $set("/('user' +=> )'docker'/", (string)getenv('DB_USER'));
    $set("/('user' +=> [^\n]*\n\s*'password' +=> )'CHANGE ME'/", (string)getenv('DB_PASS'));
} else {
    $set("/('driver' +=> )'mysql'/", 'sqlite');
}
if (getenv('CLOUDFLARE') === 'no') {   // visitors could fake the Cloudflare address header
    $s = str_replace("'behind_cloudflare' => true", "'behind_cloudflare' => false", $s, $n);
    if ($n !== 1) { fwrite(STDERR, "behind_cloudflare line not found\n"); exit(1); }
}
$set("/('setup_key' +=> )''/", (string)getenv('SETUP_KEY'));
if (getenv('SMTP_HOST') && getenv('SMTP_USER') && getenv('SMTP_PASS')) {
    $set("/('transport' +=> )'log'/", 'smtp');
    $set("/('host' +=> )'mail\.example\.com'/", (string)getenv('SMTP_HOST'));
    // other sections have a user name and password too, so aim at the lines of the mail section
    $set("/('host' +=> [^\n]*\n\s*'port' +=> 587,\n\s*'username' +=> )'[^']*'/", (string)getenv('SMTP_USER'));
    $set("/('port' +=> 587,\n\s*'username' +=> [^\n]*\n\s*'password' +=> )'CHANGE ME'/", (string)getenv('SMTP_PASS'));
}
echo $s;
