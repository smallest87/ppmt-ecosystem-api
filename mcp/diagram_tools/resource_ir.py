from __future__ import annotations

import argparse
import sys
from pathlib import Path
from typing import Any

MCP_ROOT = Path(__file__).resolve().parents[1]
if str(MCP_ROOT) not in sys.path:
    sys.path.insert(0, str(MCP_ROOT))

from context_tools.resource_context import parse_resource_php  # noqa: E402
from shared.batch_runner import process_php_target  # noqa: E402
from shared.php_ast import PROJECT_ROOT, snake_case  # noqa: E402
from shared.yaml_io import dump_ir_yaml  # noqa: E402

DEFAULT_RESOURCES_DIR = PROJECT_ROOT / "app" / "Http" / "Resources"
DEFAULT_OUT_DIR = MCP_ROOT / "output" / "diagrams" / "resources"


def build_resource_ir(parsed: dict[str, Any]) -> dict[str, Any]:
    cls_name = parsed.get("class") or "Resource"
    nodes: list[dict[str, Any]] = [{"id": f"RES_{cls_name}", "type": "resource", "label": cls_name}]
    edges: list[dict[str, Any]] = []
    seen_nodes: set[str] = {f"RES_{cls_name}"}
    seen_edges: set[tuple[str, str, str]] = set()

    def add_edge(src: str, dst: str, label: str) -> None:
        key = (src, dst, label)
        if key not in seen_edges:
            seen_edges.add(key)
            edges.append({"from": src, "to": dst, "label": label})

    for rel in parsed.get("when_loaded", []):
        r_id = f"REL_{rel.replace('.', '_')}"
        if r_id not in seen_nodes:
            seen_nodes.add(r_id)
            nodes.append({"id": r_id, "type": "relation", "label": rel})
        add_edge(f"RES_{cls_name}", r_id, "when_loaded")

    for nr in parsed.get("nested_resources", []):
        n_id = f"RES_{nr}"
        if n_id not in seen_nodes:
            seen_nodes.add(n_id)
            nodes.append({"id": n_id, "type": "nested_resource", "label": nr})
        add_edge(f"RES_{cls_name}", n_id, "embeds")

    return {
        "kind": "resource",
        "source": parsed["src"],
        "resource": cls_name,
        "namespace": parsed["namespace"],
        "fields": parsed.get("fields", []),
        "when_loaded": parsed.get("when_loaded", []),
        "nested_resources": parsed.get("nested_resources", []),
        "nodes": nodes,
        "edges": edges,
    }


def write_resource_ir(php_file: Path, dest_dir: Path) -> Path:
    dest_dir.mkdir(parents=True, exist_ok=True)
    parsed = parse_resource_php(php_file)
    out_file = dest_dir / f"{snake_case(php_file.stem)}_diagram_ir.yaml"
    out_file.write_text(dump_ir_yaml(build_resource_ir(parsed)), encoding="utf-8")
    return out_file


def main() -> None:
    parser = argparse.ArgumentParser(description="Hasilkan IR diagram resource")
    parser.add_argument("target", nargs="?", default=str(DEFAULT_RESOURCES_DIR))
    parser.add_argument("--out-dir", "-o", default=str(DEFAULT_OUT_DIR))
    args = parser.parse_args()

    files = process_php_target(Path(args.target).resolve(), Path(args.out_dir).resolve(), write_resource_ir)
    print(f"Tersimpan {len(files)} IR resource ke: {Path(args.out_dir).resolve()}")


if __name__ == "__main__":
    main()