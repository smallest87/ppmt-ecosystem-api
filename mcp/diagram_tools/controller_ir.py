from __future__ import annotations

import argparse
import sys
from pathlib import Path
from typing import Any

MCP_ROOT = Path(__file__).resolve().parents[1]
if str(MCP_ROOT) not in sys.path:
    sys.path.insert(0, str(MCP_ROOT))

from context_tools.controller_context import parse_controller_php  # noqa: E402
from shared.batch_runner import process_php_target  # noqa: E402
from shared.php_ast import PROJECT_ROOT, snake_case  # noqa: E402
from shared.yaml_io import dump_ir_yaml  # noqa: E402

DEFAULT_CONTROLLERS_DIR = PROJECT_ROOT / "app" / "Http" / "Controllers"
DEFAULT_OUT_DIR = MCP_ROOT / "output" / "diagrams" / "controllers"


def build_controller_ir(parsed: dict[str, Any]) -> dict[str, Any]:
    cls_name = parsed.get("class") or "Controller"
    nodes: list[dict[str, Any]] = [{"id": f"CTRL_{cls_name}", "type": "controller", "label": cls_name}]
    edges: list[dict[str, Any]] = []
    seen_guards: set[str] = set()
    seen_models: set[str] = set()
    seen_rels: set[str] = set()
    seen_edges: set[tuple[str, str, str]] = set()

    def add_edge(src: str, dst: str, label: str) -> None:
        key = (src, dst, label)
        if key not in seen_edges:
            seen_edges.add(key)
            edges.append({"from": src, "to": dst, "label": label})

    for m in parsed.get("methods", []):
        m_id = f"M_{m['name']}"
        nodes.append({"id": m_id, "type": "method", "label": m["name"]})
        add_edge(f"CTRL_{cls_name}", m_id, "exposes")

        for g in m.get("guards", []):
            g_id = f"GRD_{g}"
            if g not in seen_guards:
                seen_guards.add(g)
                nodes.append({"id": g_id, "type": "guard", "label": g})
            add_edge(m_id, g_id, "checks")

        for mod in m.get("models", []):
            mod_id = f"MDL_{mod}"
            if mod not in seen_models:
                seen_models.add(mod)
                nodes.append({"id": mod_id, "type": "model", "label": mod})
            add_edge(m_id, mod_id, "touches")

        for rel in m.get("with", []):
            rel_id = f"REL_{rel.replace('.', '_')}"
            if rel not in seen_rels:
                seen_rels.add(rel)
                nodes.append({"id": rel_id, "type": "relation", "label": rel})
            add_edge(m_id, rel_id, "eager_loads")

    return {
        "kind": "controller",
        "source": parsed["src"],
        "controller": cls_name,
        "namespace": parsed["namespace"],
        "nodes": nodes,
        "edges": edges,
        "methods": parsed.get("methods", []),
    }


def write_controller_ir(php_file: Path, dest_dir: Path) -> Path:
    dest_dir.mkdir(parents=True, exist_ok=True)
    parsed = parse_controller_php(php_file)
    out_file = dest_dir / f"{snake_case(php_file.stem)}_diagram_ir.yaml"
    out_file.write_text(dump_ir_yaml(build_controller_ir(parsed)), encoding="utf-8")
    return out_file


def main() -> None:
    parser = argparse.ArgumentParser(description="Hasilkan IR diagram controller")
    parser.add_argument("target", nargs="?", default=str(DEFAULT_CONTROLLERS_DIR))
    parser.add_argument("--out-dir", "-o", default=str(DEFAULT_OUT_DIR))
    args = parser.parse_args()

    files = process_php_target(Path(args.target).resolve(), Path(args.out_dir).resolve(), write_controller_ir)
    print(f"Tersimpan {len(files)} IR controller ke: {Path(args.out_dir).resolve()}")


if __name__ == "__main__":
    main()