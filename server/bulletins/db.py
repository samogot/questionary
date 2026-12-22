"""Database connection helpers and typing protocols for the bulletins package."""
from __future__ import annotations

from typing import Any, Mapping, Optional, Protocol, Sequence, cast


class Cursor(Protocol):
    """Minimal DB-API cursor interface used across the bulletins modules."""

    def execute(self, operation: str, params: Any = None) -> Any: ...

    def fetchone(self) -> Optional[Sequence[Any]]: ...

    def fetchall(self) -> Sequence[Sequence[Any]]: ...

    def close(self) -> Any: ...


class Connection(Protocol):
    """Minimal DB-API connection interface used across the bulletins modules."""

    def cursor(self) -> Cursor: ...

    def commit(self) -> Any: ...

    def rollback(self) -> Any: ...

    def close(self) -> Any: ...


def pymysql_text_conversions() -> dict[Any, Any]:
    """Build a PyMySQL conversion table that preserves MySQL's text formatting.

    Keeps Python-to-SQL encoders while dropping integer-keyed field decoders so
    result columns come back as raw bytes/strings from MySQL (for example, an
    exact double average of ``49`` stays ``"49"`` instead of ``"49.0"``).
    """
    import pymysql.converters

    return {k: v for k, v in pymysql.converters.conversions.items() if not isinstance(k, int)}


def connect(config: Mapping[str, str], text_results: bool = False) -> Connection:
    """Open an autocommit MySQL connection from ``site_config`` credentials.

    Uses ``mysql.connector`` when available and falls back to ``pymysql`` in local
    environments. Autocommit prevents idle connections from holding metadata locks
    that would block atomic table swaps during rebuilds.

    Args:
        config: Mapping with ``mysql_host``, ``mysql_user``, ``mysql_password``,
            and ``mysql_database``.
        text_results: If ``True``, return raw server text values instead of
            converting numeric columns to Python types.
    """
    kwargs: dict[str, Any] = {
        'host': config['mysql_host'],
        'user': config['mysql_user'],
        'password': config['mysql_password'],
        'database': config['mysql_database'],
        'charset': 'utf8',
        'autocommit': True,
    }
    try:
        import mysql.connector
    except ImportError:
        import pymysql

        if text_results:
            kwargs['conv'] = pymysql_text_conversions()
        return cast(Connection, pymysql.connect(**kwargs))
    if text_results:
        kwargs['raw'] = True
    return cast(Connection, mysql.connector.connect(**kwargs))
