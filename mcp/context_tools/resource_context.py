from __future__ import annotations

import argparse
import re
import sys
from pathlib import Path
from typing import Any

MCP_ROOT = Path(__file__).resolve().parents[1]
if str(MCP_ROOT) not in sys.path:
    sys.path.insert(0, str(MCP_ROOT))

from shared.batch_runner import process_php_target  # noqa: E402
from shared.php_ast import PROJECT_ROOT, find_matching_brace, snake_case  # noqa: E402
from shared.yaml_io import dump_compact_yaml  # noqa: E402

DEFAULT_RESOURCES_DIR = PROJECT_ROOT / "app" / "Http" / "Resources"
DEFAULT_OUT_DIR = MCP_ROOT / "output" / "context" / "resources"

NAMESPACE_RE = re.compile(r"^\s*namespace\s+([^;]+);", re.MULTILINE)
CLASS_RE = re.compile(r"\bclass\s+([A-Za-z0-9_]+)(?:\s+extends\s+([A-Za-z0-9_\\]+))?")
METHOD_RE = re.compile(
    r"(?:public|protected|private)\s+function\s+([A-Za-z0-9_]+)\s*\(([^)]*)\)(?:\s*:\s*([A-Za-z0-9_\\|?]+))?\s*\{"
)
KEY_ASSIGN_RE = re.compile(r"['\"]([a-zA-Z0-9_]+)['\"]\s*=>")
NESTED_RES_RE = re.compile(r"\b([A-Z][A-Za-z0-9_]*Resource)(?:::collection|\s*\()")
WHEN_LOADED_RE = re.compile(r"->whenLoaded\(\s*['\"]([a-zA-Z0-9_.]+)['\"]\s*\)")


def parse_resource_php(php_path: Path) -> dict[str, Any]:
    content = php_path.read_text(encoding="utf-8")
    ns_m = NAMESPACE_RE.search(content)
    cls_m = CLASS_RE.search(content)
    cls_name = cls_m.group(1) if cls_m else php_path.stem
    parent_cls = cls_m.group(2) if cls_m else None

    fields: list[str] = []
    nested_resources: list[str] = []
    when_loaded: list[str] = []
    methods_info: list[str] = []

    for mm in METHOD_RE.finditer(content):
        m_name = mm.group(1)
        if m_name.startswith("__"):
            continue
        methods_info.append(m_name)
        m_body = content[mm.end() : find_matching_brace(content, mm.end() - 1)]

        if m_name == "toArray":
            for km in KEY_ASSIGN_RE.finditer(m_body):
                k = km.group(1)
                if k not in fields:
                    fields.append(k)
        for nr in NESTED_RES_RE.findall(m_body):
            short_nr = nr.split("\\")[-1]
            if short_nr != cls_name and short_nr not in nested_resources:
                nested_resources.append(short_nr)
        for wl in WHEN_LOADED_RE.findall(m_body):
            if wl not in when_loaded:
                when_loaded.append(wl)

    payload: dict[str, Any] = {
        "src": php_path.name,
        "namespace": ns_m.group(1) if ns_m else None,
        "class": cls_name,
    }
    if parent_cls:
        payload["extends"] = parent_cls
    if methods_info:
        payload["methods"] = list(dict.fromkeys(methods_info))
    if fields:
        payload["fields"] = fields
    if when_loaded:
        payload["when_loaded"] = when_loaded
    if nested_resources:
        payload["nested_resources"] = nested_resources
    return payload


def write_resource_context(php_file: Path, dest_dir: Path) -> Path:
    dest_dir.mkdir(parents=True, exist_ok=True)
    parsed = parse_resource_php(php_file)
    out_file = dest_dir / f"{snake_case(php_file.stem)}_context.yaml"
    out_file.write_text(dump_compact_yaml(parsed), encoding="utf-8")
    return out_file


def main() -> None:
    parser = argparse.ArgumentParser(description="Ekstrak konteks YAML resource")
    parser.add_argument("target", nargs="?", default=str(DEFAULT_RESOURCES_DIR))
    parser.add_argument("--out-dir", "-o", default=str(DEFAULT_OUT_DIR))
    args = parser.parse_args()

    files = process_php_target(Path(args.target).resolve(), Path(args.out_dir).resolve(), write_resource_context)
    print(f"Tersimpan {len(files)} konteks resource ke: {Path(args.out_dir).resolve()}")


if __name__ == "__main__":
    main()