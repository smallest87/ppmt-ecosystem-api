from mcp.server.mcpserver import MCPServer
from config import APP_ENV, LOG_LEVEL

mcp = MCPServer("ppmt-ecosystem")


@mcp.tool()
def ping() -> dict[str, str]:
    """Cek status dasar server MCP sebelum integrasi AI."""
    return {
        "status": "ok",
        "env": APP_ENV,
        "log_level": LOG_LEVEL,
    }


if __name__ == "__main__":
    mcp.run()
