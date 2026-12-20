# Server configuration and secrets

Secrets are not in the repo. PHP (`lib/php/site_config.php`) and Python (`site_config.py`) read them
from **`config/secrets.php`** in the web root, or from `$QUESTIONARY_CONFIG` if that environment
variable is set.

Why inside the web root: the hosting's `open_basedir` only lets PHP read the web root itself
(`~/iris-psy.org.ua/questionary`), so a file in the home directory can't be used. The file is
protected twice:

- `.htaccess` answers 404 for everything under `config/`;
- its first line is `<?php exit; ?>`, so even if PHP serves it, the response is empty.

It is not in git (`.gitignore`), deploys never upload or delete it, and each site copy (production,
staging) has its own, so they can't share credentials by accident. `deploy/targets.json` lists it
under `required_remote_files`, so a deploy stops before uploading anything if it's missing.

Format: the guard line, then JSON with all keys present and non-empty (pages answer HTTP 500
otherwise):

```
<?php exit; ?>
{
  "mysql_host": "irispsy.mysql.tools",
  "mysql_user": "...",
  "mysql_password": "...",
  "mysql_database": "...",
  "master_password": "...",
  "recaptcha_secret": "..."
}
```

- `master_password`: the shared admin password accepted by `getBase.php`, `showBase.php`,
  `generate.php` and `bulletin.php`.
- `recaptcha_secret`: the server-side reCAPTCHA key used by `register_new*.php`.

Make it readable only by your account: `chmod 600 config/secrets.php`.
