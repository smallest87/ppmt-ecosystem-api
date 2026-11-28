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
from shared.php_ast import PROJECT_ROOT, extract_class_body, find_matching_brace, snake_case  # noqa: E402
from shared.yaml_io import dump_compact_yaml  # noqa: E402

DEFAULT_MODELS_DIR = PROJECT_ROOT / "app" / "Models"
DEFAULT_OUT_DIR = MCP_ROOT / "output" / "context" / "models"

NAMESPACE_RE = re.compile(r"^\s*namespace\s+([^;]+);", re.MULTILINE)
CLASS_RE = re.compile(r"\bclass\s+([A-Za-z0-9_]+)(?:\s+extends\s+([A-Za-z0-9_\\]+))?")
TRAIT_USE_RE = re.compile(r"^\s*use\s+([^;{]+);", re.MULTILINE)
PROP_STR_RE = re.compile(
    r"(?:protected|public|private)\s+(?:static\s+)?\$(table|connection|primaryKey|keyType)\s*=\s*['\"]([^'\"]+)['\"]\s*;"
)
PROP_BOOL_RE = re.compile(
    r"(?:protected|public|private)\s+(?:static\s+)?\$(timestamps|incrementing)\s*=\s*(true|false)\s*;",
    re.IGNORECASE,
)
PROP_ARRAY_RE = re.compile(
    r"(?:protected|public|private)\s+(?:static\s+)?\$(fillable|guarded|hidden|visible|appends)\s*=\s*\[(?P<body>.*?)\]\s*;",
    re.DOTALL,
)
STRING_ITEM_RE = re.compile(r"['\"]([^'\"]+)['\"]")
CAST_PAIR_RE = re.compile(r"['\"]([a-zA-Z0-9_]+)['\"]\s*=>\s*['\"]?([A-Za-z0-9_:\\]+)['\"]?")
CAST_ARRAY_RE = re.compile(
    r"(?:protected|public|private)\s+function\s+casts\s*\([^)]*\)\s*(?::\s*array\s*)?\{(?P<body>.*?)\n\s*\}",
    re.DOTALL,
)
CAST_PROP_RE = re.compile(r"(?:protected|public|private)\s+\$casts\s*=\s*\[(?P<body>.*?)\]\s*;", re.DOTALL)
METHOD_RE = re.compile(
    r"(?:public|protected)\s+function\s+([A-Za-z0-9_]+)\s*\(([^)]*)\)(?:\s*:\s*([A-Za-z0-9_\\|?]+))?\s*\{"
)
REL_CALL_RE = re.compile(
    r"\$this->(hasOne|hasMany|belongsTo|belongsToMany|morphOne|morphMany|morphTo|morphToMany|morphedByMany|hasOneThrough|hasManyThrough)\(\s*([A-Za-z0-9_\\]+)::class"
)
MORPH_TO_RE = re.compile(r"\$this->morphTo\(")


def parse_model_php(php_path: Path) -> dict[str, Any]:
    content = php_path.read_text(encoding="utf-8")
    ns_m = NAMESPACE_RE.search(content)
    cls_m = CLASS_RE.search(content)
    cls_name = cls_m.group(1) if cls_m else php_path.stem
    parent_cls = cls_m.group(2) if cls_m else None
    class_body = extract_class_body(content, cls_m.start() if cls_m else 0)

    traits: list[str] = []
    for tm in TRAIT_USE_RE.finditer(class_body):
        for part in tm.group(1).split(","):
            tname = part.strip().split("\\")[-1]
            if tname:
                traits.append(tname)

    props: dict[str, Any] = {}
    for pm in PROP_STR_RE.finditer(class_body):
        props[pm.group(1)] = pm.group(2)
    for bm in PROP_BOOL_RE.finditer(class_body):
        props[bm.group(1)] = bm.group(2).lower() == "true"

    arrays: dict[str, list[str]] = {}
    for am in PROP_ARRAY_RE.finditer(class_body):
        items = list(dict.fromkeys(STRING_ITEM_RE.findall(am.group("body"))))
        if items:
            arrays[am.group(1)] = items

    casts: dict[str, str] = {}
    for cp in CAST_PROP_RE.finditer(class_body):
        for km in CAST_PAIR_RE.finditer(cp.group("body")):
            casts[km.group(1)] = km.group(2)
    for cm in CAST_ARRAY_RE.finditer(class_body):
        for km in CAST_PAIR_RE.finditer(cm.group("body")):
            casts[km.group(1)] = km.group(2)

    relations: list[dict[str, str]] = []
    scopes: list[str] = []
    accessors_mutators: list[str] = []
    other_methods: list[str] = []

    for mm in METHOD_RE.finditer(class_body):
        m_name = mm.group(1)
        m_close = find_matching_brace(class_body, mm.end() - 1)
        m_body = class_body[mm.end() : m_close]

        rel_match = REL_CALL_RE.search(m_body)
        if rel_match:
            relations.append({
                "name": m_name,
                "type": rel_match.group(1),
                "target": rel_match.group(2).split("\\")[-1],
            })
            continue
        if MORPH_TO_RE.search(m_body):
            relations.append({"name": m_name, "type": "morphTo", "target": "MorphParent"})
            continue
        if m_name.startswith("scope") and len(m_name) > 5:
            scopes.append(snake_case(m_name[5:]))
        elif (m_name.startswith("get") or m_name.startswith("set")) and m_name.endswith("Attribute"):
            accessors_mutators.append(m_name)
        elif m_name != "casts":
            other_methods.append(m_name)

    payload: dict[str, Any] = {
        "src": php_path.name,
        "namespace": ns_m.group(1) if ns_m else None,
        "class": cls_name,
    }
    if parent_cls:
        payload["extends"] = parent_cls
    if traits:
        payload["traits"] = list(dict.fromkeys(traits))
    if props:
        payload["props"] = props
    for key in ("fillable", "guarded", "hidden", "visible", "appends"):
        if arrays.get(key):
            payload[key] = arrays[key]
    if casts:
        payload["casts"] = casts
    if relations:
        payload["relations"] = relations
    if scopes:
        payload["scopes"] = list(dict.fromkeys(scopes))
    if accessors_mutators:
        payload["accessors_mutators"] = list(dict.fromkeys(accessors_mutators))
    if other_methods:
        payload["methods"] = list(dict.fromkeys(other_methods))
    return payload


def write_model_context(php_file: Path, dest_dir: Path) -> Path:
    dest_dir.mkdir(parents=True, exist_ok=True)
    parsed = parse_model_php(php_file)
    out_file = dest_dir / f"{snake_case(php_file.stem)}_context.yaml"
    out_file.write_text(dump_compact_yaml(parsed), encoding="utf-8")
    return out_file


def main() -> None:
    parser = argparse.ArgumentParser(description="Ekstrak konteks YAML model")
    parser.add_argument("target", nargs="?", default=str(DEFAULT_MODELS_DIR))
    parser.add_argument("--out-dir", "-o", default=str(DEFAULT_OUT_DIR))
    args = parser.parse_args()

    files = process_php_target(Path(args.target).resolve(), Path(args.out_dir).resolve(), write_model_context)
    print(f"Tersimpan {len(files)} konteks model ke: {Path(args.out_dir).resolve()}")


if __name__ == "__main__":
    main()