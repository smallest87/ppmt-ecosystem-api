from __future__ import annotations

import argparse
import sys
from pathlib import Path
from typing import Any

MCP_ROOT = Path(__file__).resolve().parents[1]
if str(MCP_ROOT) not in sys.path:
    sys.path.insert(0, str(MCP_ROOT))

from context_tools.policy_context import parse_policy_php  # noqa: E402
from shared.batch_runner import process_php_target  # noqa: E402
from shared.php_ast import PROJECT_ROOT, snake_case  # noqa: E402
from shared.yaml_io import dump_ir_yaml  # noqa: E402

DEFAULT_POLICIES_DIR = PROJECT_ROOT / "app" / "Policies"
DEFAULT_OUT_DIR = MCP_ROOT / "output" / "diagrams" / "policies"


def build_policy_ir(parsed: dict[str, Any]) -> dict[str, Any]:
    cls_name = parsed.get("class") or "Policy"
    nodes: list[dict[str, Any]] = [
        {"id": f"POL_{cls_name}", "type": "policy", "label": cls_name},
        {"id": "USR_User", "type": "actor", "label": "User"},
    ]
    edges: list[dict[str, Any]] = []
    seen_nodes: set[str] = {f"POL_{cls_name}", "USR_User"}
    seen_edges: set[tuple[str, str, str]] = set()

    def add_edge(src: str, dst: str, label: str) -> None:
        key = (src, dst, label)
        if key not in seen_edges:
            seen_edges.add(key)
            edges.append({"from": src, "to": dst, "label": label})

    for mod in parsed.get("models_touched", []):
        m_id = f"MDL_{mod}"
        if m_id not in seen_nodes:
            seen_nodes.add(m_id)
            nodes.append({"id": m_id, "type": "model", "label": mod})

    for ab in parsed.get("abilities", []):
        ab_id = f"ABL_{ab['ability']}"
        nodes.append({"id": ab_id, "type": "ability", "label": ab["ability"]})
        add_edge(f"POL_{cls_name}", ab_id, "defines")
        add_edge("USR_User", ab_id, "requests")

        for chk in ab.get("checks", []):
            chk_id = f"CHK_{chk}"
            if chk_id not in seen_nodes:
                seen_nodes.add(chk_id)
                nodes.append({"id": chk_id, "type": "check", "label": chk})
            add_edge(ab_id, chk_id, "evaluates")

        for mod in ab.get("models", []) or parsed.get("target_models", []):
            add_edge(ab_id, f"MDL_{mod}", "governs")

    return {
        "kind": "policy",
        "source": parsed["src"],
        "policy": cls_name,
        "namespace": parsed["namespace"],
        "target_models": parsed.get("target_models", []),
        "nodes": nodes,
        "edges": edges,
        "abilities": parsed.get("abilities", []),
    }


def write_policy_ir(php_file: Path, dest_dir: Path) -> Path:
    dest_dir.mkdir(parents=True, exist_ok=True)
    parsed = parse_policy_php(php_file)
    out_file = dest_dir / f"{snake_case(php_file.stem)}_diagram_ir.yaml"
    out_file.write_text(dump_ir_yaml(build_policy_ir(parsed)), encoding="utf-8")
    return out_file


def main() -> None:
    parser = argparse.ArgumentParser(description="Hasilkan IR diagram policy")
    parser.add_argument("target", nargs="?", default=str(DEFAULT_POLICIES_DIR))
    parser.add_argument("--out-dir", "-o", default=str(DEFAULT_OUT_DIR))
    args = parser.parse_args()

    files = process_php_target(Path(args.target).resolve(), Path(args.out_dir).resolve(), write_policy_ir)
    print(f"Tersimpan {len(files)} IR policy ke: {Path(args.out_dir).resolve()}")


if __name__ == "__main__":
    main()