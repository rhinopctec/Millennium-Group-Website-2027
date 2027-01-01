# Millennium Group website

A redesign of millenniumgroup.com: job search, services, Texas DIR contract page, help desk and a chat guide named **Millie**. Plain PHP 8.1+, in English.

To look at it without a server, open `Millennium website preview.html` in the folder above. Forms in the preview do not send anything.

![Home page](.github/screenshots/1-home.png)

| Jobs | Phone |
| --- | --- |
| ![Jobs page](.github/screenshots/2-jobs.png) | <img src=".github/screenshots/3-phone.png" alt="Home page on a phone" width="300"> |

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

If the host allows it, place the `app` folder one level above the web root. Otherwise `.htaccess` blocks access to it (Apache with `AllowOverride All`).

## Before going live

- Copy the `files` folder of the current website to the new server. The DIR page links to two PDFs in it.
- Check the addresses, phone numbers and DIR contact in `app/config.php`.
- Set a support mailbox in `site.email_support`. It uses the recruiting mailbox for now.
- Turn on the JobDiva updates (see Jobs below).

## Jobs

The job list follows the jobs posted on your JobDiva candidate portal. About every 30 minutes the site adds new jobs, updates changed ones and closes jobs that are no longer posted. If JobDiva cannot be reached, the list stays as it was.

**Turn it on**

1. Ask JobDiva support for API access: a **client ID**, and permission for `PortalJobsList`, `JobsDetail` and `getPortals`.
2. In JobDiva, create an API-only user under Settings > My Team > Add User.
3. Put the client ID and that user's sign-in in `jobs.jobdiva` in `app/config.php` on the server.
4. Run `php app/tools/sync-jobs.php --check` (with Docker: `docker exec -u www-data millennium-web php app/tools/sync-jobs.php --check`; on a LAMP install: `sudo -u www-data php /var/www/millennium/app/tools/sync-jobs.php --check`). It shows what JobDiva sends and changes nothing.
5. If you set the site up by hand, add a cron job: `0,30 * * * * php /path/to/app/tools/sync-jobs.php`. Without it, updates only run when people visit, and only on PHP-FPM or LiteSpeed.

**Staff** see the last update and an **Update now** button at `/admin/jobs.php`. They can hide a JobDiva job and choose its career field; the text is changed in JobDiva. They can also add their own jobs: a job without a JobDiva number is never touched by the updates, and its **Apply now** button opens the contact form.

**Skipped jobs:** a job without a public posting text is not shown, because JobDiva's internal description may name the client. See `use_job_description` in the settings.

Until the updates are on, the site shows the 20 jobs that were on the old website on January 1, 2027 (`app/content/jobs.json`).

## Help desk

Customers send a request at `/support.php`, get a ticket number and a private link, and follow the replies there. Staff sign in at `/admin/` to answer tickets, read contact messages and edit jobs. There is no separate staff dashboard.

## Texts

All texts are in `app/lang/en.php`. Words between `*asterisks*` in titles are shown in orange.

## Pictures

The recruiter pictures are `assets/img/team-NAME.jpg`. The list `TEAM_PICTURES` in `app/lib/jobs.php` says which one each page and career field shows, with its description. To swap a picture, save a new one (1200 x 900) under the same name, or change the name in the list. The full-size originals are in the `Team originals` folder next to the site.

## Millie chat

- **Without a key** she uses the prepared answers in `app/lib/chat.php`. This is free, and questions never leave the visitor's browser.
- **With an API key** from [platform.claude.com](https://platform.claude.com) in `chat.api_key` she answers with AI, using only the facts on this site. If the AI cannot be reached or a limit is hit, she goes back to the prepared answers. Set a monthly spend limit on the account.

Keep the key only in `app/config.php` on the server. The privacy page changes its chat paragraph by itself when AI is on.
