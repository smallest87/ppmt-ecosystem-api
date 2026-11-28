from __future__ import annotations

from pathlib import Path
from typing import Callable


def process_php_target(
    target_path: Path,
    out_root: Path,
    handler: Callable[[Path, Path], Path],
) -> list[Path]:
    if not target_path.exists():
        raise FileNotFoundError(f"Path tidak ditemukan: {target_path}")

    out_root.mkdir(parents=True, exist_ok=True)
    generated: list[Path] = []

    if target_path.is_file():
        generated.append(handler(target_path, out_root))
        return generated

    for php_file in sorted(target_path.rglob("*.php")):
        rel_parent = php_file.parent.relative_to(target_path)
        dest_dir = out_root / rel_parent
        generated.append(handler(php_file, dest_dir))

    return generated