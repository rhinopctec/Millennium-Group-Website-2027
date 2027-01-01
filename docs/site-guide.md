# Website guide

For the people who use and look after the Millennium Group website.

- [What is on the site](#what-is-on-the-site)
- [For staff](#for-staff): tickets, messages, jobs, accounts
- [For the administrator](#for-the-administrator): settings, email, updates, backups
- [Changing texts and pictures](#changing-texts-and-pictures)
- [Problems](#problems)
- Separate guide: [JobDiva setup](jobdiva-setup.md)
- To install the site, see the [README](../README.md)

## What is on the site

| Page | Address | What visitors do there |
| --- | --- | --- |
| Home | `/` | Search jobs, see all open jobs and career fields |
| Find a job | `/jobs.php` | Search by title, skill or city, and filter by career field |
| Services | `/services.php` | Read about staffing, software, risk and marketing |
| Government | `/government.php` | Find the Texas DIR contract details |
| About | `/about.php` | Read about the company and its offices |
| Contact | `/contact.php` | Send a message |
| Help desk | `/helpdesk/` | Open a ticket, check a ticket, read quick guides |
| Remote support | `/remote-support.php` | Download the app a technician asked for |

**Apply now** opens the job in the JobDiva candidate portal. **Ask Millie** is the chat on every page.

## For staff

Sign in at `/admin/`. You are signed out after 30 minutes without activity, and after 8 hours in any case. After five wrong passwords, wait 15 minutes.

### Tickets

![Ticket list](../.github/screenshots/4-tickets.png)

A customer fills in the form at `/support.php`. They get a ticket number like `MIL-7KQ4M2` and a private link by email. New tickets are emailed to the staff mailbox too.

1. Open **Tickets**. The list starts with the active ones; use the buttons to filter, or search by number, name, email or subject.
2. Open a ticket and choose:
   - **Reply to customer:** emailed to them, and shown on their ticket page.
   - **Internal note:** only staff see it.
3. Choose the status after your reply. It is **Waiting on customer** unless you change it.
4. Press **Send**.

| Status | Meaning |
| --- | --- |
| New | Nobody has answered yet |
| In progress | Staff are working on it |
| Waiting on customer | You asked something |
| Resolved | The problem is solved |
| Closed | Finished |

Under **Update ticket** you can change the status or urgency without writing. **Customer link** is the customer's private page: only give it to that customer. Deleting a ticket can't be undone, so use it for spam and duplicates.

If a customer loses their link, they can get it again at `/helpdesk/status.php` with their ticket number and email address.

### Messages

Messages from the contact form are under **Messages**.

- **Mark handled** takes it off the list. **All** shows it again.
- **Convert to ticket** lets you answer on the site. Your first reply emails the customer their link.
- **Delete** can't be undone.

### Jobs

**When JobDiva updates are on,** jobs come and go by themselves. You can:

- press **Update now** instead of waiting for the next update,
- **Hide** or **Show** a job,
- open a job to change its career field.

Change the title, place or text in JobDiva.

**When updates are off, or for a job that is not in JobDiva:**

1. Press **Add a job**.
2. Fill in the title, location, career field and description. Start list items with a dash and a space.
3. Add the JobDiva number if it has one. It is the number at the end of the job's portal address. Without it, **Apply now** opens the contact form.
4. Press **Save job**. It is on the site right away.

Use **Close** when a job is filled; you can reopen it. **Delete** is permanent.

### Your account

Press your name in the menu to change your password (12 characters or more) and see your recent sign-ins. The link to the site check is there too.

## For the administrator

### Where things are

| | Docker | LAMP |
| --- | --- | --- |
| Settings | `~/docker/millennium-web/config.php` | `/etc/millennium-web/config.php` |
| Website files | inside the container | `/var/www/millennium` |
| Database | SQLite, in the Docker volume `millennium-web_data` | MySQL or MariaDB, `millgroup` |
| Error log | `app/data/php-error.log` in the container | `/var/lib/millennium-web/php-error.log` |
| Port | 8098 | 80 |

After you change the settings with Docker, run this. On a LAMP server they work right away.

```bash
cd ~/docker/millennium-web && docker compose up -d --force-recreate
```

### Settings worth checking

| Setting | What it does |
| --- | --- |
| `site.url` | The website address, used in emails. It must be right, or ticket links won't work |
| `site.phone_primary`, `site.email_public`, `site.offices` | Contact details on the site |
| `mail.staff_to` | The mailbox that gets new tickets and messages |
| `jobs.jobdiva` | See [JobDiva setup](jobdiva-setup.md) |
| `turnstile` | Cloudflare spam check on the forms. Fill in both keys, or neither |
| `chat.api_key` | AI answers for Millie. Without it she uses prepared answers |
| `security.behind_cloudflare` | `true` only if visitors can't reach the server without Cloudflare |
| `security.setup_key` | Set it to `''` once the first staff account exists |

### Email

The site does not send email until you fill in `mail`: `host`, `port`, `username`, `password` and `from_email`, and change `transport` from `'log'` to `'smtp'`. Then open `/admin/health.php` and send a test email. Your mail provider must allow the site to send from that address.

### Add staff, or reset a password

The first account is made at `/admin/setup.php`. For more people, or a forgotten password, use this. It asks for the password.

Docker:

```bash
docker exec -it -u www-data millennium-web php app/tools/create-admin.php jane "Jane Smith"
```

LAMP:

```bash
sudo -u www-data php /var/www/millennium/app/tools/create-admin.php jane "Jane Smith"
```

The name in quotes is what customers see. There is no button to remove a staff account: when someone leaves, run the same command with their username and a new password that only you know.

### Update the website

Run the install command from the [README](../README.md) again. Settings, tickets and jobs are kept. Make a backup first.

### Back up

Keep the copies on another computer. They contain customer details and passwords.

Docker (the site is offline for a few seconds):

```bash
cd ~/docker/millennium-web && docker compose stop && docker cp millennium-web:/var/www/html/app/data ./backup-data && cp config.php backup-config.php; docker compose start
```

Move `backup-data` and `backup-config.php` away before the next backup.

LAMP:

```bash
sudo sh -c 'umask 077; mysqldump --single-transaction millgroup > /root/millgroup-backup.sql && cp /etc/millennium-web/config.php /root/millgroup-config.php'
```

### Site check

`/admin/health.php` tests the server, database, email and JobDiva, and shows the last errors. Look there first when something is wrong.

## Changing texts and pictures

Change these in the GitHub repository, then run the install command on the server. Changes made directly on the server are lost at the next update.

- **Texts:** `app/lang/en.php`. Words between `*asterisks*` in titles are shown in orange.
- **Pictures:** `assets/img/team-NAME.jpg`, 1200 x 900. The list `TEAM_PICTURES` in `app/lib/jobs.php` says which page shows which picture, and holds the descriptions for screen readers.
- **Millie's prepared answers:** `app/lib/chat.php`, with the texts in `app/lang/en.php`.
- **Contact details, offices and DIR contact:** in the settings file on the server, not in GitHub.

The repository is public: never put passwords, keys or customer data in it.

## Problems

| Problem | What to do |
| --- | --- |
| No emails arrive | Open `/admin/health.php`. If the email mode is `log`, nothing is sent yet. Otherwise send a test and check spam |
| Ticket links in emails don't work | Correct `site.url` in the settings |
| "Too many failed attempts" | Wait 15 minutes, or reset the password |
| The browser says "too many redirects" | The server doesn't know visitors use HTTPS. Your proxy must send the `X-Forwarded-Proto: https` header. Cloudflare does this by itself |
| The address with the port number doesn't open | That is normal: the site always switches to HTTPS. Use the domain name |
| Jobs are old | See [JobDiva setup](jobdiva-setup.md#problems) |
| PDFs on the Government page don't open | Add the `files` folder of the old website to the repository, next to `index.php`, and run the install command again. The addresses are in `site.dir.links` in the settings |
| "Site not configured yet" | The settings file is missing. Run the install command again |
