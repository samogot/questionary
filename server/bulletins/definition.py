"""Loading and identifier validation for ``bulletin.hjson`` definitions."""
from __future__ import annotations

from dataclasses import dataclass
import os
import re
from typing import Any, Optional

import hjson

from . import values

_ID_RE = re.compile(r'^[A-Za-z0-9_()\-]+(/[A-Za-z0-9_()\-]+)?$')


@dataclass(frozen=True)
class Bulletin:
    """Parsed bulletin configuration loaded from a ``bulletin.hjson`` file.

    Attributes:
        id: Study identifier relative to ``android_asset/`` (e.g. ``"2025_sound"``).
        path: Filesystem path the definition was loaded from.
        quests: Question and derived-data definitions.
        params: Grouping breakdown definitions (columns of rendered tables).
        file_where: SQL predicate on ``frm_forms f`` selecting forms for this study.
        last_quest: Question key that a form must have answered to be included.
        raw: Full decoded HJSON mapping.
    """

    id: str
    path: str
    quests: list[dict[str, Any]]
    params: list[dict[str, Any]]
    file_where: Optional[str]
    last_quest: Optional[str]
    raw: dict[str, Any]

    @property
    def table(self) -> str:
        """Name of the precomputed MySQL table for this bulletin."""
        return 'bulletin_data_' + self.id


def valid_id(bulletin_id: str) -> bool:
    """Return whether ``bulletin_id`` is a safe directory name under ``android_asset/``.

    Allows one or two path segments made of ASCII letters, digits, underscores,
    hyphens, and parentheses; rejects ``..``, leading slashes, spaces, and SQL
    metacharacters.
    """
    return bool(_ID_RE.match(bulletin_id or ''))


def path_for(web_root: str, bulletin_id: str) -> str:
    """Return the expected filesystem path to a bulletin's ``bulletin.hjson``."""
    return os.path.join(web_root, 'android_asset', bulletin_id, 'bulletin.hjson')


def load_from_path(path: str, bulletin_id: str) -> Bulletin:
    """Parse a ``bulletin.hjson`` file at an explicit path into a :class:`Bulletin`."""
    with open(path, encoding='utf-8-sig') as f:
        data = hjson.load(f)
    if not isinstance(data, dict):
        raise ValueError(f'{path}: top-level HJSON value must be an object')
    return Bulletin(
        id=bulletin_id,
        path=path,
        quests=values.get_item(data, 'quests') or [],
        params=values.get_item(data, 'params') or [],
        file_where=values.get_item(data, 'file_where'),
        last_quest=values.get_item(data, 'last_quest'),
        raw=data,
    )


def load(web_root: str, bulletin_id: str) -> Bulletin:
    """Validate ``bulletin_id`` and load ``android_asset/<id>/bulletin.hjson``."""
    if not valid_id(bulletin_id):
        raise ValueError(f'invalid bulletin id {bulletin_id!r}')
    return load_from_path(path_for(web_root, bulletin_id), bulletin_id)


def all_ids(web_root: str) -> list[str]:
    """Return all valid study ids under ``android_asset/`` that have a ``bulletin.hjson``."""
    base = os.path.join(web_root, 'android_asset')
    return sorted(
        entry
        for entry in os.listdir(base)
        if os.path.isfile(os.path.join(base, entry, 'bulletin.hjson')) and valid_id(entry)
    )
