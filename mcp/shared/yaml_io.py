from __future__ import annotations

from pathlib import Path
from typing import Any

import yaml


class CompactDumper(yaml.SafeDumper):
    def ignore_aliases(self, data: Any) -> bool:
        return True


def _repr_compact_dict(dumper: yaml.SafeDumper, data: dict[str, Any]) -> yaml.MappingNode:
    is_flat_small = (
        0 < len(data) <= 4
        and all(isinstance(v, (str, int, float, bool)) for v in data.values())
        and sum(len(str(k)) + len(str(v)) for k, v in data.items()) <= 95
    )
    return dumper.represent_mapping("tag:yaml.org,2002:map", data.items(), flow_style=is_flat_small)


CompactDumper.add_representer(dict, _repr_compact_dict)


def dump_compact_yaml(data: dict[str, Any]) -> str:
    return yaml.dump(
        data,
        Dumper=CompactDumper,
        sort_keys=False,
        allow_unicode=True,
        width=120,
    )


def dump_ir_yaml(data: dict[str, Any]) -> str:
    return yaml.safe_dump(
        data,
        sort_keys=False,
        allow_unicode=True,
        width=120,
    )


def load_yaml_file(path: Path) -> dict[str, Any]:
    return yaml.safe_load(path.read_text(encoding="utf-8")) or {}