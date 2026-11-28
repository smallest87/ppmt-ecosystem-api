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

DEFAULT_POLICIES_DIR = PROJECT_ROOT / "app" / "Policies"
DEFAULT_OUT_DIR = MCP_ROOT / "output" / "context" / "policies"

NAMESPACE_RE = re.compile(r"^\s*namespace\s+([^;]+);", re.MULTILINE)
CLASS_RE = re.compile(r"\bclass\s+([A-Za-z0-9_]+)(?:\s+extends\s+([A-Za-z0-9_\\]+))?")
TRAIT_USE_RE = re.compile(r"^\s*use\s+([^;{]+);", re.MULTILINE)
METHOD_RE = re.compile(
    r"(?:public|protected|private)\s+function\s+([A-Za-z0-9_]+)\s*\(([^)]*)\)(?:\s*:\s*([A-Za-z0-9_\\|?]+))?\s*\{"
)
USER_CALL_RE = re.compile(r"\$(?:user|actor)\??->([a-zA-Z0-9_]+)\(")
MODEL_PROP_RE = re.compile(r"\$(?:model|record|item|unit|store|post|article|role|entry)\??->([a-zA-Z0-9_]+)")
MODEL_STATIC_RE = re.compile(r"\b([A-Z][A-Za-z0-9_]*)::(?:query|where|whereIn|find|findOrFail|first|count)\b")
PARAM_MODEL_RE = re.compile(r"\b([A-Z][A-Za-z0-9_]*)\s+\$(?!user\b|actor\b|request\b)[a-zA-Z0-9_]+")
IGNORED_USER_CALLS = {"load", "loadMissing", "map", "filter", "pluck", "unique", "values", "first", "contains", "count", "getKey"}


def parse_policy_php(php_path: Path) -> dict[str, Any]:
    content = php_path.read_text(encoding="utf-8")
    ns_m = NAMESPACE_RE.search(content)
    cls_m = CLASS_RE.search(content)
    cls_name = cls_m.group(1) if cls_m else php_path.stem
    parent_cls = cls_m.group(2) if cls_m else None
    class_body = extract_class_body(content, cls_m.start() if cls_m else 0)

    traits = [
        part.strip().split("\\")[-1]
        for tm in TRAIT_USE_RE.finditer(class_body)
        for part in tm.group(1).split(",")
        if part.strip()
    ]
    target_models: list[str] = []
    for pm in PARAM_MODEL_RE.finditer(content):
        m_cls = pm.group(1)
        if m_cls != "User" and m_cls not in target_models:
            target_models.append(m_cls)

    all_models = list(target_models)
    abilities: list[dict[str, Any]] = []

    for mm in METHOD_RE.finditer(class_body):
        m_name = mm.group(1)
        if m_name.startswith("__"):
            continue
        m_body = class_body[mm.end() : find_matching_brace(class_body, mm.end() - 1)]
        checks = [c for c in dict.fromkeys(USER_CALL_RE.findall(m_body)) if c not in IGNORED_USER_CALLS]
        attrs = list(dict.fromkeys(MODEL_PROP_RE.findall(m_body)))
        extra = list(dict.fromkeys(MODEL_STATIC_RE.findall(m_body)))
        for mod in extra:
            if mod not in all_models:
                all_models.append(mod)

        entry: dict[str, Any] = {"ability": m_name}
        params_raw = " ".join(mm.group(2).split())
        if params_raw:
            entry["params"] = params_raw
        if mm.group(3):
            entry["ret"] = mm.group(3)
        if checks:
            entry["checks"] = checks
        if attrs:
            entry["target_attrs"] = attrs
        if extra:
            entry["models"] = extra
        abilities.append(entry)

    payload: dict[str, Any] = {
        "src": php_path.name,
        "namespace": ns_m.group(1) if ns_m else None,
        "class": cls_name,
    }
    if parent_cls:
        payload["extends"] = parent_cls
    if traits:
        payload["traits"] = list(dict.fromkeys(traits))
    if target_models:
        payload["target_models"] = target_models
    if all_models:
        payload["models_touched"] = all_models
    payload["abilities"] = abilities
    return payload


def write_policy_context(php_file: Path, dest_dir: Path) -> Path:
    dest_dir.mkdir(parents=True, exist_ok=True)
    parsed = parse_policy_php(php_file)
    out_file = dest_dir / f"{snake_case(php_file.stem)}_context.yaml"
    out_file.write_text(dump_compact_yaml(parsed), encoding="utf-8")
    return out_file


def main() -> None:
    parser = argparse.ArgumentParser(description="Ekstrak konteks YAML policy")
    parser.add_argument("target", nargs="?", default=str(DEFAULT_POLICIES_DIR))
    parser.add_argument("--out-dir", "-o", default=str(DEFAULT_OUT_DIR))
    args = parser.parse_args()

    files = process_php_target(Path(args.target).resolve(), Path(args.out_dir).resolve(), write_policy_context)
    print(f"Tersimpan {len(files)} konteks policy ke: {Path(args.out_dir).resolve()}")


if __name__ == "__main__":
    main()