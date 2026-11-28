from __future__ import annotations

import argparse
import sys
from pathlib import Path
from typing import Any

MCP_ROOT = Path(__file__).resolve().parents[1]
if str(MCP_ROOT) not in sys.path:
    sys.path.insert(0, str(MCP_ROOT))

from context_tools.model_context import parse_model_php  # noqa: E402
from shared.batch_runner import process_php_target  # noqa: E402
from shared.php_ast import PROJECT_ROOT, snake_case  # noqa: E402
from shared.yaml_io import dump_ir_yaml  # noqa: E402

DEFAULT_MODELS_DIR = PROJECT_ROOT / "app" / "Models"
DEFAULT_OUT_DIR = MCP_ROOT / "output" / "diagrams" / "models"


def build_model_ir(parsed: dict[str, Any]) -> dict[str, Any]:
    cls_name = parsed.get("class") or "Model"
    nodes: list[dict[str, Any]] = [
        {
            "id": f"MDL_{cls_name}",
            "type": "model",
            "label": cls_name,
            "table": parsed.get("props", {}).get("table") or (snake_case(cls_name) + "s"),
        }
    ]
    edges: list[dict[str, Any]] = []
    seen_nodes: set[str] = {f"MDL_{cls_name}"}
    seen_edges: set[tuple[str, str, str]] = set()

    for rel in parsed.get("relations", []):
        target = rel["target"]
        rel_type = rel["type"]
        rel_name = rel["name"]
        target_id = f"MDL_{target}"
        if target_id not in seen_nodes:
            seen_nodes.add(target_id)
            nodes.append({"id": target_id, "type": "related_model", "label": target})
        key = (f"MDL_{cls_name}", target_id, f"{rel_type}:{rel_name}")
        if key not in seen_edges:
            seen_edges.add(key)
            edges.append({"from": f"MDL_{cls_name}", "to": target_id, "label": rel_type, "relation_name": rel_name})

    return {
        "kind": "model",
        "source": parsed["src"],
        "model": cls_name,
        "namespace": parsed["namespace"],
        "table": parsed.get("props", {}).get("table"),
        "fillable": parsed.get("fillable", []),
        "casts": parsed.get("casts", {}),
        "nodes": nodes,
        "edges": edges,
        "relations": parsed.get("relations", []),
    }


def write_model_ir(php_file: Path, dest_dir: Path) -> Path:
    dest_dir.mkdir(parents=True, exist_ok=True)
    parsed = parse_model_php(php_file)
    out_file = dest_dir / f"{snake_case(php_file.stem)}_diagram_ir.yaml"
    out_file.write_text(dump_ir_yaml(build_model_ir(parsed)), encoding="utf-8")
    return out_file


def main() -> None:
    parser = argparse.ArgumentParser(description="Hasilkan IR diagram model")
    parser.add_argument("target", nargs="?", default=str(DEFAULT_MODELS_DIR))
    parser.add_argument("--out-dir", "-o", default=str(DEFAULT_OUT_DIR))
    args = parser.parse_args()

    files = process_php_target(Path(args.target).resolve(), Path(args.out_dir).resolve(), write_model_ir)
    print(f"Tersimpan {len(files)} IR model ke: {Path(args.out_dir).resolve()}")


if __name__ == "__main__":
    main()