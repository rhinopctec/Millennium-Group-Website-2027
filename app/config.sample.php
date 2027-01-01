<?php
/*
 * Millennium Group website settings.
 *
 * 1. Copy this file to  app/config.php
 * 2. Fill in the values marked CHANGE ME
 * 3. Never put config.php inside public_html, never commit it to git.
 */
return [

    // ---------------------------------------------------------------- Site
    'site' => [
        'name'            => 'Millennium Group',
        'url'             => 'https://www.millenniumgroup.com',  // CHANGE ME if your domain is different (no trailing slash)
        'base_path'       => '',                          // leave '' when the site is at the domain root
        'phone_primary'   => '1-888-308-2709',            // shown at the top of every page
        'whatsapp'        => '',                          // WhatsApp username, or a phone number with country code; leave '' to hide
        'email_public'    => 'recruiting@millgroupusa.com',
        'email_support'   => 'recruiting@millgroupusa.com',  // CHANGE ME when there is a support mailbox
        'email_sales'     => 'sales@millgroupusa.com',
        'email_heroes'    => 'HelpingOurHeroes@millgroupusa.com',
        'hours'           => '',                          // opening hours; leave '' to hide
        'timezone'        => 'America/Chicago',

        'offices' => [
            ['city' => 'Austin, TX (headquarters)', 'address' => "3801 N Capital of Texas, Suite E-200\nAustin, TX 78746"],
            ['city' => 'Dallas, TX', 'address' => "6860 North Dallas Parkway, Suite 200\nPlano, TX 75024"],
            ['city' => 'San Antonio, TX', 'address' => "10919 Wurzbach Rd\nSan Antonio, TX 78230"],
            ['city' => 'Chicago, IL', 'address' => "1 South Dearborn St, 21st Floor\nChicago, IL 60603"],
            ['city' => 'Tampa, FL', 'address' => "2202 N. West Shore Blvd, Suite 200\nTampa, FL 33607"],
            ['city' => 'Tempe, AZ', 'address' => "60 E Rio Salado Parkway, Suite 900\nTempe, AZ 85281"],
            ['city' => 'Cedar Lake, IN', 'address' => "9603 W 133rd Ave\nCedar Lake, IN 46303"],
        ],
        'social' => [
            'LinkedIn'  => 'https://www.linkedin.com/company/millennium-group/',
            'Facebook'  => 'https://www.facebook.com/millgroupusa/',
            'Instagram' => 'https://www.instagram.com/Millgroupusa',
            'X'         => 'https://twitter.com/Millgroupusa',
        ],

        // Texas DIR contract page. Links are in the same order as 'government.doc' in app/lang/en.php.
        'dir' => [
            'contract' => 'DIR-CPO-5642',
            'name' => 'Sylvia Kubiak', 'phone' => '512-507-2639', 'email' => 'Sylvia@millgroupusa.com',
            'links' => [
                'https://dir.texas.gov/contracts/dir-cpo-5642',
                'https://dir.texas.gov/cooperative-contracts',
                'https://dir.texas.gov/cooperative-contracts/it-staffing-services',
                // These two PDFs are on the current website: copy its "files" folder to the new server before switching.
                'https://www.millenniumgroup.com/files/DIR-CPO-5642%20Appendix%20C%20ITSAC%20Not-To-Exceed%20Rates.pdf',
                'https://www.millenniumgroup.com/files/DIR-CPO-5642%20Appendix%20D%20ITSAC%20Job%20Categ..Title%20Descriptions%20per%20Amendment%201.pdf',
            ],
        ],

        // Link customers open to start a remote session (your own remote support server).
        // Leave '' to hide the "Recommended" remote session button.
        'remote_support_url' => '',
    ],

    // ---------------------------------------------------------------- Jobs
    // Public address of the JobDiva candidate portal. "Apply now" adds the job's portal number to it.
    'jobs' => [
        'portal_url' => 'https://www1.jobdiva.com/portal/?a=02jdnwmqoxpkrxeqcezr9nu9k0ujhe0754lfitnlp0dp4hjumm9pi11ngexfqdt2',

        // Automatic updates from JobDiva. JobDiva support gives you the client ID. The user is an API-only user,
        // made in JobDiva under Settings > My Team > Add User. Leave client_id '' to turn updates off.
        'jobdiva' => [
            'client_id'     => '',
            'username'      => '',
            'password'      => '',
            'portal_id'     => '',     // leave '' to find it automatically
            'every_minutes' => 30,
            // Jobs without a public posting text are skipped. Set to true to show JobDiva's job description instead,
            // but only if your recruiters never write client names or rates in it.
            'use_job_description' => false,
        ],
    ],

    // ---------------------------------------------------------------- Database
    // MySQL 8 (recommended). Set 'driver' => 'sqlite' to use a file in app/data instead (needs pdo_sqlite).
    'db' => [
        'driver'   => 'mysql',
        'host'     => '127.0.0.1',      // MySQL in Docker with port 3306 published: 127.0.0.1
                                        // PHP running in the same Docker network: the MySQL container/service name
        'port'     => 3306,
        'name'     => 'millgroup',   // MYSQL_DATABASE
        'user'     => 'docker',         // MYSQL_USER
        'password' => 'CHANGE ME',      // MYSQL_PASSWORD from your docker-compose / .env
    ],

    // ---------------------------------------------------------------- Email
    'mail' => [
        // 'smtp' sends real email. 'log' only writes emails to app/data/mail.log (handy for testing).
        // Starts as 'log' so nothing is sent until you fill in your mail server below, then set 'smtp'.
        'transport'  => 'log',
        'host'       => 'mail.example.com',              // CHANGE ME: your mail provider's SMTP server
        'port'       => 587,
        'username'   => 'recruiting@millgroupusa.com',
        'password'   => 'CHANGE ME',                       // mailbox or app password
        'from_email' => 'recruiting@millgroupusa.com',
        'from_name'  => 'Millennium Group Help Desk',
        'staff_to'   => 'recruiting@millgroupusa.com',        // where new tickets and messages are announced
    ],

    // ---------------------------------------------------------------- Spam protection
    // Cloudflare Turnstile keys (Cloudflare dashboard > Turnstile). Leave both '' to turn it off.
    'turnstile' => [
        'site_key'   => '',
        'secret_key' => '',
    ],

    // ---------------------------------------------------------------- Millie chat
    // Without a key Millie uses the prepared answers in app/lib/chat.php (free, nothing leaves the visitor's browser).
    // With a key from platform.claude.com she answers with AI. Set a monthly spend limit there too.
    'chat' => [
        'enabled'          => true,                 // false hides the chat
        'api_key'          => '',                   // keep it secret: only in config.php on the server
        'model'            => 'claude-haiku-5-5',   // small, fast and low cost
        'per_visitor_hour' => 30,                   // questions per visitor per hour
        'per_day'          => 500,                  // questions per day for the whole site; after that, prepared answers
    ],

    // ---------------------------------------------------------------- Security
    'security' => [
        // true when the site is served through Cloudflare, so the visitor's real IP is used for rate limits.
        // Only set this if your origin server is NOT reachable directly (e.g. Cloudflare Tunnel or firewall).
        'behind_cloudflare' => true,

        // One-time key for creating the first staff account at /admin/setup.php.
        // Put any long random text here, use it once, then set it back to ''.
        'setup_key' => '',

        // Staff are signed out after this many minutes without activity.
        'admin_idle_minutes' => 30,
    ],
];
