from __future__ import annotations

import re
from pathlib import Path

MCP_ROOT = Path(__file__).resolve().parents[1]
PROJECT_ROOT = MCP_ROOT.parent


def find_matching_brace(text: str, open_pos: int) -> int:
    depth = 0
    in_single = in_double = escape = False
    for i in range(open_pos, len(text)):
        ch = text[i]
        if escape:
            escape = False
        elif ch == "\\":
            escape = True
        elif in_single:
            if ch == "'":
                in_single = False
        elif in_double:
            if ch == '"':
                in_double = False
        else:
            if ch == "'":
                in_single = True
            elif ch == '"':
                in_double = True
            elif ch == "{":
                depth += 1
            elif ch == "}":
                depth -= 1
                if depth == 0:
                    return i
    return len(text) - 1


def find_statement_end(text: str, start_pos: int) -> int:
    p_d = b_d = k_d = 0
    in_single = in_double = escape = False
    for i in range(start_pos, len(text)):
        ch = text[i]
        if escape:
            escape = False
        elif ch == "\\":
            escape = True
        elif in_single:
            if ch == "'":
                in_single = False
        elif in_double:
            if ch == '"':
                in_double = False
        else:
            if ch == "'":
                in_single = True
            elif ch == '"':
                in_double = True
            elif ch == "(":
                p_d += 1
            elif ch == ")":
                p_d = max(0, p_d - 1)
            elif ch == "{":
                b_d += 1
            elif ch == "}":
                b_d = max(0, b_d - 1)
            elif ch == "[":
                k_d += 1
            elif ch == "]":
                k_d = max(0, k_d - 1)
            elif ch == ";" and p_d == 0 and b_d == 0 and k_d == 0:
                return i
    return len(text) - 1


def snake_case(name: str) -> str:
    s1 = re.sub(r"(.)([A-Z][a-z]+)", r"\1_\2", name)
    return re.sub(r"([a-z0-9])([A-Z])", r"\1_\2", s1).lower()


def extract_class_body(content: str, class_start: int) -> str:
    body_full = content[class_start:]
    open_cls = body_full.find("{")
    if open_cls == -1:
        return ""
    return body_full[open_cls + 1 : find_matching_brace(body_full, open_cls)]