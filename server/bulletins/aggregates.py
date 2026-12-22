"""Aggregate SQL queries for bulletin summary tables.

Each table on a bulletin page combines one quest definition with one grouping
parameter (or the overall total when the parameter has no column name) and an
optional scope filter (individual participant, school, city, or region). Every
query returns 3-column rows ``(group_key, answer_or_item_key, metric_value)``,
with ``group_key = 0`` for overall totals and ``group_key = -1`` for the
selected scope slice.
"""
from __future__ import annotations

from textwrap import dedent
from typing import Any, Mapping, Optional

from . import values
from .db import Connection
from .definition import Bulletin
from .recalc import quest_nums, quest_suffixes

SCOPE_COLUMNS: dict[str, str] = {
    'school': 'quest0_school',
    'city': 'quest0_city',
    'region': 'quest0_region',
    'self': 'id_worker',
}


def scope_where(scope: str, code: str) -> str:
    """Build a SQL filter matching a single participant, school, city, or region.

    Only numeric codes are accepted to prevent SQL injection.
    """
    if scope not in SCOPE_COLUMNS or not str(code).isdigit():
        raise ValueError(f'invalid scope {scope!r} or code {code!r}')
    return f"{SCOPE_COLUMNS[scope]} = '{code}'"


def _one_sql(table: str, col: str, param: str, ind_where: str) -> str:
    """Percentage distribution of single-choice answer values."""
    parts: list[str] = []
    if param:
        parts.append(dedent('''\
            SELECT {param}, {col}, round(
              count(id_form) * 100 / (
                SELECT count(*) FROM {table}
                WHERE {param} = p.{param} AND {col} IS NOT NULL
              ), 2
            )
            FROM (SELECT DISTINCT {param} FROM {table}) p
            CROSS JOIN (SELECT DISTINCT {col} FROM {table}) q
            LEFT JOIN {table} d USING ({param}, {col})
            WHERE {col} IS NOT NULL AND {param} IS NOT NULL
            GROUP BY {param}, {col}
        ''').strip().format(param=param, col=col, table=table))
    else:
        parts.append(dedent('''\
            SELECT 0, {col}, round(
              count(id_form) * 100 / (
                SELECT count(*) FROM {table}
                WHERE {col} IS NOT NULL
              ), 2
            )
            FROM {table}
            WHERE {col} IS NOT NULL
            GROUP BY {col}
        ''').strip().format(col=col, table=table))
    if ind_where:
        parts.append(dedent('''\
            SELECT -1, {col}, round(
              count(id_form) * 100 / (
                SELECT count(*) FROM {table}
                WHERE {col} IS NOT NULL AND {ind_where}
              ), 2
            )
            FROM {table}
            WHERE {col} IS NOT NULL AND {ind_where}
            GROUP BY {col}
        ''').strip().format(col=col, table=table, ind_where=ind_where))
    return '\nUNION\n'.join(parts)


def _multi_sql(
    table: str,
    num: str,
    suffix: str,
    count: int,
    param: str,
    ind_where: str,
) -> str:
    """Selection percentage for each checkbox option in a multiselect question."""
    parts: list[str] = []
    for i in range(1, count + 1):
        col = f'quest{num}_answ{i}{suffix}'
        if param:
            parts.append(dedent('''\
                SELECT {param}, {i}, round(count({col}) / count(*) * 100, 2)
                FROM {table}
                WHERE {param} IS NOT NULL
                GROUP BY {param}
            ''').strip().format(param=param, i=i, col=col, table=table))
        else:
            parts.append(dedent('''\
                SELECT 0, {i}, round(count({col}) / count(*) * 100, 2)
                FROM {table}
            ''').strip().format(i=i, col=col, table=table))
        if ind_where:
            parts.append(dedent('''\
                SELECT -1, {i}, round(count({col}) / count(*) * 100, 2)
                FROM {table}
                WHERE {ind_where}
            ''').strip().format(i=i, col=col, table=table, ind_where=ind_where))
    return '\nUNION\n'.join(parts)


def _avg_sql(
    table: str,
    nums: list[Any],
    q_input: str,
    suffix: str,
    param: str,
    ind_where: str,
) -> str:
    """Mean value across a series of scalar or 0/100-encoded questions."""
    parts: list[str] = []
    for i, n in enumerate(nums):
        col = f'quest{values.to_str(n)}{q_input}{suffix}'
        if param:
            parts.append(dedent('''\
                SELECT {param}, {i} + 1, round(avg({col}), 2)
                FROM {table}
                WHERE {param} IS NOT NULL
                GROUP BY {param}
            ''').strip().format(param=param, i=i, col=col, table=table))
        else:
            parts.append(dedent('''\
                SELECT 0, {i} + 1, round(avg({col}), 2)
                FROM {table}
            ''').strip().format(i=i, col=col, table=table))
        if ind_where:
            parts.append(dedent('''\
                SELECT -1, {i} + 1, round(avg({col}), 2)
                FROM {table}
                WHERE {ind_where}
            ''').strip().format(i=i, col=col, table=table, ind_where=ind_where))
    return '\nUNION\n'.join(parts)


def _one_d_sql(table: str, nums: list[Any], q_input: str, suffix: str) -> str:
    """Distribution of answer values across multiple questions without parameter breakdowns."""
    parts: list[str] = []
    for i, n in enumerate(nums):
        col = f'quest{values.to_str(n)}{q_input}{suffix}'
        parts.append(dedent('''\
            SELECT {col}, {i} + 1, round(
              count(id_form) * 100 / (
                SELECT count(*) FROM {table}
                WHERE {col} IS NOT NULL
              ), 2
            )
            FROM {table}
            WHERE {col} IS NOT NULL
            GROUP BY {col}
        ''').strip().format(col=col, i=i, table=table))
    return '\nUNION\n'.join(parts)


def gen_sql(
    bulletin: Bulletin,
    quest: Mapping[str, Any],
    param: Any,
    ind_where: str = '',
) -> str:
    """Build the aggregate SQL query for one ``(quest, param)`` table.

    Args:
        bulletin: Parsed bulletin definition providing the data table name.
        quest: Quest configuration mapping (``type``, ``num``, ``count``, etc.).
        param: Grouping column name from ``bulletin.params``, or falsey for totals.
        ind_where: Optional SQL predicate from :func:`scope_where` adding a ``-1``
            comparison column.

    Returns:
        SQL query string, or ``""`` if ``quest['type']`` is not a queryable type.
    """
    table = f'`{bulletin.table}`'
    q_input, suffix = quest_suffixes(quest)
    num = values.to_str(values.get_item(quest, 'num'))
    col = f'quest{num}{q_input}{suffix}'
    param_name = values.to_str(param) if values.is_truthy(param) else ''
    qtype = values.get_item(quest, 'type')

    if qtype == 'one':
        return _one_sql(table, col, param_name, ind_where)
    if qtype == 'multi':
        count = int(float(values.to_str(values.get_item(quest, 'count')) or 0))
        return _multi_sql(table, num, suffix, count, param_name, ind_where)
    if qtype in ('avg', 'pct'):
        return _avg_sql(table, quest_nums(quest), q_input, suffix, param_name, ind_where)
    if qtype == '1d':
        return _one_d_sql(table, quest_nums(quest), q_input, suffix)
    return ''


def view_queries(
    bulletin: Bulletin,
    ind_where: str = '',
) -> list[tuple[dict[str, Any], dict[str, Any], str]]:
    """Return ``(quest, param, sql)`` for every table rendered on a bulletin page.

    Skips ``data`` quests (which only populate intermediate columns) and stops
    after the first parameter for ``1d`` quests.
    """
    out: list[tuple[dict[str, Any], dict[str, Any], str]] = []
    for quest in bulletin.quests:
        if values.get_item(quest, 'type') == 'data':
            continue
        for param in bulletin.params:
            sql = gen_sql(bulletin, quest, values.get_item(param, 'name'), ind_where)
            out.append((quest, param, sql))
            if values.get_item(quest, 'type') == '1d':
                break
    return out


def mysql_text(value: Any) -> Optional[str]:
    """Decode a raw database cell value to a UTF-8 string, preserving ``None``."""
    if value is None:
        return None
    if isinstance(value, (bytes, bytearray)):
        return bytes(value).decode('utf-8')
    return str(value)


def run(db: Connection, sql: str) -> list[list[Optional[str]]]:
    """Execute ``sql`` and return all rows with values decoded via :func:`mysql_text`."""
    cur = db.cursor()
    try:
        cur.execute(sql)
        return [[mysql_text(v) for v in row] for row in cur.fetchall()]
    finally:
        cur.close()
