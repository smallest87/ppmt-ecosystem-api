from __future__ import annotations

import argparse
import sys
from pathlib import Path
from typing import Any

MCP_ROOT = Path(__file__).resolve().parents[1]
if str(MCP_ROOT) not in sys.path:
    sys.path.insert(0, str(MCP_ROOT))

from shared.yaml_io import dump_ir_yaml, load_yaml_file  # noqa: E402

CONTEXT_ROOT = MCP_ROOT / "output" / "context"
DEFAULT_OUT_DIR = MCP_ROOT / "output" / "diagrams" / "global"


def _load_all_context(domain: str) -> list[dict[str, Any]]:
    folder = CONTEXT_ROOT / domain
    if not folder.exists():
        return []
    docs: list[dict[str, Any]] = []
    for yml in sorted(folder.rglob("*_context.yaml")):
        data = load_yaml_file(yml)
        if data:
            data["_rel"] = yml.relative_to(folder).as_posix()
            docs.append(data)
    return docs


def build_global_ir() -> dict[str, Any]:
    return {
        "kind": "global",
        "source": "output/context",
        "routes": _load_all_context("routes"),
        "controllers": _load_all_context("controllers"),
        "models": _load_all_context("models"),
        "policies": _load_all_context("policies"),
        "middlewares": _load_all_context("middlewares"),
        "resources": _load_all_context("resources"),
        "migrations": _load_all_context("migrations"),
    }


def write_global_ir(out_dir: Path) -> Path:
    out_dir.mkdir(parents=True, exist_ok=True)
    out_file = out_dir / "system_global_diagram_ir.yaml"
    out_file.write_text(dump_ir_yaml(build_global_ir()), encoding="utf-8")
    return out_file


def main() -> None:
    parser = argparse.ArgumentParser(description="Hasilkan IR diagram global lintas domain")
    parser.add_argument("--out-dir", "-o", default=str(DEFAULT_OUT_DIR))
    args = parser.parse_args()

    out_file = write_global_ir(Path(args.out_dir).resolve())
    print(f"Tersimpan IR global ke: {out_file}")


if __name__ == "__main__":
    main()