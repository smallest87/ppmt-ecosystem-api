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
from shared.php_ast import PROJECT_ROOT, find_matching_brace, find_statement_end  # noqa: E402
from shared.yaml_io import dump_compact_yaml  # noqa: E402

DEFAULT_MIGRATIONS_DIR = PROJECT_ROOT / "database" / "migrations"
DEFAULT_OUT_DIR = MCP_ROOT / "output" / "context" / "migrations"

SCHEMA_OP_RE = re.compile(
    r"Schema::(create|table|dropIfExists|drop|rename)\(\s*['\"]([^'\"]+)['\"]\s*(?:,\s*function\s*\([^)]*\)\s*\{)?",
    re.MULTILINE,
)
COL_DEF_RE = re.compile(
    r"\$(?:table)\??->(id|ulid|uuid|foreignId|foreignUuid|string|char|text|mediumText|longText|"
    r"integer|tinyInteger|smallInteger|mediumInteger|bigInteger|unsignedBigInteger|unsignedInteger|"
    r"decimal|float|double|boolean|date|dateTime|timestamp|timestamps|softDeletes|json|jsonb|enum)\("
    r"(?:\s*['\"]([^'\"]+)['\"])?"
)
INDEX_DEF_RE = re.compile(
    r"\$(?:table)\??->(unique|index|fullText|spatialIndex|primary)\(\s*(?:\[([^\]]+)\]|['\"]([^'\"]+)['\"])"
)
FK_CHAIN_RE = re.compile(
    r"\$(?:table)\??->foreign(?:Id|Uuid)?\(\s*['\"]([^'\"]+)['\"]\s*\)(?P<chain>.*?);"
    r"|\$(?:table)\??->foreign\(\s*(?:\[([^\]]+)\]|['\"]([^'\"]+)['\"])\s*\)(?P<chain2>.*?);",
    re.DOTALL,
)
REF_ON_RE = re.compile(r"->references\(\s*['\"]([^'\"]+)['\"]\s*\)\s*->on\(\s*['\"]([^'\"]+)['\"]\s*\)")
CONSTRAINED_RE = re.compile(r"->constrained\(\s*(?:['\"]([^'\"]*)['\"])?")
ON_DELETE_RE = re.compile(r"->onDelete\(\s*['\"]([^'\"]+)['\"]\s*\)")
ON_UPDATE_RE = re.compile(r"->onUpdate\(\s*['\"]([^'\"]+)['\"]\s*\)")
DROP_COL_RE = re.compile(r"\$(?:table)\??->dropColumn(?:\s*\(\s*(?:\[([^\]]+)\]|['\"]([^'\"]+)['\"])\s*\))?")


def _singular_to_table(col_name: str) -> str:
    base = re.sub(r"_(?:id|uuid|ulid)$", "", col_name)
    if base.endswith("y") and len(base) > 1 and base[-2] not in "aiueo":
        return base[:-1] + "ies"
    return base + "s"


def parse_migration_php(php_path: Path) -> dict[str, Any]:
    content = php_path.read_text(encoding="utf-8")
    operations: list[dict[str, Any]] = []
    tables_touched: list[str] = []

    for m in SCHEMA_OP_RE.finditer(content):
        op_type = m.group(1)
        table_name = m.group(2)
        if table_name not in tables_touched:
            tables_touched.append(table_name)

        has_closure = m.group(0).rstrip().endswith("{")
        if has_closure:
            open_brace = content.find("{", m.end() - 1)
            close_brace = find_matching_brace(content, open_brace)
            block = content[open_brace + 1 : close_brace]
        else:
            stmt_end = find_statement_end(content, m.start())
            block = content[m.end() : stmt_end]

        columns: list[dict[str, str]] = []
        seen_cols: set[str] = set()
        for cm in COL_DEF_RE.finditer(block):
            ctype = cm.group(1)
            cname = cm.group(2)
            if not cname:
                if ctype == "id":
                    cname = "id"
                elif ctype == "timestamps":
                    cname = "created_at,updated_at"
                elif ctype == "softDeletes":
                    cname = "deleted_at"
                else:
                    cname = ctype
            if cname not in seen_cols:
                seen_cols.add(cname)
                columns.append({"name": cname, "type": ctype})

        indexes: list[dict[str, Any]] = []
        for im in INDEX_DEF_RE.finditer(block):
            itype = im.group(1)
            raw_list = im.group(2) or im.group(3) or ""
            cols = [x.strip().strip("'\"") for x in raw_list.split(",") if x.strip().strip("'\"")]
            indexes.append({"type": itype, "columns": cols})

        foreign_keys: list[dict[str, Any]] = []
        for fm in FK_CHAIN_RE.finditer(block):
            local_col = fm.group(1) or fm.group(4) or ""
            if not local_col and fm.group(3):
                local_col = fm.group(3).strip().strip("'\"")
            chain = (fm.group("chain") or "") + (fm.group("chain2") or "")

            ref_table: str | None = None
            ref_col = "id"
            ref_m = REF_ON_RE.search(chain)
            if ref_m:
                ref_col = ref_m.group(1)
                ref_table = ref_m.group(2)
            else:
                con_m = CONSTRAINED_RE.search(chain)
                if con_m:
                    explicit_tbl = (con_m.group(1) or "").strip()
                    ref_table = explicit_tbl if explicit_tbl else _singular_to_table(local_col)

            fk_entry: dict[str, Any] = {"column": local_col}
            if ref_table:
                fk_entry["references_table"] = ref_table
                fk_entry["references_column"] = ref_col
            del_m = ON_DELETE_RE.search(chain)
            if del_m:
                fk_entry["on_delete"] = del_m.group(1)
            upd_m = ON_UPDATE_RE.search(chain)
            if upd_m:
                fk_entry["on_update"] = upd_m.group(1)
            foreign_keys.append(fk_entry)

        dropped_cols: list[str] = []
        for dm in DROP_COL_RE.finditer(block):
            raw_d = dm.group(1) or dm.group(2) or ""
            for col in raw_d.split(","):
                c_clean = col.strip().strip("'\"")
                if c_clean and c_clean not in dropped_cols:
                    dropped_cols.append(c_clean)

        op_item: dict[str, Any] = {
            "op": op_type,
            "table": table_name,
        }
        if columns:
            op_item["columns"] = columns
        if indexes:
            op_item["indexes"] = indexes
        if foreign_keys:
            op_item["foreign_keys"] = foreign_keys
        if dropped_cols:
            op_item["drop_columns"] = dropped_cols
        operations.append(op_item)

    payload: dict[str, Any] = {"src": php_path.name}
    if tables_touched:
        payload["tables"] = tables_touched
    payload["operations"] = operations
    return payload


def write_migration_context(php_file: Path, dest_dir: Path) -> Path:
    dest_dir.mkdir(parents=True, exist_ok=True)
    parsed = parse_migration_php(php_file)
    out_file = dest_dir / f"{php_file.stem}_context.yaml"
    out_file.write_text(dump_compact_yaml(parsed), encoding="utf-8")
    return out_file


def main() -> None:
    parser = argparse.ArgumentParser(description="Ekstrak konteks YAML migrasi")
    parser.add_argument("target", nargs="?", default=str(DEFAULT_MIGRATIONS_DIR))
    parser.add_argument("--out-dir", "-o", default=str(DEFAULT_OUT_DIR))
    args = parser.parse_args()

    files = process_php_target(Path(args.target).resolve(), Path(args.out_dir).resolve(), write_migration_context)
    print(f"Tersimpan {len(files)} konteks migrasi ke: {Path(args.out_dir).resolve()}")


if __name__ == "__main__":
    main()