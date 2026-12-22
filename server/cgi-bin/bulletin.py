#!/usr/bin/python3.9
"""WSGI/CGI entry point for bulletin pages, reached via ``/bulletin.php``.

Runs as a standard WSGI application wrapped in ``wsgiref.handlers.CGIHandler``
so it works under shared-hosting CGI today and can move to any WSGI server
without code changes.
"""
from __future__ import annotations

import os
import sys
from typing import Any, Callable, Iterable, Mapping
from urllib.parse import parse_qs

WEB_ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if WEB_ROOT not in sys.path:
    sys.path.insert(0, WEB_ROOT)

StartResponse = Callable[[str, list[tuple[str, str]]], Any]


def app(environ: Mapping[str, Any], start_response: StartResponse) -> Iterable[bytes]:
    """Handle one HTTP request for a bulletin page and return UTF-8 HTML bytes."""
    import site_config
    from bulletins import db as bulletin_db, view

    # Keep the last value when a query parameter is repeated.
    raw_query = environ.get('QUERY_STRING', '')
    params = {k: v[-1] for k, v in parse_qs(raw_query, keep_blank_values=True).items()}
    config = site_config.load()
    db = bulletin_db.connect(config, text_results=True)
    try:
        body = view.page(
            WEB_ROOT,
            db,
            params,
            config['master_password'],
            log=lambda msg: print(msg, file=sys.stderr),
        )
    finally:
        db.close()
    start_response('200 OK', [('Content-Type', 'text/html; charset=UTF-8')])
    return [body.encode('utf-8')]


if __name__ == '__main__':
    from wsgiref.handlers import CGIHandler

    CGIHandler().run(app)
