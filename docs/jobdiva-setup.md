# JobDiva setup

This connects the website to JobDiva, so the job list updates by itself. Until you do this, the site shows the 20 jobs copied from the old website on January 1, 2027, and staff can edit them by hand.

**You need:** a JobDiva administrator, and someone who can sign in to the web server.

> The connection follows JobDiva's published API and was tested against a stand-in server, not yet against a real JobDiva account. Do step 4 before you turn it on: it shows what your account really sends and changes nothing.

## 1. Ask JobDiva for a client ID

Write to JobDiva support (support@jobdiva.com):

> We want to show the jobs from our candidate portal on our own website through your API. Please send us:
> 1. Our API client ID (integration client ID).
> 2. Access for our API user to these calls: `PortalJobsList`, `JobsDetail` and `getPortals`.
> 3. The portal ID of our candidate portal.

If the old website already used the JobDiva API, its developer may have a client ID. Still make a new API user for this site.

## 2. Make an API user in JobDiva

1. Sign in to JobDiva as an administrator.
2. Go to **Settings > My Team > Add User**.
3. Add a user only for the website. Don't use a recruiter's account: the site would stop updating when that person changes their password.
4. Turn on the option that only allows JobDiva API calls.
5. Keep the username and password in your password manager.

## 3. Put the sign-in on the server

Open the settings file:

| Install | Command |
| --- | --- |
| Docker | `nano ~/docker/millennium-web/config.php` |
| LAMP | `sudo nano /etc/millennium-web/config.php` |

Find `'jobdiva'` and fill it in:

```php
'jobdiva' => [
    'client_id'     => '1234',
    'username'      => 'website@example.com',
    'password'      => 'the API user password',
    'portal_id'     => '',     // leave '' to find it automatically
    'every_minutes' => 30,
    'use_job_description' => false,
],
```

Keep the quotes and commas. If the password has a `'` or a `\` in it, put a `\` before that character.

**With Docker,** load the new settings. The first update then starts by itself after about a minute, so do step 4 right away:

```bash
cd ~/docker/millennium-web && docker compose up -d --force-recreate
```

**On a LAMP server** the settings work as soon as you save. The next update starts at the next full or half hour.

Never put these values in GitHub, email or chat. The repository is public.

## 4. Check what JobDiva sends

This changes nothing on the site.

Docker:

```bash
docker exec -u www-data millennium-web php app/tools/sync-jobs.php --check
```

LAMP:

```bash
sudo -u www-data php /var/www/millennium/app/tools/sync-jobs.php --check
```

You get two lines per job: number, job code, title, place and career field, then the start of the text. Look for:

- **The right jobs.** Compare the list with your candidate portal.
- **`NO PUBLIC TEXT`.** See [Jobs without a public text](#jobs-without-a-public-text).
- **`Field names JobDiva sent`,** the last line but one. If titles, places or texts are empty, JobDiva uses other names than expected. Add them to `JOBDIVA_FIELDS` at the top of `app/lib/jobdiva.php`, or give this line to your developer. It has names only, no job or client data.

## 5. Run the first update

1. Sign in at `/admin/` and open **Jobs**.
2. Press **Update now**.
3. The message says how many jobs are open, added and closed.
4. Open one job on the website and press **Apply now**. It should open that job in the JobDiva portal.

![Staff jobs page](../.github/screenshots/5-staff-jobs.png)

From now on the site updates every 30 minutes. Both installers set this up for you.

## How the updates work

| In JobDiva | On the website |
| --- | --- |
| A job is posted on the candidate portal | It appears, with a career field chosen from its title |
| The title, place or text changes | It is updated |
| A job is taken off the portal | It is closed. It comes back if it is posted again |
| JobDiva is down, or sends an empty list | Nothing changes |

- **Career field:** the site guesses it. Staff can change it under **Jobs**, and updates keep their choice.
- **Hide:** staff can hide a JobDiva job. It stays hidden until they press **Show**, or until it leaves the portal.
- **Your own jobs:** a job that staff add without a JobDiva number is never changed by the updates.
- **Private data:** JobDiva also sends client names, contacts and rates. The site only reads the job number, code, title, place and text.

### Jobs without a public text

A new job without a public posting text in JobDiva is not shown. Staff see its code under **Jobs**. The best fix is to add a posting description in JobDiva.

You can set `use_job_description` to `true` to use JobDiva's internal job description instead. Only do this if your recruiters never write client names or rates in it, because it will be public.

## Problems

The last error is shown at `/admin/jobs.php` and `/admin/health.php`.

| Message | What to do |
| --- | --- |
| The JobDiva sign-in is not filled in yet | Fill in `client_id`, `username` and `password`. With Docker, run the command in step 3 again. |
| JobDiva did not accept the sign-in | Check all three values. Is the user active and allowed to use the API? |
| The JobDiva API user has no permission for ... | Ask JobDiva support to allow that call. |
| JobDiva has more than one portal | Put the right number from the message in `portal_id`. |
| JobDiva did not say which portal to use | Ask JobDiva support for the portal ID and put it in `portal_id`. |
| JobDiva returned no portal jobs | Check that jobs are posted on the candidate portal, and that `portal_id` is right. |
| JobDiva could not be reached | Check that the server can open `https://api.jobdiva.com`. |
| PHP cannot write to app/data | Run the install command again. |
| An update is already running | Wait a minute and try again. |

**Turn it off:** set `client_id` back to `''`. The jobs stay, and staff can edit them by hand again.

**Change the password:** change it in JobDiva, then repeat steps 3 and 4.

Official API documentation: <https://api.jobdiva.com/jobdiva-api.html>
