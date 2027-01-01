#!/usr/bin/env bash
# Uses an installed site like a visitor and a staff member:  use-site.sh URL HOST INSTALLER-OUTPUT
set -eu
U=$1; OUT=$3; CK=; C=(-s -H 'X-Forwarded-Proto: https' -H "Host: $2")
# the cookie is marked secure, so curl would not keep it on this local connection: pass it on ourselves
touch cookie
code(){ curl "${C[@]}" -H "Cookie: $(cat cookie)" -D head.txt -o out.html -w '%{http_code}' "$@"; c=$(grep -i '^set-cookie:' head.txt | tail -1 | sed 's/^[^:]*: *//;s/;.*//' | tr -d '\r'); [ -z "$c" ] || printf '%s' "$c" > cookie; }
want(){ [[ "$2" =~ ^($3)$ ]] && echo "ok   $1" || { echo "FAIL $1: $2, wanted $3"; exit 1; }; }
has(){ grep -q "$2" out.html && echo "ok   $1" || { echo "FAIL $1"; exit 1; }; }
tok(){ grep -o 'name="_csrf" value="[^"]*"' out.html | head -1 | sed 's/.*value="//;s/"//'; }
for p in / /jobs.php "/jobs.php?q=plano" "/jobs.php?field=tech" /services.php /government.php /about.php /contact.php /support.php /remote-support.php /privacy.php /helpdesk/ /helpdesk/status.php /assets/css/site.css /assets/img/team-screening.jpg /assets/img/team-pointing.webp; do want "$p" "$(code "$U$p")" 200; done
code $U/ >/dev/null; n=$(grep -oE 'href="/job\.php\?id=[0-9]+"' out.html | sort -u | wc -l); want "all jobs on the home page" "$n" 20
code $U/jobs.php >/dev/null; has "20 jobs" '20 open jobs'
want "job page" "$(code "$U/job.php?ref=33762727")" 200; has "apply link" '#/jobs/33762727'
want "old job address" "$(code $U/jobs/details/33762727)" 301
want "old candidate address" "$(code "$U/Candidate/IndexDesktop?tab=techTab")" 301
want "admin goes to setup first" "$(code $U/admin/)" 303
want "missing page" "$(code $U/nope)" 404
want "http goes to https" "$(curl -s -o /dev/null -w '%{http_code}' -H "Host: $2" $U/)" 301
for p in /app/config.php /app/bootstrap.php /app/data/ /app/data/millgroup.sqlite /_init.php /.gitignore /docker/make-config.php /docs/site-guide.md /install.sh /install-lamp.sh; do want "blocked $p" "$(code $U$p)" '403|404'; done
code $U/support.php >/dev/null
want "ticket" "$(code --data-urlencode "_csrf=$(tok)" -d 'name=Test&email=test@example.com&subject=Test ticket&category=portal&priority=normal&contact_pref=email&service_mode=any' --data-urlencode 'description=This is a test from the install check.' $U/support.php)" 303
code $U/admin/setup.php >/dev/null; KEY=$(grep -A1 'setup key' "$OUT" | tail -1 | tr -d ' ')
PW=$(openssl rand -hex 12)
want "staff account" "$(code --data-urlencode "_csrf=$(tok)" -d "setup_key=$KEY&display_name=Demo&username=demo&password=$PW&password2=$PW" $U/admin/setup.php)" 303
code $U/admin/ >/dev/null; want "sign in" "$(code --data-urlencode "_csrf=$(tok)" -d "username=demo&password=$PW" $U/admin/)" 303
want "tickets" "$(code $U/admin/tickets.php)" 200; has "ticket for staff" 'Test ticket'
want "staff jobs" "$(code $U/admin/jobs.php)" 200; has "JobDiva is off" 'Automatic updates from JobDiva are off'
