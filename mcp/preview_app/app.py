from __future__ import annotations

from pathlib import Path

from fastapi import FastAPI, HTTPException, Query
from fastapi.responses import FileResponse, JSONResponse
from fastapi.staticfiles import StaticFiles

APP_DIR = Path(__file__).resolve().parent
MCP_ROOT = APP_DIR.parent
DIAGRAMS_ROOT = (MCP_ROOT / "output" / "diagrams").resolve()
WEB_DIR = (APP_DIR / "web").resolve()

WEB_DIR.mkdir(parents=True, exist_ok=True)
DIAGRAMS_ROOT.mkdir(parents=True, exist_ok=True)

app = FastAPI(title="PPMT Mermaid Preview")
app.mount("/web", StaticFiles(directory=str(WEB_DIR)), name="web")


def _resolve_safe_mmd(rel_path: str) -> Path:
    cleaned = rel_path.lstrip("/\\")
    candidate = (DIAGRAMS_ROOT / cleaned).resolve()
    if DIAGRAMS_ROOT not in candidate.parents and candidate != DIAGRAMS_ROOT:
        raise HTTPException(status_code=403, detail="Akses path di luar output/diagrams ditolak.")
    if not candidate.exists() or not candidate.is_file() or candidate.suffix.lower() != ".mmd":
        raise HTTPException(status_code=404, detail="Berkas .mmd tidak ditemukan.")
    return candidate


@app.get("/")
def index() -> FileResponse:
    index_file = WEB_DIR / "index.html"
    if not index_file.exists():
        raise HTTPException(status_code=404, detail="preview_app/web/index.html belum ada.")
    return FileResponse(index_file)


@app.get("/api/diagrams")
def list_diagrams(domain: str | None = Query(default=None), q: str | None = Query(default=None)) -> JSONResponse:
    items: list[dict[str, object]] = []
    query_str = (q or "").strip().lower()

    for mmd_file in sorted(DIAGRAMS_ROOT.rglob("*.mmd")):
        rel = mmd_file.relative_to(DIAGRAMS_ROOT).as_posix()
        parts = rel.split("/")
        file_domain = parts[0] if len(parts) > 1 else "root"

        if domain and domain != "all" and file_domain != domain:
            continue
        if query_str and query_str not in rel.lower():
            continue

        stat = mmd_file.stat()
        items.append({
            "path": rel,
            "name": mmd_file.name,
            "domain": file_domain,
            "size": stat.st_size,
        })

    domains = sorted({
        p.relative_to(DIAGRAMS_ROOT).as_posix().split("/")[0]
        for p in DIAGRAMS_ROOT.rglob("*.mmd")
        if "/" in p.relative_to(DIAGRAMS_ROOT).as_posix()
    })

    return JSONResponse({
        "root": str(DIAGRAMS_ROOT),
        "count": len(items),
        "domains": domains,
        "items": items,
    })


@app.get("/api/diagram")
def get_diagram(path: str = Query(..., min_length=1)) -> JSONResponse:
    target = _resolve_safe_mmd(path)
    content = target.read_text(encoding="utf-8")
    return JSONResponse({
        "path": target.relative_to(DIAGRAMS_ROOT).as_posix(),
        "name": target.name,
        "content": content,
    })