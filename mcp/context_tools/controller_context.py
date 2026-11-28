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

DEFAULT_CONTROLLERS_DIR = PROJECT_ROOT / "app" / "Http" / "Controllers"
DEFAULT_OUT_DIR = MCP_ROOT / "output" / "context" / "controllers"

NAMESPACE_RE = re.compile(r"^\s*namespace\s+([^;]+);", re.MULTILINE)
CLASS_RE = re.compile(r"\bclass\s+([A-Za-z0-9_]+)(?:\s+extends\s+([A-Za-z0-9_\\]+))?")
PUBLIC_METHOD_RE = re.compile(
    r"public\s+function\s+([A-Za-z0-9_]+)\s*\(([^)]*)\)(?:\s*:\s*([A-Za-z0-9_\\|?]+))?\s*\{"
)
GUARD_CALL_RE = re.compile(r"\$(?:actor|request->user\(\))->([a-zA-Z0-9_]+)\(")
VALIDATE_FIELD_RE = re.compile(r"['\"]([a-zA-Z0-9_]+)['\"]\s*=>\s*\[")
MODEL_TOUCH_RE = re.compile(
    r"\b([A-Z][A-Za-z0-9_]*)::(?:query|where|whereIn|findOrFail|firstOrFail|create|updateOrCreate|count)\b"
)
WITH_REL_RE = re.compile(r"->with\(\s*\[([^\]]+)\]\s*\)")
REL_NAME_RE = re.compile(r"['\"]([a-zA-Z0-9_.]+)(?::[^'\"]*)?['\"]")
HTTP_STATUS_RE = re.compile(r",\s*(201|403|404|422)\s*\)")

IGNORED_CALLS = {
    "load", "map", "filter", "pluck", "unique", "values",
    "join", "collect", "groupBy", "first", "flatMap", "where",
}


def parse_controller_php(php_path: Path) -> dict[str, Any]:
    content = php_path.read_text(encoding="utf-8")
    ns_m = NAMESPACE_RE.search(content)
    cls_m = CLASS_RE.search(content)

    all_models: list[str] = []
    methods_summary: list[dict[str, Any]] = []

    for m in PUBLIC_METHOD_RE.finditer(content):
        method_name = m.group(1)
        params_raw = " ".join(m.group(2).split())
        return_type = m.group(3)
        close_brace = find_matching_brace(content, m.end() - 1)
        body = content[m.end() : close_brace]

        guards = [g for g in dict.fromkeys(GUARD_CALL_RE.findall(body)) if g not in IGNORED_CALLS]
        if "isImpersonationToken" in body and "blocks_impersonation" not in guards:
            guards.append("blocks_impersonation")

        fields = list(dict.fromkeys(VALIDATE_FIELD_RE.findall(body)))
        models = list(dict.fromkeys(MODEL_TOUCH_RE.findall(body)))
        for mod in models:
            if mod not in all_models:
                all_models.append(mod)

        rels: list[str] = []
        for wm in WITH_REL_RE.finditer(body):
            for rm in REL_NAME_RE.finditer(wm.group(1)):
                rname = rm.group(1)
                if rname not in rels:
                    rels.append(rname)

        effects: list[str] = []
        if "DB::transaction" in body:
            effects.append("db_transaction")
        if "updateOrCreate" in body:
            effects.append("update_or_create")
        if "flushCache" in body:
            effects.append("flush_cache")

        statuses = sorted({int(s) for s in HTTP_STATUS_RE.findall(body)})

        entry: dict[str, Any] = {"name": method_name}
        if params_raw:
            entry["params"] = params_raw
        if return_type:
            entry["ret"] = return_type
        if guards:
            entry["guards"] = guards
        if fields:
            entry["input_fields"] = fields
        if models:
            entry["models"] = models
        if rels:
            entry["with"] = rels
        if effects:
            entry["fx"] = effects
        if statuses:
            entry["status"] = statuses
        methods_summary.append(entry)

    return {
        "src": php_path.name,
        "namespace": ns_m.group(1) if ns_m else None,
        "class": cls_m.group(1) if cls_m else php_path.stem,
        "models_touched": all_models,
        "methods": methods_summary,
    }


def write_controller_context(php_file: Path, dest_dir: Path) -> Path:
    dest_dir.mkdir(parents=True, exist_ok=True)
    parsed = parse_controller_php(php_file)
    out_file = dest_dir / f"{snake_case(php_file.stem)}_context.yaml"
    out_file.write_text(dump_compact_yaml(parsed), encoding="utf-8")
    return out_file


def main() -> None:
    parser = argparse.ArgumentParser(description="Ekstrak konteks YAML controller")
    parser.add_argument("target", nargs="?", default=str(DEFAULT_CONTROLLERS_DIR))
    parser.add_argument("--out-dir", "-o", default=str(DEFAULT_OUT_DIR))
    args = parser.parse_args()

    files = process_php_target(Path(args.target).resolve(), Path(args.out_dir).resolve(), write_controller_context)
    print(f"Tersimpan {len(files)} konteks controller ke: {Path(args.out_dir).resolve()}")


if __name__ == "__main__":
    main()