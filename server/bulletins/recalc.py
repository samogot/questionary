"""Table builder for ``bulletin_data_<id>``: one row per completed form.

Raw answers live in ``frm_questions`` as one row per ``(id_form, key)``. This
module builds the SQL that pivots those answers into a wide per-form table with
each bulletin's configured transforms and derived SQL updates applied, and swaps
the newly built table into place with a single atomic ``RENAME TABLE`` so viewers
never observe a missing or half-populated table.

Tables use the MyISAM engine because the widest studies exceed InnoDB's 1017-column
limit.
"""
from __future__ import annotations

import re
from textwrap import dedent
from typing import Any, Callable, Mapping, Optional

from . import values
from .db import Connection
from .definition import Bulletin

REG2_FALLBACK: dict[str, str] = {
    'quest0_school': 'school',
    'quest0_city': 'city',
    'quest0_region': 'region',
}

_TRIPLE_DOLLAR_RE = re.compile(r'(?<!\$)\$\$\$(?!\$)')
_VAR_REF_RE = re.compile(r'(?<!\$)\$(\??)(\w+)', re.ASCII)
_SUFFIX_RE = re.compile(r'\$\$.*?$')


def normalize_transform(transform: Any) -> Any:
    """Normalize a column transform into its string template form.

    Accepts:
    - A falsey value: returns ``"$$$"`` (the column's own raw answer).
    - A string template using ``$$$``, ``$key``, or ``$?key`` placeholders.
    - A list ``[var_name, part1, ...]`` where each ``True`` element expands to
      ``$<var_name>`` (or ``$$$`` when ``var_name`` is falsey) and all other
      elements are concatenated as strings.

    Raises:
        ValueError: If ``transform`` is a dict.
    """
    if not values.is_truthy(transform):
        return '$$$'
    if isinstance(transform, list):
        parts = list(transform)
        if not values.is_truthy(parts[0]):
            parts[0] = '$$'
        var_ref = '$' + values.to_str(parts[0])
        return ''.join(var_ref if item is True else values.to_str(item) for item in parts[1:])
    if isinstance(transform, dict):
        raise ValueError('object-valued transform is not supported')
    return transform


def replace_transform(keys: dict[str, Any], key: str, transform: Any) -> None:
    """Register ``key`` in ``keys``, overriding its transform only if non-default."""
    existing = keys.get(key)
    current = existing if values.is_truthy(existing) else '$$$'
    candidate = normalize_transform(transform)
    keys[key] = candidate if candidate != '$$$' else current


def positive_values_transform(positive_values: Any) -> str:
    """Build a ``pct`` transform evaluating to 100 when the answer matches any value."""
    items = positive_values if isinstance(positive_values, list) else []
    clauses = [f'{values.to_str(v)}=$$$' for v in items]
    return f"({' or '.join(clauses)})*100"


def quest_suffixes(quest: Mapping[str, Any]) -> tuple[str, str]:
    """Return ``(input_suffix, transform_suffix)`` for a quest's column names."""
    q_input = values.get_item(quest, 'input')
    suffix = values.get_item(quest, 'transform_suffix')
    return (
        f'_input{values.to_str(q_input)}' if values.is_truthy(q_input) else '',
        f'$${values.to_str(suffix)}' if values.is_truthy(suffix) else '',
    )


def quest_nums(quest: Mapping[str, Any]) -> list[Any]:
    """Expand a multi-question entry's ``num`` / ``count`` into question numbers.

    If ``num`` is a list, returns it as is. Otherwise builds the inclusive range
    from ``num`` to ``num + count - 1`` (counting downward if ``count < 1``).
    """
    num = values.get_item(quest, 'num')
    if isinstance(num, list):
        return num
    start = int(float(values.to_str(num) or 0))
    count = int(float(values.to_str(values.get_item(quest, 'count')) or 0))
    end = count + start - 1
    return list(range(start, end + 1)) if end >= start else list(range(start, end - 1, -1))


def columns(bulletin: Bulletin) -> tuple[dict[str, Any], dict[str, Any], list[str]]:
    """Derive the table schema from a bulletin definition.

    Returns:
        A 3-tuple ``(keys, extra_types, indexes)`` where:
        - ``keys`` maps each column name (besides ``id_form`` and ``id_worker``) to
          its normalized transform template;
        - ``extra_types`` maps columns whose SQL type is not ``INT`` to their type;
        - ``indexes`` lists columns to index on the table.
    """
    keys: dict[str, Any] = {
        'quest0_school': '$$$',
        'quest0_city': '$$$',
        'quest0_region': '$$$',
    }
    extra_types: dict[str, Any] = {}
    indexes: list[str] = ['id_worker', 'quest0_school', 'quest0_city', 'quest0_region']

    for param in bulletin.params:
        name = values.get_item(param, 'name')
        if values.is_truthy(name):
            col_name = values.to_str(name)
            replace_transform(keys, col_name, values.get_item(param, 'transform'))
            indexes.append(col_name)

    for quest in bulletin.quests:
        q_input, suffix = quest_suffixes(quest)
        qtype = values.get_item(quest, 'type')
        num = values.to_str(values.get_item(quest, 'num'))
        if qtype in ('sql', 'data', 'one'):
            key = f'quest{num}{q_input}{suffix}'
            replace_transform(keys, key, values.get_item(quest, 'transform'))
            if isinstance(quest, dict) and 'datatype' in quest:
                extra_types[key] = quest['datatype']
        elif qtype == 'multi':
            count = int(float(values.to_str(values.get_item(quest, 'count')) or 0))
            for i in range(1, count + 1):
                key = f'quest{num}_answ{i}{suffix}'
                replace_transform(keys, key, values.get_item(quest, 'transform'))
                extra_types[key] = 'TINYINT'
        elif qtype in ('avg', 'pct', '1d'):
            for i in quest_nums(quest):
                transform = values.get_item(quest, 'transform')
                if qtype == 'pct' and not values.is_truthy(transform):
                    transform = positive_values_transform(values.get_item(quest, 'values'))
                replace_transform(keys, f'quest{values.to_str(i)}{q_input}{suffix}', transform)

    return keys, extra_types, indexes


def value_sql(question_key: str) -> str:
    """Build the correlated subquery fetching the latest non-empty answer for a key.

    For ``quest0_school``, ``quest0_city``, and ``quest0_region``, falls back to
    the participant's registration record in ``reg2`` when no form answer exists.
    """
    value = (
        f"(SELECT `value` FROM frm_questions "
        f"WHERE `key` = '{question_key}' AND f.id_form = id_form AND `value` != '' "
        f"ORDER BY `time` DESC LIMIT 1)"
    )
    if question_key in REG2_FALLBACK:
        reg_col = REG2_FALLBACK[question_key]
        value = f'COALESCE({value}, (SELECT `{reg_col}` FROM `reg2` WHERE code = f.id_worker LIMIT 1))'
    return value


def column_sql(key: str, transform: Any) -> str:
    """Expand placeholders in ``transform`` into a MySQL expression for column ``key``.

    Supported placeholders:
    - ``$$$``: the column's own answer (stripping any ``$$suffix`` from ``key``).
    - ``$name``: the answer for ``name``.
    - ``$?name``: ``COALESCE(<answer for name>, 0)``.
    - ``$$``: literal ``$``.
    """
    expr = values.to_str(transform)
    orig_key = _SUFFIX_RE.sub('', key, count=1)
    expr = _TRIPLE_DOLLAR_RE.sub(lambda _m: value_sql(orig_key), expr)
    expr = _VAR_REF_RE.sub(
        lambda m: f'COALESCE({value_sql(m.group(2))}, 0)' if m.group(1) else value_sql(m.group(2)),
        expr,
    )
    return expr.replace('$$', '$')


def from_sql(bulletin: Bulletin) -> str:
    """Build the ``FROM ... WHERE ...`` clause selecting completed forms for ``bulletin``."""
    return dedent('''\
        FROM frm_forms f
        WHERE {file_where}
          AND EXISTS (
            SELECT 1 FROM `frm_questions`
            WHERE `key` = '{last_quest}'
              AND f.`id_form` = `id_form`
          )
    ''').strip().format(
        file_where=values.to_str(bulletin.file_where),
        last_quest=values.to_str(bulletin.last_quest),
    )


def create_sql(bulletin: Bulletin, table: str, engine: str = 'MyISAM') -> str:
    """Build the ``CREATE TABLE`` statement for a bulletin data table."""
    keys, extra_types, indexes = columns(bulletin)
    items = ['id_form INT KEY', 'id_worker INT']
    for col in keys:
        col_type = extra_types.get(col)
        sql_type = values.to_str(col_type) if values.is_truthy(col_type) else 'INT'
        items.append(f'{col} {sql_type}')
    for index in indexes:
        items.append(f'INDEX ({index})')
    body = ',\n  '.join(items)
    return dedent('''\
        CREATE TABLE `{table}` (
          {body}
        ) ENGINE={engine}
    ''').strip().format(table=table, body=body, engine=engine)


def insert_sql(bulletin: Bulletin, table: str) -> str:
    """Build the ``INSERT INTO ... SELECT ...`` statement populating ``table``."""
    keys, _, _ = columns(bulletin)
    select_items = ['`id_form`', 'id_worker']
    for col, transform in keys.items():
        select_items.append(f'({column_sql(col, transform)}) AS `{col}`')
    projections = ',\n  '.join(select_items)
    return dedent('''\
        INSERT INTO `{table}`
        SELECT
          {projections}
        {from_clause}
    ''').strip().format(table=table, projections=projections, from_clause=from_sql(bulletin))


def update_sqls(bulletin: Bulletin, table: str) -> list[str]:
    """Build post-insert ``UPDATE`` statements for quests that declare a ``sql`` expression."""
    out: list[str] = []
    for quest in bulletin.quests:
        sql_expr = values.get_item(quest, 'sql')
        if values.is_truthy(sql_expr):
            out.append(dedent('''\
                UPDATE `{table}`
                SET `quest{num}` = ({expr})
            ''').strip().format(
                table=table,
                num=values.to_str(values.get_item(quest, 'num')),
                expr=values.to_str(sql_expr),
            ))
    return out


def rebuild(
    db: Connection,
    bulletin: Bulletin,
    table: Optional[str] = None,
    log: Callable[[str], Any] = print,
    lock_wait_timeout: int = 120,
) -> int:
    """Rebuild ``bulletin_data_<id>`` (or ``table``) and swap it in atomically.

    Populates ``<table>__new``, runs all derived ``UPDATE`` statements, then swaps
    the new table into ``<table>`` via ``RENAME TABLE`` and drops the old copy.
    Sets ``lock_wait_timeout`` so the swap fails instead of waiting indefinitely
    behind a stalled reader.

    Returns:
        The number of rows in the rebuilt table.
    """
    live = table or bulletin.table
    new, old = live + '__new', live + '__old'
    cur = db.cursor()
    try:
        cur.execute(f'SET SESSION lock_wait_timeout = {int(lock_wait_timeout)}')
        cur.execute(f'DROP TABLE IF EXISTS `{new}`')
        cur.execute(create_sql(bulletin, new))
        cur.execute(insert_sql(bulletin, new))
        for sql in update_sqls(bulletin, new):
            cur.execute(sql)
        db.commit()
        cur.execute(f'SELECT COUNT(*) FROM `{new}`')
        count_row = cur.fetchone()
        rows = int(count_row[0]) if count_row else 0
        cur.execute(f'DROP TABLE IF EXISTS `{old}`')
        cur.execute(
            dedent('''\
                SELECT COUNT(*)
                FROM information_schema.tables
                WHERE table_schema = DATABASE() AND table_name = %s
            ''').strip(),
            (live,),
        )
        exists_row = cur.fetchone()
        if exists_row and exists_row[0]:
            cur.execute(f'RENAME TABLE `{live}` TO `{old}`, `{new}` TO `{live}`')
            cur.execute(f'DROP TABLE `{old}`')
        else:
            cur.execute(f'RENAME TABLE `{new}` TO `{live}`')
        db.commit()
        log(f'{bulletin.id}: {rows} rows')
        return rows
    finally:
        cur.close()
