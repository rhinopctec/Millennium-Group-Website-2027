#!/usr/bin/env bash
# Installs or updates the Millennium Group website with Docker. Run the same command again to update.
# Needs GH_TOKEN: a GitHub token that can read this private repository.
# Optional settings: PORT (8098), DIR (~/docker/millennium-web), REF (main), SITE_URL, SMTP_HOST, SMTP_USER, SMTP_PASS
set -euo pipefail

main() {
  local repo="rhinopctec/Millennium-Group-Website-2027" name="millennium-web"
  local dir="${DIR:-$HOME/docker/millennium-web}" ref="${REF:-main}" port tmp new=0 key="" ip tty=0
  die() { echo "ERROR: $*" >&2; exit 1; }
  command -v docker >/dev/null || die "Docker is not installed on this server."
  docker info >/dev/null 2>&1 || die "Docker is not running, or this user may not use it (try with sudo -E)."
  docker compose version >/dev/null 2>&1 || die "The Docker Compose plugin is missing."
  [ -n "${GH_TOKEN:-}" ] || die "GH_TOKEN is empty. The repository is private, so a GitHub token is needed."

  umask 077
  mkdir -p "$dir"; cd "$dir"
  if [ -f .env ]; then port="${PORT:-$(sed -n 's/^PORT=//p' .env)}"; else port="${PORT:-8098}"; fi
  [[ "$port" =~ ^[0-9]+$ ]] || die "PORT must be a number."

  echo "Downloading the website..."
  tmp="$(mktemp -d)"; trap "rm -rf '$tmp'" EXIT
  printf 'Authorization: Bearer %s\n' "$GH_TOKEN" > "$tmp/auth"   # a file, so the token is not visible in the process list
  curl -fsSL -H "@$tmp/auth" "https://api.github.com/repos/$repo/tarball/$ref" -o "$tmp/site.tgz" \
    || die "Download failed. Check that the GitHub token can read $repo."
  mkdir "$tmp/src"; tar -xzf "$tmp/site.tgz" -C "$tmp/src" --strip-components=1
  [ -f "$tmp/src/index.php" ] || die "The download is incomplete."
  chmod -R u=rwX,go=rX "$tmp/src"

  echo "Building..."
  docker build -q --pull -t "$name:new" -f "$tmp/src/docker/Dockerfile" "$tmp/src" >/dev/null

  if [ ! -s config.php ]; then
    new=1; key="$(od -An -N20 -tx1 /dev/urandom | tr -d ' \n')"
    if { : >/dev/tty; } 2>/dev/null; then tty=1; fi
    if [ -z "${SITE_URL:-}" ] && [ $tty = 1 ]; then
      echo; read -rp "Website address [https://www.millenniumgroup.com]: " SITE_URL </dev/tty
    fi
    SITE_URL="${SITE_URL:-https://www.millenniumgroup.com}"
    [[ "$SITE_URL" =~ ^https?://[A-Za-z0-9.:-]+/?$ ]] || die "The address must look like https://www.example.com"
    if [ -z "${SMTP_USER:-}" ] && [ $tty = 1 ]; then
      echo; echo "Email: enter your mail server, or press Enter to set it up later."
      read -rp "SMTP server: " SMTP_HOST </dev/tty
      if [ -n "$SMTP_HOST" ]; then
        read -rp "SMTP user: " SMTP_USER </dev/tty
        read -rsp "SMTP password (hidden): " SMTP_PASS </dev/tty; echo
      fi
    fi
    SETUP_KEY="$key" SITE_URL="$SITE_URL" SMTP_HOST="${SMTP_HOST:-}" SMTP_USER="${SMTP_USER:-}" SMTP_PASS="${SMTP_PASS:-}" \
      docker run --rm -e SETUP_KEY -e SITE_URL -e SMTP_HOST -e SMTP_USER -e SMTP_PASS "$name:new" php /opt/make-config.php > config.new
    docker run --rm -i "$name:new" php -l < config.new >/dev/null || die "The settings file could not be written."
    mv config.new config.php
  fi
  # the web server's group (33) may read the settings; nobody else
  docker run --rm -v "$dir/config.php:/c" "$name:new" sh -c 'chgrp 33 /c && chmod 640 /c'

  echo "PORT=$port" > .env
  cat > compose.yml <<YML
name: $name
services:
  web:
    image: $name:latest
    container_name: $name
    restart: unless-stopped
    ports: ["\${PORT}:80"]
    volumes: &files
      - ./config.php:/var/www/html/app/config.php:ro
      - data:/var/www/html/app/data
  jobs:   # updates the jobs from JobDiva every 30 minutes, once its sign-in is in config.php
    image: $name:latest
    container_name: $name-jobs
    restart: unless-stopped
    user: www-data
    init: true
    command: ["sh", "-c", "while sleep 60; do php /var/www/html/app/tools/sync-jobs.php --scheduled; sleep 1740; done"]
    volumes: *files
volumes:
  data:
YML
  docker image inspect "$name:latest" >/dev/null 2>&1 && docker tag "$name:latest" "$name:previous"
  docker tag "$name:new" "$name:latest"; docker rmi "$name:new" >/dev/null
  docker compose up -d --force-recreate || die "Could not start. If port $port is in use, run the command again with PORT=another number."

  echo "Checking..."
  local ok=0 i page
  for i in $(seq 1 20); do
    page="$(curl -fs -H 'X-Forwarded-Proto: https' "http://127.0.0.1:$port/jobs.php" 2>/dev/null || true)"
    case "$page" in *"Millennium Group"*) ok=1; break ;; esac
    sleep 1
  done
  [ $ok = 1 ] || { docker logs --tail 30 "$name"; die "The website did not answer. See the log above."; }
  for i in app/config.php app/config.sample.php app/data/millgroup.sqlite; do
    [ "$(curl -s -o /dev/null -w '%{http_code}' -H 'X-Forwarded-Proto: https' "http://127.0.0.1:$port/$i")" = 403 ] \
      || { docker compose stop; die "/$i is not blocked, so the site was stopped."; }
  done

  ip="$(hostname -I 2>/dev/null | awk '{print $1}')"
  echo; echo "The website is running on this server, port $port."
  if [ $new = 1 ]; then
    echo; echo "1. Point $SITE_URL at:  http://${ip:-this-server}:$port  (Cloudflare Tunnel or another HTTPS proxy)"
    echo "2. Open ${SITE_URL%/}/admin/setup.php and create your staff account with this setup key:"
    echo "     $key"
    echo "3. Then clear 'setup_key' in $dir/config.php"
    echo "4. JobDiva: fill in 'jobdiva' in the same file when you have the API sign-in"
    echo "After changing config.php:  cd $dir && docker compose up -d --force-recreate"
  fi
}
main "$@"
