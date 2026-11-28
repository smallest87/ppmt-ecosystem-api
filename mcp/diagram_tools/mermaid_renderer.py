from __future__ import annotations

import argparse
import re
import sys
from pathlib import Path
from typing import Any, Callable

MCP_ROOT = Path(__file__).resolve().parents[1]
if str(MCP_ROOT) not in sys.path:
    sys.path.insert(0, str(MCP_ROOT))

from shared.php_ast import snake_case  # noqa: E402
from shared.yaml_io import load_yaml_file  # noqa: E402

DEFAULT_DIAGRAMS_DIR = MCP_ROOT / "output" / "diagrams"


def _san(text: str) -> str:
    return text.replace('"', "'").replace("[", "(").replace("]", ")")


def _mm_safe(text: str) -> str:
    s = re.sub(r"""["'()\[\]{}]""", "", text)
    s = s.replace("/", " / ").strip()
    s = " ".join(s.split())
    return s or "item"


def _safe_id(prefix: str, name: str) -> str:
    clean = re.sub(r"[^A-Za-z0-9_]", "_", name)
    return f"{prefix}_{clean or 'item'}"


def _erd_col_type(laravel_type: str) -> str:
    t = laravel_type.lower()
    if "bool" in t:
        return "boolean"
    if "int" in t or t in {"id"}:
        return "int"
    if any(k in t for k in ("decimal", "float", "double")):
        return "float"
    if "json" in t:
        return "json"
    if any(k in t for k in ("date", "timestamp")):
        return "datetime"
    return "string"


def _infer_kind(ir: dict[str, Any], ir_file: Path) -> str:
    if ir.get("kind"):
        return str(ir["kind"])
    if "tables" in ir and "operations" not in ir:
        return "migration"
    if "controller" in ir:
        return "controller"
    if "model" in ir:
        return "model"
    if "policy" in ir:
        return "policy"
    if "middleware" in ir:
        return "middleware"
    if "resource" in ir:
        return "resource"
    if "api" in ir_file.name.lower():
        return "route_api"
    return "route_web"


def _render_route_flowchart(ir: dict[str, Any]) -> str:
    routes: list[dict[str, Any]] = ir.get("routes", [])
    domain: dict[str, Any] = ir.get("domain", {})
    base_ns = ["root", "pengaturan", "pengurus", "komunitas", "berita"]
    ordered_ns: list[str] = []
    grouped: dict[str, list[tuple[str, dict[str, Any]]]] = {}
    uri_to_id: dict[str, str] = {}

    for idx, r in enumerate(routes, start=1):
        nid = f"R{idx}"
        uri = str(r.get("uri", "/"))
        uri_to_id[uri] = nid
        ns = str(r.get("group") or ([s for s in uri.split("/") if s][:1] or ["root"])[0])
        if ns not in base_ns and not r.get("group") and ns not in {"public_auth", "sanctum_base"}:
            ns = "root"
        grouped.setdefault(ns, []).append((nid, r))
        if ns not in ordered_ns:
            ordered_ns.append(ns)

    lines = ["flowchart LR"]
    for ns in ordered_ns:
        title = f"/{ns}" if ns not in {"root", "public_auth", "sanctum_base"} else ns
        safe_ns = re.sub(r"[^A-Za-z0-9_]", "_", ns)
        lines.append(f'  subgraph {safe_ns}["Routes: {_san(title)}"]')
        for nid, r in grouped[ns]:
            parts = [f"{r.get('method', 'GET')} {r.get('uri', '/')}"]
            if r.get("action"):
                parts.append(str(r["action"]))
            elif r.get("view"):
                parts.append(f"view:{r['view']}")
            elif r.get("redirects_to"):
                parts.append(f"redirect:{r['redirects_to']}")
            elif r.get("handler"):
                parts.append(str(r["handler"]))
            if r.get("name"):
                parts.append(f"@{r['name']}")
            if r.get("middleware"):
                parts.append("mw:" + ",".join(str(m) for m in r["middleware"]))
            lines.append(f'    {nid}["{_san(" | ".join(parts))}"]')
        lines.append("  end")

    models = domain.get("models", [])
    controllers = domain.get("controllers", [])
    relations = domain.get("relations", {})
    payloads = domain.get("payloads", {})
    views = domain.get("views", [])
    if any([models, controllers, relations, payloads, views]):
        lines.append('  subgraph dom["Domain, Handlers & Views"]')
        for m in models:
            lines.append(f'    ENT_{m}[("Entity: {_san(m)}")]')
        for c in controllers:
            lines.append(f'    CTRL_{c}["Controller: {_san(c)}"]')
        for rel_path in relations:
            lines.append(f'    REL_{rel_path.replace(".", "_")}["Relation: {_san(rel_path)}"]')
        for p_name, keys in payloads.items():
            lines.append(f'    PAY_{p_name}[("{_san(p_name)} ({len(keys)} fields)")]')
        for v in views:
            lines.append(f'    VW_{v.replace(".", "_").replace("-", "_")}[/"View: {_san(v)}"/]')
        lines.append("  end")

    seen: set[tuple[str, str, str]] = set()
    for idx, r in enumerate(routes, start=1):
        nid = f"R{idx}"
        if r.get("redirects_to") and r["redirects_to"] in uri_to_id:
            edge = (nid, uri_to_id[r["redirects_to"]], "redirect")
            if edge not in seen:
                seen.add(edge)
                lines.append(f'  {edge[0]} -->|"{edge[2]}"| {edge[1]}')
        if r.get("action"):
            ctrl = str(r["action"]).split("@", 1)[0]
            edge = (nid, f"CTRL_{ctrl}", "dispatches")
            if edge not in seen:
                seen.add(edge)
                lines.append(f'  {edge[0]} -->|"{edge[2]}"| {edge[1]}')
        if r.get("view"):
            vid = "VW_" + str(r["view"]).replace(".", "_").replace("-", "_")
            edge = (nid, vid, "renders")
            if edge not in seen:
                seen.add(edge)
                lines.append(f'  {edge[0]} -->|"{edge[2]}"| {edge[1]}')
    return "\n".join(lines) + "\n"


def _render_route_sequence(ir: dict[str, Any]) -> str:
    lines = [
        "sequenceDiagram",
        "  autonumber",
        "  actor Client as Client / Consumer",
        "  participant Router as Laravel Router",
        "  participant Handler as Controller / Domain",
        "  participant Output as View / JSON Response",
    ]
    static_count = 0
    for r in ir.get("routes", []):
        method, uri = r.get("method", "GET"), r.get("uri", "/")
        if r.get("redirects_to"):
            lines.append(f"  Client->>Router: {method} {uri}")
            lines.append(f"  Router-->>Client: Redirect -> {r['redirects_to']}")
        elif r.get("action") or r.get("middleware") or r.get("queries"):
            lines.append(f"  Client->>Router: {method} {uri}")
            if r.get("middleware"):
                lines.append(f"  Router->>Router: Middleware [{', '.join(str(m) for m in r['middleware'])}]")
            if r.get("action"):
                lines.append(f"  Router->>Handler: {r['action']}")
            lines.append("  Handler-->>Client: Response")
        else:
            static_count += 1
    if static_count:
        lines.append(f"  Client->>Router: GET static/group routes ({static_count} routes)")
        lines.append("  Router-->>Client: Response")
    return "\n".join(lines) + "\n"


def _render_route_mindmap(ir: dict[str, Any]) -> str:
    src_name = str(ir.get("source", "routes_php")).replace(".", "_")
    groups: dict[str, list[dict[str, Any]]] = {}
    for r in ir.get("routes", []):
        ns = str(r.get("group") or "root")
        groups.setdefault(ns, []).append(r)
    lines = ["mindmap", f"  root(({src_name}))"]
    for ns, rlist in groups.items():
        lines.append(f"    {_mm_safe(ns)}")
        for r in rlist:
            uri = "home" if r.get("uri") == "/" else _mm_safe(str(r.get("uri", "/")))
            lines.append(f"      {uri}")
            handler_lbl = str(r.get("action") or r.get("view") or r.get("handler") or r.get("method", "GET"))
            lines.append(f"        ({_mm_safe(handler_lbl)})")
    return "\n".join(lines) + "\n"


def _render_node_edge_flowchart(
    ir: dict[str, Any],
    root_id: str,
    root_label: str,
    groups_cfg: list[tuple[str, str, str]],
) -> str:
    nodes = ir.get("nodes", [])
    edges = ir.get("edges", [])
    lines = ["flowchart LR", f'  {root_id}["{_san(root_label)}"]']
    for g_id, g_title, n_type in groups_cfg:
        matched = [n for n in nodes if n.get("type") == n_type]
        if matched:
            lines.append(f'  subgraph {g_id}["{_san(g_title)}"]')
            for n in matched:
                lbl = _san(str(n.get("label", n["id"])))
                if n_type in {"guard", "check"}:
                    lines.append(f'    {n["id"]}{{{{"{lbl}?"}}}}')
                elif n_type in {"model", "related_model"}:
                    lines.append(f'    {n["id"]}[("{lbl}")]')
                else:
                    lines.append(f'    {n["id"]}["{lbl}"]')
            lines.append("  end")
    seen: set[tuple[str, str, str]] = set()
    for e in edges:
        src, dst, lbl = str(e.get("from", "")), str(e.get("to", "")), _san(str(e.get("label", "")))
        if src and dst and (src, dst, lbl) not in seen:
            seen.add((src, dst, lbl))
            lines.append(f'  {src} -->|"{lbl}"| {dst}')
    return "\n".join(lines) + "\n"


def _render_model_erd(ir: dict[str, Any]) -> str:
    model_name = str(ir.get("model") or "Model")
    fields = list(dict.fromkeys([*(ir.get("fillable") or []), *(ir.get("casts") or {}).keys()]))
    lines = ["erDiagram", f"  {model_name} {{"]
    for f in (fields[:18] or ["id"]):
        lines.append(f"    string {_san(str(f))}")
    lines.append("  }")
    for rel in ir.get("relations", []):
        target = str(rel.get("target") or "Related")
        lines.append(f"  {target} {{\n    string id\n  }}")
        rel_lbl = _san(str(rel.get("name") or rel.get("type") or "rel"))
        lines.append(f'  {model_name} }}o--o{{ {target} : "{rel_lbl}"')
    return "\n".join(lines) + "\n"


def _render_resource_erd(ir: dict[str, Any]) -> str:
    res_name = str(ir.get("resource") or "Resource")
    fields = ir.get("fields") or []
    lines = ["erDiagram", f"  {res_name} {{"]
    for f in (fields[:20] or ["id"]):
        lines.append(f"    string {_san(str(f))}")
    lines.append("  }")
    for nr in ir.get("nested_resources") or []:
        lines.append(f"  {nr} {{\n    string item\n  }}")
        lines.append(f'  {res_name} ||--o{{ {nr} : "embeds"')
    return "\n".join(lines) + "\n"


def _render_migration_erd(ir: dict[str, Any]) -> str:
    tables: list[dict[str, Any]] = ir.get("tables", [])
    lines: list[str] = ["erDiagram"]
    defined_entities: set[str] = set()
    rel_lines: list[str] = []

    for tbl_item in tables:
        tbl_name = re.sub(r"[^A-Za-z0-9_]", "_", str(tbl_item.get("table") or "table"))
        cols = tbl_item.get("columns", [])
        if tbl_name not in defined_entities:
            defined_entities.add(tbl_name)
            lines.append(f"  {tbl_name} {{")
            expanded_cols: list[tuple[str, str]] = []
            for c in cols:
                cname = str(c.get("name") or "col")
                ctype = _erd_col_type(str(c.get("type") or "string"))
                for sub in cname.split(","):
                    sub_clean = re.sub(r"[^A-Za-z0-9_]", "_", sub.strip())
                    if sub_clean:
                        expanded_cols.append((ctype, sub_clean))
            for ctype, cname in (expanded_cols[:20] or [("string", "id")]):
                lines.append(f"    {ctype} {cname}")
            lines.append("  }")

        for fk in tbl_item.get("foreign_keys", []):
            ref_tbl = fk.get("references_table")
            if ref_tbl:
                ref_clean = re.sub(r"[^A-Za-z0-9_]", "_", str(ref_tbl))
                if ref_clean not in defined_entities:
                    defined_entities.add(ref_clean)
                    lines.append(f"  {ref_clean} {{\n    string id\n  }}")
                lbl = _san(f"{fk.get('column', 'fk')} -> {fk.get('references_column', 'id')}")
                rel_lines.append(f'  {tbl_name} }}o--|| {ref_clean} : "{lbl}"')

    if rel_lines:
        lines.append("")
        lines.extend(rel_lines)
    return "\n".join(lines) + "\n"


def _render_migration_flowchart(ir: dict[str, Any]) -> str:
    tables: list[dict[str, Any]] = ir.get("tables", [])
    edges: list[dict[str, Any]] = ir.get("edges", [])
    lines: list[str] = ["flowchart LR"]

    for tbl_item in tables:
        tbl = str(tbl_item.get("table") or "table")
        op = str(tbl_item.get("op") or "schema")
        col_count = len(tbl_item.get("columns", []))
        nid = f"TBL_{re.sub(r'[^A-Za-z0-9_]', '_', tbl)}"
        lines.append(f'  {nid}[("{_san(tbl)} | {_san(op)} ({col_count} cols)")]')

    seen: set[tuple[str, str, str]] = set()
    for e in edges:
        src = str(e.get("from", ""))
        dst = str(e.get("to", ""))
        lbl = _san(str(e.get("label", "fk")))
        if not dst.startswith("TBL_"):
            dst = f"TBL_{re.sub(r'[^A-Za-z0-9_]', '_', dst)}"
        if src and dst and (src, dst, lbl) not in seen:
            seen.add((src, dst, lbl))
            lines.append(f'  {src} -->|"{lbl}"| {dst}')

    return "\n".join(lines) + "\n"


def _render_migration_mindmap(ir: dict[str, Any]) -> str:
    root_lbl = _mm_safe(str(ir.get("source") or "migration"))
    tables: list[dict[str, Any]] = ir.get("tables", [])
    lines: list[str] = ["mindmap", f"  root(({root_lbl}))"]

    for t in tables:
        t_header = f"{t.get('table')} [{t.get('op')}]"
        lines.append(f"    {_mm_safe(t_header)}")
        cols = t.get("columns", [])
        if cols:
            lines.append("      columns")
            for c in cols[:15]:
                col_desc = f"{c.get('name')}: {c.get('type')}"
                lines.append(f"        ({_mm_safe(col_desc)})")
        fks = t.get("foreign_keys", [])
        if fks:
            lines.append("      foreign_keys")
            for fk in fks:
                fk_desc = f"{fk.get('column')} -> {fk.get('references_table')}"
                lines.append(f"        ({_mm_safe(fk_desc)})")

    return "\n".join(lines) + "\n"


def _render_global_flowchart(ir: dict[str, Any]) -> str:
    lines: list[str] = ["flowchart LR"]
    seen_nodes: set[str] = set()
    seen_edges: set[tuple[str, str, str]] = set()

    def add_node(nid: str, stmt: str) -> None:
        if nid not in seen_nodes:
            seen_nodes.add(nid)
            lines.append(f"  {stmt}")

    def add_edge(src: str, dst: str, lbl: str) -> None:
        key = (src, dst, lbl)
        if src and dst and key not in seen_edges:
            seen_edges.add(key)
            lines.append(f'  {src} -->|"{_san(lbl)}"| {dst}')

    ctrl_lines: list[str] = []
    for c in ir.get("controllers", []):
        cname = str(c.get("class") or c.get("src") or "Controller")
        nid = _safe_id("CTRL", cname)
        if nid not in seen_nodes:
            seen_nodes.add(nid)
            ctrl_lines.append(f'    {nid}["{_san(cname)}"]')
    if ctrl_lines:
        lines.append('  subgraph grp_ctrl["Controllers"]')
        lines.extend(ctrl_lines)
        lines.append("  end")

    mdl_lines: list[str] = []
    for m in ir.get("models", []):
        mname = str(m.get("class") or m.get("src") or "Model")
        nid = _safe_id("MDL", mname)
        if nid not in seen_nodes:
            seen_nodes.add(nid)
            mdl_lines.append(f'    {nid}[("{_san(mname)}")]')
    if mdl_lines:
        lines.append('  subgraph grp_mdl["Models"]')
        lines.extend(mdl_lines)
        lines.append("  end")

    guard_lines: list[str] = []
    for p in ir.get("policies", []):
        pname = str(p.get("class") or p.get("src") or "Policy")
        nid = _safe_id("POL", pname)
        if nid not in seen_nodes:
            seen_nodes.add(nid)
            guard_lines.append(f'    {nid}{{{{"{_san(pname)}"}}}}')
    for mw in ir.get("middlewares", []):
        mwname = str(mw.get("class") or mw.get("src") or "Middleware")
        nid = _safe_id("MW", mwname)
        if nid not in seen_nodes:
            seen_nodes.add(nid)
            guard_lines.append(f'    {nid}{{{{"{_san(mwname)}"}}}}')
    if guard_lines:
        lines.append('  subgraph grp_grd["Policies & Middleware"]')
        lines.extend(guard_lines)
        lines.append("  end")

    tbl_lines: list[str] = []
    for mig in ir.get("migrations", []):
        for op in mig.get("operations", []):
            tbl = str(op.get("table") or "")
            if not tbl:
                continue
            nid = _safe_id("TBL", tbl)
            if nid not in seen_nodes:
                seen_nodes.add(nid)
                tbl_lines.append(f'    {nid}[("{_san(tbl)}")]')
    if tbl_lines:
        lines.append('  subgraph grp_tbl["Database Tables (Migrations)"]')
        lines.extend(tbl_lines)
        lines.append("  end")

    for c in ir.get("controllers", []):
        c_nid = _safe_id("CTRL", str(c.get("class") or c.get("src") or "Controller"))
        for touched in c.get("models_touched", []):
            m_nid = _safe_id("MDL", str(touched))
            if m_nid in seen_nodes:
                add_edge(c_nid, m_nid, "touches")

    for m in ir.get("models", []):
        src_nid = _safe_id("MDL", str(m.get("class") or m.get("src") or "Model"))
        for rel in m.get("relations", []):
            target = str(rel.get("target") or "")
            if target and target != "MorphParent":
                dst_nid = _safe_id("MDL", target)
                add_node(dst_nid, f'  {dst_nid}[("{_san(target)}")]')
                add_edge(src_nid, dst_nid, str(rel.get("type") or "rel"))

    for p in ir.get("policies", []):
        p_nid = _safe_id("POL", str(p.get("class") or p.get("src") or "Policy"))
        for tm in p.get("target_models", []):
            m_nid = _safe_id("MDL", str(tm))
            if m_nid in seen_nodes:
                add_edge(p_nid, m_nid, "governs")

    for mig in ir.get("migrations", []):
        for op in mig.get("operations", []):
            src_tbl = str(op.get("table") or "")
            if not src_tbl:
                continue
            src_nid = _safe_id("TBL", src_tbl)
            for fk in op.get("foreign_keys", []):
                ref_tbl = str(fk.get("references_table") or "")
                if ref_tbl:
                    dst_nid = _safe_id("TBL", ref_tbl)
                    add_node(dst_nid, f'  {dst_nid}[("{_san(ref_tbl)}")]')
                    add_edge(src_nid, dst_nid, f"fk:{fk.get('column', 'id')}")

    return "\n".join(lines) + "\n"


def _render_global_erd(ir: dict[str, Any]) -> str:
    lines: list[str] = ["erDiagram"]
    entities: dict[str, list[str]] = {}
    rels: list[str] = []
    seen_rels: set[str] = set()

    def ensure_entity(name: str, attrs: list[str] | None = None) -> str:
        ent = re.sub(r"[^A-Za-z0-9_]", "_", name) or "Entity"
        if ent not in entities:
            entities[ent] = []
        for a in attrs or []:
            ac = re.sub(r"[^A-Za-z0-9_]", "_", str(a))
            if ac and ac not in entities[ent] and len(entities[ent]) < 14:
                entities[ent].append(ac)
        return ent

    for m in ir.get("models", []):
        attrs = [*(m.get("fillable") or []), *(m.get("casts") or {}).keys()]
        src_ent = ensure_entity(str(m.get("class") or "Model"), attrs)
        for rel in m.get("relations", []):
            target = str(rel.get("target") or "")
            if not target or target == "MorphParent":
                continue
            dst_ent = ensure_entity(target)
            r_lbl = _san(str(rel.get("name") or rel.get("type") or "rel"))
            stmt = f'  {src_ent} }}o--o{{ {dst_ent} : "{r_lbl}"'
            if stmt not in seen_rels:
                seen_rels.add(stmt)
                rels.append(stmt)

    for mig in ir.get("migrations", []):
        for op in mig.get("operations", []):
            tbl = str(op.get("table") or "")
            if not tbl:
                continue
            col_names = [
                sub.strip()
                for c in op.get("columns", [])
                for sub in str(c.get("name") or "").split(",")
                if sub.strip()
            ]
            src_ent = ensure_entity(tbl, col_names)
            for fk in op.get("foreign_keys", []):
                ref_tbl = str(fk.get("references_table") or "")
                if ref_tbl:
                    dst_ent = ensure_entity(ref_tbl)
                    fk_lbl = _san(f"fk:{fk.get('column', 'id')}->{fk.get('references_column', 'id')}")
                    stmt = f'  {src_ent} }}o--|| {dst_ent} : "{fk_lbl}"'
                    if stmt not in seen_rels:
                        seen_rels.add(stmt)
                        rels.append(stmt)

    for ent, cols in sorted(entities.items()):
        lines.append(f"  {ent} {{")
        for c in (cols or ["id"]):
            lines.append(f"    string {c}")
        lines.append("  }")

    if rels:
        lines.append("")
        lines.extend(rels)

    return "\n".join(lines) + "\n"


def _render_global_mindmap(ir: dict[str, Any]) -> str:
    lines: list[str] = ["mindmap", "  root((Laravel System))"]
    sections = [
        ("Controllers", [str(c.get("class") or c.get("src")) for c in ir.get("controllers", [])]),
        ("Models", [str(m.get("class") or m.get("src")) for m in ir.get("models", [])]),
        ("Policies", [str(p.get("class") or p.get("src")) for p in ir.get("policies", [])]),
        ("Middlewares", [str(mw.get("class") or mw.get("src")) for mw in ir.get("middlewares", [])]),
        ("Resources", [str(r.get("class") or r.get("src")) for r in ir.get("resources", [])]),
        ("Tables", [str(op.get("table")) for mig in ir.get("migrations", []) for op in mig.get("operations", []) if op.get("table")]),
    ]
    for sec_title, items in sections:
        uniq = list(dict.fromkeys(x for x in items if x))
        if not uniq:
            continue
        lines.append(f"    {_mm_safe(sec_title)}")
        for name in uniq[:25]:
            lines.append(f"      ({_mm_safe(name)})")
    return "\n".join(lines) + "\n"


def _render_sequence_generic(ir: dict[str, Any], kind: str) -> str:
    actor = str(ir.get(kind) or kind.capitalize())
    items = ir.get("methods") or ir.get("abilities") or []
    lines = [
        "sequenceDiagram",
        "  autonumber",
        "  actor Caller as Caller",
        f"  participant Target as {actor}",
        "  participant Dep as Guard / Model / Repo",
    ]
    for item in items:
        name = item.get("name") or item.get("ability") or "action"
        lines.append(f"  Caller->>Target: {name}()")
        checks = item.get("guards") or item.get("checks") or []
        if checks:
            lines.append(f"  Target->>Dep: Check [{', '.join(str(c) for c in checks)}]")
        models = item.get("models") or []
        if models:
            lines.append(f"  Target->>Dep: Query/Mutate [{', '.join(str(m) for m in models)}]")
        lines.append("  Target-->>Caller: Response")
    return "\n".join(lines) + "\n"


def _render_mindmap_generic(ir: dict[str, Any], kind: str) -> str:
    root = _mm_safe(str(ir.get(kind) or ir.get("source") or kind))
    lines = ["mindmap", f"  root(({root}))"]
    for item in ir.get("methods") or ir.get("abilities") or []:
        title = _mm_safe(str(item.get("name") or item.get("ability") or "item"))
        lines.append(f"    {title}")
        for sub_k in ("guards", "checks", "models", "with", "fx"):
            vals = item.get(sub_k) or []
            if vals:
                lines.append(f"      {sub_k}")
                for v in vals:
                    lines.append(f"        ({_mm_safe(str(v))})")
    for f in (ir.get("fields") or [])[:15]:
        lines.append(f"    ({_mm_safe(str(f))})")
    return "\n".join(lines) + "\n"


def _generators_for_kind(
    kind: str,
    ir: dict[str, Any],
) -> dict[str, tuple[str, Callable[[dict[str, Any]], str]]]:
    if kind.startswith("route"):
        return {
            "flowchart": ("flowchart.mmd", _render_route_flowchart),
            "sequence": ("sequence.mmd", _render_route_sequence),
            "mindmap": ("mindmap.mmd", _render_route_mindmap),
        }
    if kind == "controller":
        c = str(ir.get("controller") or "Controller")
        return {
            "flowchart": (
                "flowchart.mmd",
                lambda d: _render_node_edge_flowchart(
                    d,
                    f"CTRL_{_san(c)}",
                    f"Controller: {c}",
                    [("grp_m", "Methods", "method"), ("grp_g", "Guards", "guard"), ("grp_d", "Models", "model")],
                ),
            ),
            "sequence": ("sequence.mmd", lambda d: _render_sequence_generic(d, "controller")),
            "mindmap": ("mindmap.mmd", lambda d: _render_mindmap_generic(d, "controller")),
        }
    if kind == "model":
        m = str(ir.get("model") or "Model")
        return {
            "erd": ("erd.mmd", _render_model_erd),
            "flowchart": (
                "flowchart.mmd",
                lambda d: _render_node_edge_flowchart(
                    d,
                    f"MDL_{_san(m)}",
                    f"Model: {m}",
                    [("grp_r", "Relations", "related_model")],
                ),
            ),
            "mindmap": ("mindmap.mmd", lambda d: _render_mindmap_generic(d, "model")),
        }
    if kind == "policy":
        p = str(ir.get("policy") or "Policy")
        return {
            "flowchart": (
                "flowchart.mmd",
                lambda d: _render_node_edge_flowchart(
                    d,
                    f"POL_{_san(p)}",
                    f"Policy: {p}",
                    [("grp_a", "Abilities", "ability"), ("grp_c", "Checks", "check"), ("grp_m", "Models", "model")],
                ),
            ),
            "sequence": ("sequence.mmd", lambda d: _render_sequence_generic(d, "policy")),
            "mindmap": ("mindmap.mmd", lambda d: _render_mindmap_generic(d, "policy")),
        }
    if kind == "middleware":
        mw = str(ir.get("middleware") or "Middleware")
        return {
            "flowchart": (
                "flowchart.mmd",
                lambda d: _render_node_edge_flowchart(
                    d,
                    f"MW_{_san(mw)}",
                    f"Middleware: {mw}",
                    [("grp_m", "Methods", "method"), ("grp_c", "Checks", "check"), ("grp_d", "Models", "model")],
                ),
            ),
            "sequence": ("sequence.mmd", lambda d: _render_sequence_generic(d, "middleware")),
            "mindmap": ("mindmap.mmd", lambda d: _render_mindmap_generic(d, "middleware")),
        }
    if kind == "migration":
        return {
            "erd": ("erd.mmd", _render_migration_erd),
            "flowchart": ("flowchart.mmd", _render_migration_flowchart),
            "mindmap": ("mindmap.mmd", _render_migration_mindmap),
        }
    if kind == "global":
        return {
            "flowchart": ("flowchart.mmd", _render_global_flowchart),
            "erd": ("erd.mmd", _render_global_erd),
            "mindmap": ("mindmap.mmd", _render_global_mindmap),
        }
    res = str(ir.get("resource") or "Resource")
    return {
        "flowchart": (
            "flowchart.mmd",
            lambda d: _render_node_edge_flowchart(
                d,
                f"RES_{_san(res)}",
                f"Resource: {res}",
                [("grp_r", "Relations", "relation"), ("grp_n", "Nested", "nested_resource")],
            ),
        ),
        "erd": ("erd.mmd", _render_resource_erd),
        "mindmap": ("mindmap.mmd", lambda d: _render_mindmap_generic(d, "resource")),
    }


def render_ir_file(
    ir_file: Path,
    out_dir: Path,
    diagram_type: str = "all",
    prefix: str | None = None,
) -> list[Path]:
    ir = load_yaml_file(ir_file)
    kind = _infer_kind(ir, ir_file)
    gens = _generators_for_kind(kind, ir)
    targets = list(gens.keys()) if diagram_type == "all" else [k for k in [diagram_type] if k in gens]

    out_dir.mkdir(parents=True, exist_ok=True)
    stem = ir_file.stem.replace("_diagram_ir", "")
    file_prefix = prefix if prefix is not None else f"{snake_case(stem)}_"

    written: list[Path] = []
    for key in targets:
        suffix, fn = gens[key]
        out_path = out_dir / f"{file_prefix}{suffix}"
        out_path.write_text(fn(ir), encoding="utf-8")
        written.append(out_path)
    return written


def main() -> None:
    parser = argparse.ArgumentParser(description="Renderer Mermaid terpadu untuk semua berkas *_diagram_ir.yaml")
    parser.add_argument("target", nargs="?", default=str(DEFAULT_DIAGRAMS_DIR))
    parser.add_argument("--type", "-t", default="all")
    parser.add_argument("--out-dir", "-o", default=None)
    parser.add_argument("--prefix", "-p", default=None)
    args = parser.parse_args()

    target_path = Path(args.target).resolve()
    if not target_path.exists():
        raise FileNotFoundError(f"Path IR tidak ditemukan: {target_path}")

    if target_path.is_file():
        out_dir = Path(args.out_dir).resolve() if args.out_dir else target_path.parent
        files = render_ir_file(target_path, out_dir, args.type, args.prefix)
        print(f"Tersimpan {len(files)} diagram dari {target_path.name} ke: {out_dir}")
        return

    out_root = Path(args.out_dir).resolve() if args.out_dir else target_path
    ir_files = sorted(target_path.rglob("*_diagram_ir.yaml"))
    total = 0
    for ir_file in ir_files:
        rel_parent = ir_file.parent.relative_to(target_path)
        total += len(render_ir_file(ir_file, out_root / rel_parent, args.type, args.prefix))
    print(f"Selesai merender {total} diagram dari {len(ir_files)} berkas IR ke: {out_root}")


if __name__ == "__main__":
    main()