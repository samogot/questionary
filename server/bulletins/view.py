"""HTML page rendering and scope access control for bulletins.

A bulletin page combines optional researcher-authored static HTML fragments
(header/intro and references) with summary tables computed from
``bulletin_data_<id>``. Query parameters:

- ``bulletin_id``: Study directory under ``android_asset/`` or one of the
  numeric aliases in :data:`NUMERIC_ID_ALIASES`.
- ``ind_type``: View scope — ``"all"`` (default), ``"self"``, ``"school"``,
  ``"city"``, or ``"region"``.
- ``ind_code``: Participant, school, city, or region numeric code for scoped views.
- ``pass``: Scope password (MD5 prefix of ``code + salt``) or master password
  for ``school``, ``city``, and ``region`` views.

Values coming from participant answers are HTML-escaped; researcher-authored
labels in ``bulletin.hjson`` and static HTML fragments are rendered verbatim so
intentional markup works. A failing table query renders an inline error notice
instead of aborting the rest of the page.
"""
from __future__ import annotations

import hashlib
import html
import os
from typing import Any, Callable, Mapping, Optional, Sequence

from . import aggregates, definition, values
from .db import Connection

TEMPLATES = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'templates')

NUMERIC_ID_ALIASES: dict[str, str] = {
    '0': 'prest14_ukr',
    '1': 'nrk_ukr',
    '2': 'test_selfregulation_ukr',
    '3': 'media18_ukr',
    '4': 'media20_ukr_uv',
    '5': 'media20_ukr_b',
    '6': 'media21_ukr_vd',
    '7': '2022exam_po',
    '8': '2022exam_PA',
    '9': '2023exam_pk',
    '10': '2023exam_pv',
    '11': '2023exam_kp',
    '12': '2023exam_mv',
    '13': '2024_foto_sam',
    '14': '2024_foto_sam/en',
    '15': '2024_tdmttw',
    '16': '2024_mvdt',
    '17': '2024_ctdmtd8-10',
    '18': '2024_atdmt12-17',
    '19': '2024_media_lv_ukr',
    '20': '2024_exam_pk',
}

MSG_BAD_CODE = 'Неправильний індивідуальний номер.<br><a href="bulletin.html">Повернутись назад</a>'
MSG_BAD_PASS = (
    'Неправильний пароль. Зверніться до <a href="mailto:zapyt_parolya@profprestige.org.ua">керівника '
    'дослідження</a> або виберіть інший тип перегляду. <br><a href="bulletin.html">Повернутись назад</a>'
)
MSG_NO_BULLETIN = 'Немає такого бюлетня.<br><a href="bulletin.html">Повернутись назад</a>'
MSG_TABLE_ERROR = '<p class="error">Помилка під час обчислення цієї таблиці.</p>'
SCOPE_TITLES: dict[str, str] = {
    'self': 'Я {}',
    'school': 'Моя школа {}',
    'city': 'Мій нас. пункт {}',
    'region': 'Моя область {}',
}
PASS_SALT: dict[str, str] = {'school': '', 'city': 'city', 'region': 'region'}


def _template(name: str) -> str:
    """Read a UTF-8 HTML template fragment from :data:`TEMPLATES`."""
    with open(os.path.join(TEMPLATES, name), encoding='utf-8') as f:
        return f.read()


def esc(value: Any) -> str:
    """Convert ``value`` to string and escape ``<``, ``>``, and ``&`` for HTML."""
    return html.escape(values.to_str(value), quote=False)


def label(mapping: Optional[Mapping[Any, Any]], key: Any) -> str:
    """Return the configured label for ``key``, or the HTML-escaped raw key."""
    val = values.lookup(mapping, key)
    return values.to_str(val) if values.is_truthy(val) else esc(key)


def table_html(
    quest: Mapping[str, Any],
    param: Mapping[str, Any],
    rows: Sequence[Sequence[Optional[str]]],
    ind_title: str,
) -> str:
    """Render the rows returned by :func:`aggregates.run` as an HTML ``<table>``.

    When column headers (``param['vars']``, ``quest['params']`` for ``1d``, or a
    scoped comparison title ``ind_title``) are present, pivots rows into a 2D
    matrix keyed by ``(answer_or_item_key, group_key)`` and fills missing scoped
    cells with ``"0.00"``. Otherwise renders a two-column key/value table.
    """
    col_vars = values.to_mapping(values.get_item(param, 'vars'))
    if ind_title:
        if col_vars:
            col_vars[-1] = ind_title
        else:
            col_vars = {0: 'Україна', -1: ind_title}
    if values.get_item(quest, 'type') == '1d':
        col_vars = values.to_mapping(values.get_item(quest, 'params'))
    row_vars = values.to_mapping(values.get_item(quest, 'vars'))

    table: list[list[tuple[str, str]]] = []
    if col_vars:
        data_map: dict[Any, dict[Any, Optional[str]]] = {}
        for r in rows:
            data_map.setdefault(values.normalize_key(r[1]), {})[values.normalize_key(r[0])] = r[2]
        for i, (q_key, map_row) in enumerate(data_map.items()):
            if ind_title and not values.is_truthy(map_row.get(-1)):
                map_row[-1] = '0.00'
            if i == 0:
                table.append([('&nbsp;', 'h')] + [(label(col_vars, p_key), 'h') for p_key in map_row])
            table.append([(label(row_vars, q_key), 'h')] + [(esc(v), 'd') for v in map_row.values()])
    else:
        for r in rows:
            table.append([(label(row_vars, values.normalize_key(r[1])), 'h'), (esc(r[2]), 'd')])

    body = ''.join(
        '<tr>' + ''.join(f'<t{tag}>{cell}</t{tag}>' for cell, tag in row) + '</tr>'
        for row in table
    )
    return f'<table cellspacing=0 cellpadding=5 border=1>{body}</table>'


def static_part(web_root: str, bulletin_id: str, kind: str) -> str:
    """Load the first matching static HTML fragment for ``bulletin_id`` and ``kind``.

    Search order: study-specific ``bulletin_<kind>.html``, root-level
    ``bulletin_<id>_<kind>.html``, study/root ``bulletin.html`` (except when
    ``kind == "ref"``), and root-level fallback ``bulletin_<kind>.html``.
    """
    candidates = [
        os.path.join(web_root, 'android_asset', bulletin_id, f'bulletin_{kind}.html'),
        os.path.join(web_root, f'bulletin_{bulletin_id}_{kind}.html'),
    ]
    if kind != 'ref':
        candidates += [
            os.path.join(web_root, 'android_asset', bulletin_id, 'bulletin.html'),
            os.path.join(web_root, f'bulletin_{bulletin_id}.html'),
        ]
    candidates.append(os.path.join(web_root, f'bulletin_{kind}.html'))
    for path in candidates:
        if os.path.isfile(path):
            with open(path, 'rb') as f:
                return f.read().decode('utf-8', 'replace')
    return ''


def _static_part_if_valid(web_root: str, bulletin_id: str, kind: str) -> str:
    """Load the static header fragment only if ``bulletin_id`` is a safe directory name."""
    return static_part(web_root, bulletin_id, kind) if definition.valid_id(bulletin_id) else ''


def check_scope(
    scope: str,
    code: Optional[str],
    password: Optional[str],
    master_password: str,
) -> tuple[Optional[tuple[str, str]], Optional[str]]:
    """Validate scoped-view credentials and return ``((ind_where, ind_title), error)``.

    For ``"self"``, ``code`` must be a 6-digit number other than ``000000``.
    For ``"school"``, ``"city"``, and ``"region"``, ``code`` must be numeric and
    ``password`` must match either the first 6 hex chars of ``md5(code + salt)``
    or ``master_password``.
    """
    cleaned = (code or '').strip()
    if scope == 'self':
        if len(cleaned) != 6 or not cleaned.isdigit() or cleaned == '000000':
            return None, MSG_BAD_CODE
    else:
        expected = hashlib.md5((cleaned + PASS_SALT[scope]).encode('utf-8')).hexdigest()[:6]
        if not cleaned.isdigit() or password not in (expected, master_password):
            return None, MSG_BAD_PASS
    return (aggregates.scope_where(scope, cleaned), SCOPE_TITLES[scope].format(cleaned)), None


def page(
    web_root: str,
    db: Connection,
    params: Mapping[str, str],
    master_password: str,
    log: Callable[[str], Any] = lambda _msg: None,
) -> str:
    """Render a complete bulletin HTML page for the given query parameters."""
    out: list[str] = [_template('page_head.html')]
    raw_id = params.get('bulletin_id', '')
    bid = NUMERIC_ID_ALIASES.get(raw_id, raw_id)
    scope = params.get('ind_type', '')
    ind_where, ind_title = '', ''
    if scope in SCOPE_TITLES:
        scoped, error = check_scope(scope, params.get('ind_code'), params.get('pass'), master_password)
        if error is not None or scoped is None:
            return ''.join(out) + (error or MSG_BAD_PASS)
        ind_where, ind_title = scoped
    kind = scope if scope in SCOPE_TITLES else 'all'

    if not definition.valid_id(bid) or not os.path.isfile(definition.path_for(web_root, bid)):
        return ''.join(out) + _static_part_if_valid(web_root, bid, kind) + MSG_NO_BULLETIN

    out.append(static_part(web_root, bid, kind))
    bulletin = definition.load(web_root, bid)
    for quest in bulletin.quests:
        if values.get_item(quest, 'type') == 'data':
            continue
        out.append(f"<h2>{values.to_str(values.get_item(quest, 'text'))}</h2>")
        out.append(f"<div class='extra_html'>{values.to_str(values.get_item(quest, 'extra_html'))}</div>")
        for param in bulletin.params:
            out.append(f"<h3>{values.to_str(values.get_item(param, 'text'))}</h3>")
            sql = aggregates.gen_sql(bulletin, quest, values.get_item(param, 'name'), ind_where)
            try:
                rows = aggregates.run(db, sql)
            except Exception as exc:  # noqa: BLE001 - isolate one failing table from the rest of the page
                log(f'bulletin {bid}: query failed: {exc}')
                out.append(MSG_TABLE_ERROR)
            else:
                out.append(table_html(quest, param, rows, ind_title))
            if values.get_item(quest, 'type') == '1d':
                break

    out.append(static_part(web_root, bid, 'ref'))
    out.append(_template('page_tail.html'))
    return ''.join(out)
