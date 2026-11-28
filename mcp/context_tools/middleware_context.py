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

DEFAULT_MIDDLEWARE_DIR = PROJECT_ROOT / "app" / "Http" / "Middleware"
DEFAULT_OUT_DIR = MCP_ROOT / "output" / "context" / "middlewares"

NAMESPACE_RE = re.compile(r"^\s*namespace\s+([^;]+);", re.MULTILINE)
CLASS_RE = re.compile(r"\bclass\s+([A-Za-z0-9_]+)(?:\s+extends\s+([A-Za-z0-9_\\]+))?")
METHOD_RE = re.compile(
    r"(?:public|protected|private)\s+function\s+([A-Za-z0-9_]+)\s*\(([^)]*)\)(?:\s*:\s*([A-Za-z0-9_\\|?]+))?\s*\{"
)
USER_CALL_RE = re.compile(r"\$(?:user|actor|request->user\(\))\??->([a-zA-Z0-9_]+)\(")
MODEL_TOUCH_RE = re.compile(r"\b([A-Z][A-Za-z0-9_]*)::(?:query|where|whereIn|find|findOrFail|first|count)\b")
HTTP_STATUS_RE = re.compile(r",\s*(401|403|404|419|422|429|500|503)\s*\)")
REDIRECT_TARGET_RE = re.compile(r"(?:redirect(?:->route)?|to_route)\(\s*['\"]([^'\"]+)['\"]")
IGNORED_USER_CALLS = {"load", "loadMissing", "map", "filter", "pluck", "unique", "values", "first", "currentAccessToken"}


def parse_middleware_php(php_path: Path) -> dict[str, Any]:
    content = php_path.read_text(encoding="utf-8")
    ns_m = NAMESPACE_RE.search(content)
    cls_m = CLASS_RE.search(content)
    cls_name = cls_m.group(1) if cls_m else php_path.stem
    parent_cls = cls_m.group(2) if cls_m else None

    all_models: list[str] = []
    methods_summary: list[dict[str, Any]] = []

    for mm in METHOD_RE.finditer(content):
        m_name = mm.group(1)
        if m_name.startswith("__"):
            continue
        m_body = content[mm.end() : find_matching_brace(content, mm.end() - 1)]
        checks = [c for c in dict.fromkeys(USER_CALL_RE.findall(m_body)) if c not in IGNORED_USER_CALLS]
        if "impersonat" in m_body.lower() and "checks_impersonation" not in checks:
            checks.append("checks_impersonation")

        models = list(dict.fromkeys(MODEL_TOUCH_RE.findall(m_body)))
        for mod in models:
            if mod not in all_models:
                all_models.append(mod)

        entry: dict[str, Any] = {"name": m_name}
        params_raw = " ".join(mm.group(2).split())
        if params_raw:
            entry["params"] = params_raw
        if mm.group(3):
            entry["ret"] = mm.group(3)
        if checks:
            entry["checks"] = checks
        if models:
            entry["models"] = models
        redirects = list(dict.fromkeys(REDIRECT_TARGET_RE.findall(m_body)))
        if redirects:
            entry["redirects"] = redirects
        statuses = sorted({int(s) for s in HTTP_STATUS_RE.findall(m_body)})
        if statuses:
            entry["status"] = statuses
        entry["passes_next"] = "$next(" in m_body
        methods_summary.append(entry)

    payload: dict[str, Any] = {
        "src": php_path.name,
        "namespace": ns_m.group(1) if ns_m else None,
        "class": cls_name,
    }
    if parent_cls:
        payload["extends"] = parent_cls
    if all_models:
        payload["models_touched"] = all_models
    payload["methods"] = methods_summary
    return payload


def write_middleware_context(php_file: Path, dest_dir: Path) -> Path:
    dest_dir.mkdir(parents=True, exist_ok=True)
    parsed = parse_middleware_php(php_file)
    out_file = dest_dir / f"{snake_case(php_file.stem)}_context.yaml"
    out_file.write_text(dump_compact_yaml(parsed), encoding="utf-8")
    return out_file


def main() -> None:
    parser = argparse.ArgumentParser(description="Ekstrak konteks YAML middleware")
    parser.add_argument("target", nargs="?", default=str(DEFAULT_MIDDLEWARE_DIR))
    parser.add_argument("--out-dir", "-o", default=str(DEFAULT_OUT_DIR))
    args = parser.parse_args()

    files = process_php_target(Path(args.target).resolve(), Path(args.out_dir).resolve(), write_middleware_context)
    print(f"Tersimpan {len(files)} konteks middleware ke: {Path(args.out_dir).resolve()}")


if __name__ == "__main__":
    main()