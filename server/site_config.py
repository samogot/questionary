"""Deployment settings and secrets, loaded from a JSON file outside the web root.

Same file and lookup rules as lib/php/site_config.php: $QUESTIONARY_CONFIG if set,
otherwise <home>/.site-config/<domain dir>/<site dir>.json. Format: see config/README.md.
"""
import json
import os

_REQUIRED = ('mysql_host', 'mysql_user', 'mysql_password', 'mysql_database',
             'master_password', 'recaptcha_secret')


def config_path() -> str:
    env = os.environ.get('QUESTIONARY_CONFIG')
    if env:
        return env
    root = os.path.dirname(os.path.abspath(__file__))
    domain = os.path.dirname(root)
    home = os.path.dirname(domain)
    return os.path.join(home, '.site-config', os.path.basename(domain), os.path.basename(root) + '.json')


def load() -> dict:
    path = config_path()
    with open(path, encoding='utf-8') as f:
        data = json.load(f)
    missing = [k for k in _REQUIRED if not isinstance(data.get(k), str) or not data[k]]
    if missing:
        raise RuntimeError(f'{path}: missing or empty keys: {", ".join(missing)}')
    return data
