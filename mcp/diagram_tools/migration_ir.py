from __future__ import annotations

import argparse
import sys
from pathlib import Path
from typing import Any

MCP_ROOT = Path(__file__).resolve().parents[1]
if str(MCP_ROOT) not in sys.path:
    sys.path.insert(0, str(MCP_ROOT))

from context_tools.migration_context import parse_migration_php  # noqa: E402
from shared.batch_runner import process_php_target  # noqa: E402
from shared.php_ast import PROJECT_ROOT  # noqa: E402
from shared.yaml_io import dump_ir_yaml  # noqa: E402

DEFAULT_MIGRATIONS_DIR = PROJECT_ROOT / "database" / "migrations"
DEFAULT_OUT_DIR = MCP_ROOT / "output" / "diagrams" / "migrations"


def build_migration_ir(parsed: dict[str, Any]) -> dict[str, Any]:
    nodes: list[dict[str, Any]] = []
    edges: list[dict[str, Any]] = []
    seen_nodes: set[str] = set()
    seen_edges: set[tuple[str, str, str]] = set()
    tables_ir: list[dict[str, Any]] = []

    def ensure_table(tbl: str) -> str:
        nid = f"TBL_{tbl}"
        if nid not in seen_nodes:
            seen_nodes.add(nid)
            nodes.append({"id": nid, "type": "table", "label": tbl})
        return nid

    for op in parsed.get("operations", []):
        tbl = str(op.get("table") or "unknown_table")
        src_nid = ensure_table(tbl)
        cols = op.get("columns", [])
        fks = op.get("foreign_keys", [])
        tables_ir.append({
            "table": tbl,
            "op": op.get("op"),
            "columns": cols,
            "foreign_keys": fks,
            "indexes": op.get("indexes", []),
        })

        for fk in fks:
            ref_tbl = fk.get("references_table")
            if ref_tbl:
                dst_nid = ensure_table(str(ref_tbl))
                lbl = f"{fk.get('column')} -> {ref_tbl}.{fk.get('references_column', 'id')}"
                key = (src_nid, dst_nid, lbl)
                if key not in seen_edges:
                    seen_edges.add(key)
                    edges.append({
                        "from": src_nid,
                        "to": dst_nid,
                        "label": lbl,
                        "on_delete": fk.get("on_delete"),
                    })

    return {
        "kind": "migration",
        "source": parsed["src"],
        "tables": tables_ir,
        "nodes": nodes,
        "edges": edges,
    }


def write_migration_ir(php_file: Path, dest_dir: Path) -> Path:
    dest_dir.mkdir(parents=True, exist_ok=True)
    parsed = parse_migration_php(php_file)
    out_file = dest_dir / f"{php_file.stem}_diagram_ir.yaml"
    out_file.write_text(dump_ir_yaml(build_migration_ir(parsed)), encoding="utf-8")
    return out_file


def main() -> None:
    parser = argparse.ArgumentParser(description="Hasilkan IR diagram migrasi")
    parser.add_argument("target", nargs="?", default=str(DEFAULT_MIGRATIONS_DIR))
    parser.add_argument("--out-dir", "-o", default=str(DEFAULT_OUT_DIR))
    args = parser.parse_args()

    files = process_php_target(Path(args.target).resolve(), Path(args.out_dir).resolve(), write_migration_ir)
    print(f"Tersimpan {len(files)} IR migrasi ke: {Path(args.out_dir).resolve()}")


if __name__ == "__main__":
    main()