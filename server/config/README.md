# Server configuration and secrets

Secrets are not in the repo. PHP (`lib/php/site_config.php`) and Python (`site_config.py`) read them
from one JSON file **outside the web root**:

- `$QUESTIONARY_CONFIG`, if that environment variable is set;
- otherwise `<home>/.site-config/<domain dir>/<site dir>.json`, following the hosting's `~/<domain>/<site>`
  layout, so other sites on the same account can keep their own files next to it.

On the hosting, the web root is `~/iris-psy.org.ua/questionary`, so production reads
`~/.site-config/iris-psy.org.ua/questionary.json`. A staging copy in `~/iris-psy.org.ua/questionary-staging`
would read `~/.site-config/iris-psy.org.ua/questionary-staging.json`, so the two can never share credentials
by accident.

Format (all keys required and non-empty; pages answer HTTP 500 otherwise):

```json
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

Make the file readable only by your account: `chmod 700 ~/.site-config && chmod 600 ~/.site-config/*/*.json`.
