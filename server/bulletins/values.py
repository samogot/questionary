"""Value coercion and key normalization helpers for bulletin HJSON definitions.

Bulletin definitions mix strings, numbers, lists, and dicts (for example, ``"0"``
represents an unset scalar, numeric strings serve as dict keys alongside integers,
and whole-number floats are interpolated without a trailing ``.0``). These helpers
centralize those rules so table building, querying, and HTML rendering treat values
consistently.
"""
from __future__ import annotations

import math
import re
from typing import Any, Mapping, Optional

_INT_KEY_RE = re.compile(r'^(0|-?[1-9][0-9]*)$')


def is_truthy(value: Any) -> bool:
    """Return whether a bulletin configuration value counts as set/non-empty.

    Treats ``None``, ``False``, numeric zero, empty string, ``"0"``, and empty
    containers as falsey; everything else is truthy.
    """
    if value is None or value is False:
        return False
    if value is True:
        return True
    if isinstance(value, (int, float)):
        return value != 0
    if isinstance(value, str):
        return value not in ('', '0')
    if isinstance(value, (list, dict, tuple)):
        return len(value) > 0
    return True


def format_float(value: float) -> str:
    """Format a float with up to 14 significant digits and no trailing ``.0``.

    Whole numbers with magnitude below ``1e15`` format as plain integers. Numbers
    rendered in scientific notation always include a decimal point in the mantissa
    and an explicit sign on the exponent (e.g. ``1.0E+15``).
    """
    if math.isnan(value):
        return 'NAN'
    if math.isinf(value):
        return 'INF' if value > 0 else '-INF'
    if value == int(value) and abs(value) < 1e15:
        return str(int(value))
    formatted = '%.14G' % value
    if 'E' in formatted:
        mantissa, exp = formatted.split('E')
        if '.' not in mantissa:
            mantissa += '.0'
        return f'{mantissa}E{int(exp):+d}'
    return formatted


def to_str(value: Any) -> str:
    """Convert an HJSON or database scalar to its string representation.

    ``None`` and ``False`` become ``""``, ``True`` becomes ``"1"``, floats use
    :func:`format_float`, and containers format as ``"Array"``.
    """
    if value is None or value is False:
        return ''
    if value is True:
        return '1'
    if isinstance(value, int):
        return str(value)
    if isinstance(value, float):
        return format_float(value)
    if isinstance(value, (list, dict, tuple)):
        return 'Array'
    return str(value)


def get_item(container: Any, key: Any) -> Any:
    """Look up ``key`` in a mapping or sequence, returning ``None`` when absent."""
    if isinstance(container, Mapping):
        return container.get(key)
    if isinstance(container, (list, tuple)) and isinstance(key, int) and 0 <= key < len(container):
        return container[key]
    return None


def normalize_key(key: Any) -> Any:
    """Normalize canonical integer strings, booleans, and floats to ``int``.

    Allows integer keys and stringified integers (such as ``"42"`` or ``"-1"``)
    to match in label lookup tables while leaving non-canonical strings like
    ``"01"`` unchanged.
    """
    if isinstance(key, bool):
        return int(key)
    if isinstance(key, float):
        return int(key)
    if isinstance(key, str) and _INT_KEY_RE.match(key):
        return int(key)
    return key


def to_mapping(value: Any) -> Optional[dict[Any, Any]]:
    """Convert a list (indexed from 0) or dict into a key-normalized dict.

    Returns ``None`` when ``value`` is neither a list nor a dict.
    """
    if isinstance(value, list):
        return {i: item for i, item in enumerate(value)}
    if isinstance(value, dict):
        return {normalize_key(k): v for k, v in value.items()}
    return None


def lookup(mapping: Optional[Mapping[Any, Any]], key: Any) -> Any:
    """Look up ``key`` in ``mapping`` after normalizing the key, or return ``None``."""
    return mapping.get(normalize_key(key)) if mapping else None
