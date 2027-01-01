# Millennium Group website

A redesign of millenniumgroup.com: job search, services, Texas DIR contract page, help desk and a chat guide named **Millie**. Plain PHP 8.1+, in English.

To look at it without a server, open `Millennium website preview.html` in the folder above. Forms in the preview do not send anything.

![Home page](.github/screenshots/1-home.png)

| Jobs | Phone |
| --- | --- |
| ![Jobs page](.github/screenshots/2-jobs.png) | <img src=".github/screenshots/3-phone.png" alt="Home page on a phone" width="300"> |

## Set up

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
- Confirm that the job list is up to date (see below).

## Jobs

Staff add, edit, close and delete jobs at `/admin/jobs.php`. The list does not update from JobDiva by itself. The first 20 jobs are a copy of the ones on the old website on January 1, 2027 (`app/content/jobs.json`).

**JobDiva number** is the number at the end of the job's portal address. With it, **Apply now** opens that job in the candidate portal. Without it, the button opens the contact form. The portal address is `jobs.portal_url` in `app/config.php`.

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
