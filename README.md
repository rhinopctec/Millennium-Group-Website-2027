# Millennium Group website

A redesign of millenniumgroup.com: job search, services, Texas DIR contract page, help desk and a chat guide named **Millie**. Plain PHP 8.1+, in English.

To look at it without a server, open `Millennium website preview.html` in the folder above. Forms in the preview do not send anything.

![Home page](.github/screenshots/1-home.png)

| Jobs | Phone |
| --- | --- |
| ![Jobs page](.github/screenshots/2-jobs.png) | <img src=".github/screenshots/3-phone.png" alt="Home page on a phone" width="300"> |

## Guides

- **[Website guide](docs/site-guide.md):** tickets, messages and jobs for staff; settings, email, updates and backups for the administrator.
- **[JobDiva setup](docs/jobdiva-setup.md):** make the job list update by itself.

## Install with Docker

On a Linux server with Docker and the Compose plugin, run this. Run it again to update; your settings, tickets and jobs are kept.

```bash
curl -fsSL https://raw.githubusercontent.com/rhinopctec/Millennium-Group-Website-2027/main/install.sh | bash
```

- **If the repository is private,** make a fine-grained GitHub token for only this repository with **Contents: Read-only**, and use this instead:

  ```bash
  read -rsp "GitHub token: " GH_TOKEN </dev/tty; echo; export GH_TOKEN; curl -fsSL -H "Authorization: Bearer $GH_TOKEN" -H "Accept: application/vnd.github.raw+json" https://api.github.com/repos/rhinopctec/Millennium-Group-Website-2027/contents/install.sh | bash
  ```

- It asks for the website address and the mail server, then prints the key for creating the first staff account.
- The site runs on port 8098 and needs HTTPS in front of it, such as a Cloudflare Tunnel. Opening the port directly redirects to HTTPS.
- Settings are in `~/docker/millennium-web/config.php`. After a change, run `docker compose up -d --force-recreate` in that folder.
- It uses SQLite and updates the jobs from JobDiva every 30 minutes by itself, once the sign-in is filled in. No cron job is needed.

## Install on a LAMP server, without Docker

On Ubuntu 22.04 or newer, or Debian 12, with Apache, MySQL or MariaDB, and PHP 8.1 or newer. Missing parts are installed. Run it again to update; your settings, tickets and jobs are kept.

```bash
curl -fsSL https://raw.githubusercontent.com/rhinopctec/Millennium-Group-Website-2027/main/install-lamp.sh | sudo bash
```

- It asks for the website address, whether visitors only come through Cloudflare, and the mail server. Then it prints the key for creating the first staff account.
- It makes its own folder (`/var/www/millennium`), Apache site and database (`millgroup`). Other websites on the server stay as they are.
- Visitors need HTTPS: use Cloudflare, or Certbot: `sudo certbot --apache -d www.example.com`.
- Settings are in `/etc/millennium-web/config.php`, logs in `/var/lib/millennium-web`. Changes to the settings work right away.
- Jobs update from JobDiva every 30 minutes through `/etc/cron.d/millennium-web`, once the sign-in is filled in.
- If an update fails its check, the previous version is put back.
- MySQL root has a password? Make an empty database and a user for it, and add `DB_NAME=... DB_USER=... DB_PASS=...` after `sudo`.

## Set up by hand

1. Copy `app/config.sample.php` to `app/config.php` and fill in the values marked `CHANGE ME`. Never commit it.
2. Create a MySQL 8 database named `millgroup`. The site creates its tables and adds the first 20 jobs on the first visit.
3. Give PHP write access to `app/data`.
4. Put a long random text in `security.setup_key`, open `/admin/setup.php`, create the first staff account, then set the key back to `''`.
5. Open `/admin/health.php` to check the server and send a test email. Email starts as `log` (written to `app/data/mail.log`); set `mail.transport` to `smtp` to send for real.
6. Add a cron job for the JobDiva updates, running as the web server's user: `0,30 * * * * php /path/to/app/tools/sync-jobs.php --scheduled`.

If the host allows it, place the `app` folder one level above the web root. Otherwise `.htaccess` blocks access to it (Apache with `AllowOverride All`).

## Before going live

- Add the `files` folder of the current website to this repository, next to `index.php`, and install again. The DIR page links to two PDFs in it. Don't copy it to the server by hand: an update would remove it.
- Check the addresses, phone numbers and DIR contact in `app/config.php`.
- Set a support mailbox in `site.email_support`. It uses the recruiting mailbox for now.
- Turn on the JobDiva updates: [JobDiva setup](docs/jobdiva-setup.md).

## Millie chat

- **Without a key** she uses the prepared answers in `app/lib/chat.php`. This is free, and questions never leave the visitor's browser.
- **With an API key** from [platform.claude.com](https://platform.claude.com) in `chat.api_key` she answers with AI, using only the facts on this site. If the AI cannot be reached or a limit is hit, she goes back to the prepared answers. Set a monthly spend limit on the account.

Keep the key only in `app/config.php` on the server. The privacy page changes its chat paragraph by itself when AI is on.
