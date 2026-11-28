from __future__ import annotations

import html
import sys
from pathlib import Path
from typing import Any

MCP_ROOT = Path(__file__).resolve().parent
if str(MCP_ROOT) not in sys.path:
    sys.path.insert(0, str(MCP_ROOT))

from shared.php_ast import PROJECT_ROOT  # noqa: E402

CONTEXT_ROOT = MCP_ROOT / "output" / "context"
DIAGRAMS_ROOT = MCP_ROOT / "output" / "diagrams"
OUT_HTML = MCP_ROOT / "DOKUMENTASI_DAN_SOP.html"

LARAVEL_TARGETS: list[tuple[str, str, Path]] = [
    ("Controllers", "app/Http/Controllers", PROJECT_ROOT / "app" / "Http" / "Controllers"),
    ("Models", "app/Models", PROJECT_ROOT / "app" / "Models"),
    ("Policies", "app/Policies", PROJECT_ROOT / "app" / "Policies"),
    ("Middlewares", "app/Http/Middleware", PROJECT_ROOT / "app" / "Http" / "Middleware"),
    ("Resources", "app/Http/Resources", PROJECT_ROOT / "app" / "Http" / "Resources"),
    ("Migrations", "database/migrations", PROJECT_ROOT / "database" / "migrations"),
    ("Routes", "routes", PROJECT_ROOT / "routes"),
]


def _scan_laravel_folders() -> list[dict[str, Any]]:
    results: list[dict[str, Any]] = []
    for label, rel_path, folder in LARAVEL_TARGETS:
        if not folder.exists():
            results.append({
                "label": label,
                "rel_path": rel_path,
                "exists": False,
                "file_count": 0,
                "subfolders": [],
                "sample_files": [],
            })
            continue

        php_files = sorted(folder.rglob("*.php"))
        subfolders = sorted({
            p.parent.relative_to(folder).as_posix()
            for p in php_files
            if p.parent != folder
        })
        sample_files = [p.relative_to(folder).as_posix() for p in php_files[:12]]

        results.append({
            "label": label,
            "rel_path": rel_path,
            "exists": True,
            "file_count": len(php_files),
            "subfolders": subfolders,
            "sample_files": sample_files,
        })
    return results


def _count_artifacts(folder: Path, pattern: str) -> int:
    if not folder.exists():
        return 0
    return len(list(folder.rglob(pattern)))


def _build_dynamic_folder_html(folders: list[dict[str, Any]]) -> str:
    cards: list[str] = []
    for item in folders:
        label = html.escape(item["label"])
        rel_path = html.escape(item["rel_path"])
        count = item["file_count"]
        status = "Ada" if item["exists"] else "Tidak ada"

        subs = item["subfolders"]
        sub_text = html.escape(", ".join(subs[:10])) if subs else "<em>(langsung di root folder)</em>"
        if len(subs) > 10:
            sub_text += f" <em>(+{len(subs) - 10} subfolder lagi)</em>"

        files_html = "".join(
            f"<li><code>{html.escape(f)}</code></li>" for f in item["sample_files"]
        )
        if not files_html:
            files_html = "<li><em>Belum ada file .php</em></li>"

        extra_note = ""
        if count > len(item["sample_files"]):
            extra_note = f"<p class='muted-note'>Menampilkan {len(item['sample_files'])} dari {count} file.</p>"

        cards.append(f"""
        <div class="folder-card">
          <div class="folder-card-head">
            <div>
              <strong>{label}</strong>
              <div class="folder-path-sub"><code>{rel_path}</code> &bull; Status: {status}</div>
            </div>
            <span class="count-pill">{count} file</span>
          </div>
          <div class="folder-meta"><strong>Subfolder:</strong> {sub_text}</div>
          <ul class="file-preview-list">{files_html}</ul>
          {extra_note}
        </div>
        """)
    return "\n".join(cards)


def generate_html() -> Path:
    folders = _scan_laravel_folders()
    dynamic_cards_html = _build_dynamic_folder_html(folders)

    total_laravel_files = sum(x["file_count"] for x in folders)
    total_context = _count_artifacts(CONTEXT_ROOT, "*_context.yaml")
    total_ir = _count_artifacts(DIAGRAMS_ROOT, "*_diagram_ir.yaml")
    total_mmd = _count_artifacts(DIAGRAMS_ROOT, "*.mmd")

    html_content = rf"""<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Dokumentasi &amp; SOP Dinamis — Laravel Context, IR &amp; Mermaid Preview</title>
  <style>
    :root {{
      --bg: #0b1120;
      --panel: #111827;
      --panel-2: #1e293b;
      --card: #0f172a;
      --border: #263449;
      --text: #e2e8f0;
      --muted: #94a3b8;
      --accent: #38bdf8;
      --ok: #22c55e;
      --radius: 12px;
    }}
    * {{ box-sizing: border-box; }}
    body {{
      margin: 0;
      font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: var(--text);
      line-height: 1.65;
    }}
    .container {{
      max-width: 1060px;
      margin: 0 auto;
      padding: 28px 24px 64px;
    }}
    .hero {{
      background: linear-gradient(135deg, rgba(56, 189, 248, 0.12), rgba(34, 197, 94, 0.06));
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 22px 24px;
      margin-bottom: 24px;
    }}
    .hero h1 {{ margin: 0 0 8px; font-size: 22px; }}
    .hero p {{ margin: 0; color: var(--muted); font-size: 14px; }}
    .stats-grid {{
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
      gap: 12px;
      margin-bottom: 28px;
    }}
    .stat-box {{
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 14px 16px;
    }}
    .stat-label {{ font-size: 12px; color: var(--muted); }}
    .stat-val {{ font-size: 22px; font-weight: 700; color: var(--accent); margin-top: 2px; }}
    section {{ margin-bottom: 34px; }}
    section > h2 {{
      font-size: 18px;
      margin: 0 0 14px;
      padding-bottom: 8px;
      border-bottom: 1px solid var(--border);
    }}
    .folder-grid {{
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(310px, 1fr));
      gap: 14px;
    }}
    .folder-card {{
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 14px 16px;
    }}
    .folder-card-head {{
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 10px;
    }}
    .folder-path-sub {{ font-size: 12px; color: var(--muted); margin-top: 2px; }}
    .count-pill {{
      font-size: 11.5px;
      font-weight: 700;
      padding: 3px 9px;
      border-radius: 999px;
      background: rgba(56, 189, 248, 0.14);
      color: var(--accent);
      border: 1px solid rgba(56, 189, 248, 0.3);
      white-space: nowrap;
    }}
    .folder-meta {{ font-size: 12.5px; color: var(--muted); margin-bottom: 8px; }}
    .file-preview-list {{
      margin: 0;
      padding-left: 18px;
      font-size: 12.5px;
      max-height: 170px;
      overflow-y: auto;
    }}
    .file-preview-list li {{ margin-bottom: 3px; }}
    .muted-note {{ font-size: 11.5px; color: var(--muted); margin: 8px 0 0; }}
    code {{
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      font-size: 12px;
      background: rgba(148, 163, 184, 0.14);
      color: #7dd3fc;
      padding: 1px 6px;
      border-radius: 5px;
    }}
    pre {{
      background: #070c16;
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 14px;
      overflow-x: auto;
      font-size: 12.5px;
    }}
    .sop-card {{
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 16px 18px;
      margin-bottom: 14px;
    }}
    .sop-card h3 {{ margin: 0 0 8px; font-size: 15px; color: var(--accent); }}
  </style>
</head>
<body>
  <div class="container">
    <div class="hero">
      <h1>Dokumentasi &amp; SOP Sistem (Dinamis per Struktur Laravel)</h1>
      <p>Bagian isi folder dan ringkasan artefak di-generate otomatis dari kondisi aktual direktori Laravel dan folder <code>mcp/output/</code>.</p>
    </div>

    <div class="stats-grid">
      <div class="stat-box">
        <div class="stat-label">Total File PHP Terdeteksi</div>
        <div class="stat-val">{total_laravel_files}</div>
      </div>
      <div class="stat-box">
        <div class="stat-label">Context YAML</div>
        <div class="stat-val">{total_context}</div>
      </div>
      <div class="stat-box">
        <div class="stat-label">Diagram IR YAML</div>
        <div class="stat-val">{total_ir}</div>
      </div>
      <div class="stat-box">
        <div class="stat-label">Diagram Mermaid (.mmd)</div>
        <div class="stat-val">{total_mmd}</div>
      </div>
    </div>

    <section>
      <h2>1. Isi Folder Laravel Terkini (Dinamis)</h2>
      <div class="folder-grid">
        {dynamic_cards_html}
      </div>
    </section>

    <section>
      <h2>2. SOP Operasional</h2>
      <div class="sop-card">
        <h3>SOP-A: Refresh Seluruh Konteks, IR, Diagram &amp; Dokumentasi HTML</h3>
        <pre><code>python context_tools\controller_context.py
python context_tools\model_context.py
python context_tools\policy_context.py
python context_tools\middleware_context.py
python context_tools\resource_context.py
python context_tools\migration_context.py

python diagram_tools\controller_ir.py
python diagram_tools\model_ir.py
python diagram_tools\policy_ir.py
python diagram_tools\middleware_ir.py
python diagram_tools\resource_ir.py
python diagram_tools\migration_ir.py
python diagram_tools\global_ir.py
python diagram_tools\mermaid_renderer.py

python docs_generator.py</code></pre>
      </div>
      <div class="sop-card">
        <h3>SOP-B: Menjalankan Preview Diagram Vektor</h3>
        <pre><code>uvicorn preview_app.app:app --reload --port 8001</code></pre>
      </div>
    </section>
  </div>
</body>
</html>
"""
    OUT_HTML.write_text(html_content, encoding="utf-8")
    return OUT_HTML


def main() -> None:
    out = generate_html()
    print(f"Dokumentasi HTML dinamis diperbarui: {out}")


if __name__ == "__main__":
    main()