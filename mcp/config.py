import os
from pathlib import Path
from dotenv import load_dotenv

BASE_DIR = Path(__file__).resolve().parent
load_dotenv(BASE_DIR / ".env")

APP_ENV: str = os.getenv("APP_ENV", "local")
API_BASE_URL: str = os.getenv("API_BASE_URL", "http://localhost")
LOG_LEVEL: str = os.getenv("LOG_LEVEL", "INFO")
