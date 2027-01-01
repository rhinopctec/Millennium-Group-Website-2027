#!/usr/bin/env bash
# Installs or updates the Millennium Group website on an Ubuntu or Debian server with Apache, MySQL or MariaDB, and PHP.
# No Docker. Run the same command again to update: settings, database and tickets are kept.
# Optional settings: SITE_URL, CLOUDFLARE (yes/no), PORT (80), DIR (/var/www/millennium), REF (main),
#   SMTP_HOST, SMTP_USER, SMTP_PASS, GH_TOKEN (only if the repository is private),
#   DB_HOST, DB_NAME, DB_USER, DB_PASS (to use an empty database that you made yourself)
set -euo pipefail

main() {
  local repo="rhinopctec/Millennium-Group-Website-2027" name="millennium-web"
  local dir="${DIR:-/var/www/millennium}" ref="${REF:-main}" port="${PORT:-80}"
  local etc="/etc/$name" data="/var/lib/$name" vhost="/etc/apache2/sites-available/$name.conf"
  local tmp newvhost=0 key="" tty=0 need=() x ver host alias="" page="" code ok=0 i
  die() { echo "ERROR: $*" >&2; exit 1; }
  service_do() { if [ -d /run/systemd/system ]; then systemctl "$1" "$2"; else service "$2" "$1" >/dev/null; fi; }
  apache_go() { if pidof apache2 >/dev/null; then service_do reload apache2; else service_do start apache2; fi; }   # a reload does not interrupt other websites
  add_packages() {
    echo "Installing: $*"
    { apt-get update -qq && DEBIAN_FRONTEND=noninteractive apt-get install -y -qq "$@"; } >"$tmp/apt" 2>&1 </dev/null \
      || { tail -15 "$tmp/apt" >&2; die "These packages could not be installed: $*"; }
  }
  ask() { local a=""; [ $tty = 0 ] || read -rp "$1" a </dev/tty; printf '%s' "$a"; }

  [ "$(id -u)" = 0 ] || die "Run this with sudo."
  command -v apt-get >/dev/null || die "This installer is for Ubuntu and Debian. On other systems follow 'Set up by hand' in README.md."
  [[ "$port" =~ ^[0-9]+$ ]] || die "PORT must be a number."
  [[ "$dir" =~ ^/[A-Za-z0-9._/-]+$ ]] || die "DIR must be a full path without spaces."
  if [ -e "$dir" ] && [ ! -f "$dir/.$name" ] && [ -n "$(ls -A "$dir" 2>/dev/null)" ]; then
    die "$dir already has other files in it. Choose another folder with DIR=/var/www/another-name."
  fi
  if { : >/dev/tty; } 2>/dev/null; then tty=1; fi
  umask 022
  tmp="$(mktemp -d)"; trap "rm -rf '$tmp' '$dir.new'" EXIT

  # ---- missing parts of the LAMP stack (what is already there is not changed)
  command -v apache2ctl >/dev/null || need+=(apache2)
  [ -n "${DB_PASS:-}" ] || [ -s "$etc/config.php" ] || command -v mysqld >/dev/null || command -v mariadbd >/dev/null || [ -x /usr/sbin/mysqld ] || need+=(default-mysql-server)
  command -v php >/dev/null || need+=(php-cli libapache2-mod-php)
  for x in curl tar; do command -v $x >/dev/null || need+=($x); done
  [ -d /etc/cron.d ] && command -v cron >/dev/null || need+=(cron)
  [ ${#need[@]} = 0 ] || add_packages "${need[@]}" ca-certificates
  ver="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
  php -r 'exit(PHP_VERSION_ID >= 80100 ? 0 : 1);' || die "PHP 8.1 or newer is needed; this server has $ver."
  need=()
  for x in pdo_mysql:mysql curl:curl mbstring:mbstring; do
    php -m | grep -qix "${x%%:*}" || need+=("php$ver-${x##*:}")
  done
  # Apache must be able to run PHP: through its own module or PHP-FPM
  compgen -G '/etc/apache2/mods-enabled/php*.load' >/dev/null || compgen -G '/etc/apache2/conf-enabled/php*-fpm.conf' >/dev/null || need+=("libapache2-mod-php$ver")
  if [ ${#need[@]} -gt 0 ]; then
    add_packages "${need[@]}"
    for x in /etc/init.d/php*-fpm; do [ ! -e "$x" ] || service_do reload "$(basename "$x")" || true; done   # so PHP-FPM loads the new parts
  fi

  # ---- download
  echo "Downloading the website..."
  (umask 077; : > "$tmp/auth"); [ -z "${GH_TOKEN:-}" ] || printf 'Authorization: Bearer %s\n' "$GH_TOKEN" > "$tmp/auth"
  curl -fsSL -H "@$tmp/auth" "https://api.github.com/repos/$repo/tarball/$ref" -o "$tmp/site.tgz" \
    || die "Download failed. If $repo is private, set GH_TOKEN to a token that can read it."
  mkdir "$tmp/src"; tar -xzf "$tmp/site.tgz" -C "$tmp/src" --strip-components=1 --no-same-owner
  [ -f "$tmp/src/index.php" ] && [ -f "$tmp/src/app/bootstrap.php" ] || die "The download is incomplete."

  # ---- settings and database, first time only
  mkdir -p "$etc" "$data"; chmod 750 "$etc" "$data"; chgrp www-data "$etc"; chown www-data:www-data "$data"
  if [ ! -s "$etc/config.php" ]; then
    key="$(od -An -N20 -tx1 /dev/urandom | tr -d ' \n')"
    SITE_URL="${SITE_URL:-$(ask 'Website address [https://www.millenniumgroup.com]: ')}"
    SITE_URL="${SITE_URL:-https://www.millenniumgroup.com}"; SITE_URL="${SITE_URL%/}"
    [[ "$SITE_URL" =~ ^https://[A-Za-z0-9.-]+$ ]] || die "The address must look like https://www.example.com"
    case "${CLOUDFLARE:-$(ask 'Do visitors reach this server only through Cloudflare? [y/N]: ')}" in [Yy]*) CLOUDFLARE=yes ;; *) CLOUDFLARE=no ;; esac
    if [ -z "${SMTP_USER:-}" ] && [ $tty = 1 ]; then
      echo "Email: enter your mail server, or press Enter to set it up later."
      SMTP_HOST="$(ask 'SMTP server: ')"
      if [ -n "$SMTP_HOST" ]; then
        SMTP_USER="$(ask 'SMTP user: ')"
        read -rsp "SMTP password (hidden): " SMTP_PASS </dev/tty; echo
      fi
    fi

    local own=0
    [ -z "${DB_PASS:-}" ] || [ -n "${DB_USER:-}" ] || die "DB_PASS needs DB_USER and DB_NAME too."
    if [ -z "${DB_PASS:-}" ]; then
      own=1; DB_HOST=localhost; DB_NAME="${DB_NAME:-millgroup}"; DB_USER="${DB_USER:-millgroup_web}"
      [[ "$DB_NAME$DB_USER" =~ ^[A-Za-z0-9_]+$ ]] || die "DB_NAME and DB_USER may only have letters, numbers and underscores."
      DB_PASS="$(od -An -N24 -tx1 /dev/urandom | tr -d ' \n')Aa1!"
      mysql -N -e 'SELECT 1' >/dev/null 2>&1 || { service_do start mysql || service_do start mariadb || true; } 2>/dev/null
      for i in $(seq 1 20); do mysql -N -e 'SELECT 1' >/dev/null 2>&1 && break; sleep 1; done
      mysql -N -e 'SELECT 1' >/dev/null 2>"$tmp/sql" || die "Could not open MySQL as root: $(tail -1 "$tmp/sql")
Make an empty database and a user for it yourself, then run this again with DB_NAME, DB_USER and DB_PASS."
      [ -z "$(mysql -N -e "SHOW DATABASES LIKE '$DB_NAME'")" ] || die "A database named $DB_NAME already exists. Choose another name with DB_NAME=..."
      [ "$(mysql -N -e "SELECT COUNT(*) FROM mysql.user WHERE user='$DB_USER'")" = 0 ] || die "A database user named $DB_USER already exists. Choose another name with DB_USER=..."
    fi
    (umask 077
     SAMPLE="$tmp/src/app/config.sample.php" SETUP_KEY="$key" SITE_URL="$SITE_URL" CLOUDFLARE="$CLOUDFLARE" \
       SMTP_HOST="${SMTP_HOST:-}" SMTP_USER="${SMTP_USER:-}" SMTP_PASS="${SMTP_PASS:-}" \
       DB_HOST="${DB_HOST:-localhost}" DB_NAME="${DB_NAME:-millgroup}" DB_USER="${DB_USER:-}" DB_PASS="$DB_PASS" \
       php "$tmp/src/docker/make-config.php" > "$etc/config.new")
    php -l "$etc/config.new" >/dev/null || die "The settings file could not be written."
    if [ $own = 1 ]; then
      echo "Creating the database $DB_NAME..."
      mysql <<SQL || die "The database could not be created."
CREATE DATABASE \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
SQL
    fi
    mv "$etc/config.new" "$etc/config.php"
  fi
  chown root:www-data "$etc/config.php"; chmod 640 "$etc/config.php"

  # ---- files: the private app folder sits next to the public one, out of reach of browsers
  rm -rf "$dir.new"; mkdir -p "$dir.new/public"; touch "$dir.new/.$name"
  mv "$tmp/src/app" "$dir.new/app"
  rm -rf "$tmp/src/docker" "$tmp/src/.github" "$tmp/src"/install*.sh "$tmp/src/README.md" "$tmp/src/docs" "$tmp/src/.gitignore" "$tmp/src/.gitattributes" "$tmp/src/.dockerignore"
  cp -R "$tmp/src/." "$dir.new/public/"
  rm -rf "$dir.new/app/data"; ln -s "$data" "$dir.new/app/data"; ln -s "$etc/config.php" "$dir.new/app/config.php"
  chown -Rh root:root "$dir.new"; chmod -R u=rwX,go=rX "$dir.new"
  rm -rf "$dir.previous"
  [ ! -e "$dir" ] || mv "$dir" "$dir.previous"
  mv "$dir.new" "$dir"
  undo() {
    if [ -d "$dir.previous" ]; then rm -rf "$dir"; mv "$dir.previous" "$dir"; echo "The previous version was put back." >&2; fi
    if [ $newvhost = 1 ]; then a2dissite -q "$name" >/dev/null 2>&1 || true; rm -f "$vhost"; fi
    apache_go || true
  }

  # ---- Apache: a site of its own, other sites stay as they are
  SITE_URL="$(php -r '$c = require $argv[1]; echo $c["site"]["url"];' "$etc/config.php")"
  host="$(php -r 'echo parse_url($argv[1], PHP_URL_HOST);' "$SITE_URL")"
  a2enmod -q rewrite headers expires deflate >/dev/null
  if [ ! -f "$vhost" ]; then
    newvhost=1
    case "$host" in www.*) alias="    ServerAlias ${host#www.}" ;; esac
    { [ "$port" = 80 ] || echo "Listen $port"
      cat <<CONF
<VirtualHost *:$port>
    ServerName $host
$alias
    DocumentRoot $dir/public
    <Directory $dir/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/$name-error.log
    CustomLog \${APACHE_LOG_DIR}/$name-access.log combined
</VirtualHost>
CONF
    } > "$vhost"
    a2ensite -q "$name" >/dev/null
  else
    port="$(sed -n 's/^<VirtualHost \*:\([0-9]*\)>.*/\1/p' "$vhost" | head -1)"; port="${port:-80}"
  fi
  apache2ctl configtest 2>"$tmp/apache" || { cat "$tmp/apache" >&2; undo; die "Apache did not accept the settings, so they were taken back."; }
  apache_go || { tail -5 /var/log/apache2/error.log >&2 || true; undo; die "Apache did not start, so the changes were taken back."; }

  echo "*/30 * * * * www-data php $dir/app/tools/sync-jobs.php --scheduled >/dev/null 2>&1" > "/etc/cron.d/$name"

  # ---- check
  echo "Checking..."
  for i in $(seq 1 15); do
    page="$(curl -fs -H "Host: $host" -H 'X-Forwarded-Proto: https' "http://127.0.0.1:$port/jobs.php" 2>/dev/null || true)"
    case "$page" in *"<?php"*) break ;; *"Millennium Group"*) ok=1; break ;; esac
    sleep 1
  done
  if [ $ok = 0 ]; then
    tail -5 "$data/php-error.log" "/var/log/apache2/$name-error.log" 2>/dev/null >&2 || true
    code="$(curl -s -o /dev/null -w '%{http_code}' -H "Host: $host" -H 'X-Forwarded-Proto: https' "http://127.0.0.1:$port/jobs.php" || true)"
    undo; die "The website did not answer correctly (HTTP $code). See the messages above."
  fi
  for x in app/config.php app/data/mail.log _init.php; do
    code="$(curl -s -o /dev/null -w '%{http_code}' -H "Host: $host" -H 'X-Forwarded-Proto: https' "http://127.0.0.1:$port/$x")"
    case "$code" in 403|404) ;; *) undo; die "/$x is not blocked (HTTP $code), so the changes were taken back." ;; esac
  done

  echo; echo "The website is installed in $dir and answers for $host on port $port."
  echo "Settings: $etc/config.php"
  key="$(php -r '$c = require $argv[1]; echo $c["security"]["setup_key"];' "$etc/config.php")"
  if [ -n "$key" ]; then   # also after an interrupted first install
    echo; echo "1. Point $host at this server. Visitors need HTTPS: use Cloudflare, or get a free certificate with:"
    echo "     apt install certbot python3-certbot-apache && certbot --apache -d $host"
    echo "2. Open $SITE_URL/admin/setup.php and create your staff account with this setup key:"
    echo "     $key"
    echo "3. Then clear 'setup_key' in $etc/config.php"
    echo "4. JobDiva: fill in 'jobdiva' in the same file when you have the API sign-in"
  fi
}
main "$@"
