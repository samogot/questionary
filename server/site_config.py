"""Deployment settings and secrets.

Same file and rules as lib/php/site_config.php: $QUESTIONARY_CONFIG if set, otherwise
config/secrets.php in the web root (a PHP guard line followed by JSON).
Format: see config/README.md.
"""
import json
import os

_REQUIRED = ('mysql_host', 'mysql_user', 'mysql_password', 'mysql_database',
             'master_password', 'recaptcha_secret')


def config_path() -> str:
    env = os.environ.get('QUESTIONARY_CONFIG')
    if env:
        return env
    return os.path.join(os.path.dirname(os.path.abspath(__file__)), 'config', 'secrets.php')


def load() -> dict:
    path = config_path()
    with open(path, encoding='utf-8') as f:
        text = f.read()
    if text.startswith('<?php'):
        text = text.split('\n', 1)[1] if '\n' in text else ''
    data = json.loads(text)
    missing = [k for k in _REQUIRED if not isinstance(data.get(k), str) or not data[k]]
    if missing:
        raise RuntimeError(f'{path}: missing or empty keys: {", ".join(missing)}')
    return data
