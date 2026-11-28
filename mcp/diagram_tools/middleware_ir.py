from __future__ import annotations

import argparse
import sys
from pathlib import Path
from typing import Any

MCP_ROOT = Path(__file__).resolve().parents[1]
if str(MCP_ROOT) not in sys.path:
    sys.path.insert(0, str(MCP_ROOT))

from context_tools.middleware_context import parse_middleware_php  # noqa: E402
from shared.batch_runner import process_php_target  # noqa: E402
from shared.php_ast import PROJECT_ROOT, snake_case  # noqa: E402
from shared.yaml_io import dump_ir_yaml  # noqa: E402

DEFAULT_MIDDLEWARE_DIR = PROJECT_ROOT / "app" / "Http" / "Middleware"
DEFAULT_OUT_DIR = MCP_ROOT / "output" / "diagrams" / "middlewares"


def build_middleware_ir(parsed: dict[str, Any]) -> dict[str, Any]:
    cls_name = parsed.get("class") or "Middleware"
    nodes: list[dict[str, Any]] = [
        {"id": f"MW_{cls_name}", "type": "middleware", "label": cls_name},
        {"id": "FLOW_Next", "type": "pipeline", "label": "$next($request)"},
    ]
    edges: list[dict[str, Any]] = []
    seen_nodes: set[str] = {f"MW_{cls_name}", "FLOW_Next"}
    seen_edges: set[tuple[str, str, str]] = set()

    def add_edge(src: str, dst: str, label: str) -> None:
        key = (src, dst, label)
        if key not in seen_edges:
            seen_edges.add(key)
            edges.append({"from": src, "to": dst, "label": label})

    for m in parsed.get("methods", []):
        m_id = f"M_{m['name']}"
        nodes.append({"id": m_id, "type": "method", "label": m["name"]})
        add_edge(f"MW_{cls_name}", m_id, "runs")

        for chk in m.get("checks", []):
            c_id = f"CHK_{chk}"
            if c_id not in seen_nodes:
                seen_nodes.add(c_id)
                nodes.append({"id": c_id, "type": "check", "label": chk})
            add_edge(m_id, c_id, "verifies")

        for mod in m.get("models", []):
            mod_id = f"MDL_{mod}"
            if mod_id not in seen_nodes:
                seen_nodes.add(mod_id)
                nodes.append({"id": mod_id, "type": "model", "label": mod})
            add_edge(m_id, mod_id, "queries")

        if m.get("passes_next"):
            add_edge(m_id, "FLOW_Next", "forwards")

    return {
        "kind": "middleware",
        "source": parsed["src"],
        "middleware": cls_name,
        "namespace": parsed["namespace"],
        "nodes": nodes,
        "edges": edges,
        "methods": parsed.get("methods", []),
    }


def write_middleware_ir(php_file: Path, dest_dir: Path) -> Path:
    dest_dir.mkdir(parents=True, exist_ok=True)
    parsed = parse_middleware_php(php_file)
    out_file = dest_dir / f"{snake_case(php_file.stem)}_diagram_ir.yaml"
    out_file.write_text(dump_ir_yaml(build_middleware_ir(parsed)), encoding="utf-8")
    return out_file


def main() -> None:
    parser = argparse.ArgumentParser(description="Hasilkan IR diagram middleware")
    parser.add_argument("target", nargs="?", default=str(DEFAULT_MIDDLEWARE_DIR))
    parser.add_argument("--out-dir", "-o", default=str(DEFAULT_OUT_DIR))
    args = parser.parse_args()

    files = process_php_target(Path(args.target).resolve(), Path(args.out_dir).resolve(), write_middleware_ir)
    print(f"Tersimpan {len(files)} IR middleware ke: {Path(args.out_dir).resolve()}")


if __name__ == "__main__":
    main()