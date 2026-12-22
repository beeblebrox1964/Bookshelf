#!/usr/bin/env python3
# /// script
# requires-python = ">=3.11"
# dependencies = ["pillow>=10.0"]
# ///
"""Recognize pending shelf images on this computer and upload their text.

Run with ``uv run ocr_worker.py --url https://example.com/bookshelf/api/ocr.php``.
Set BOOKSHELF_OCR_TOKEN in the environment before starting the worker.
"""

import argparse
import io
import json
import logging
import os
from pathlib import Path
import subprocess
import sys
import tempfile
import time
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode, urlsplit
from urllib.request import HTTPRedirectHandler, Request, build_opener

from PIL import Image, ImageOps

LOGGER = logging.getLogger(__name__)
MAX_IMAGE_BYTES = 10 * 1024 * 1024
MAX_RESPONSE_BYTES = 1024 * 1024


class NoRedirect(HTTPRedirectHandler):
    """Prevent worker credentials from being forwarded to another endpoint."""

    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def request_api(
    url: str, token: str, action: str, params: dict | None = None, payload: dict | None = None
) -> bytes:
    """Call the OCR endpoint without following redirects."""
    query = {"action": action}
    if params:
        query.update(params)
    headers = {"X-OCR-Token": token}
    body = None
    if payload is not None:
        body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
        headers["Content-Type"] = "application/json"
    request = Request(url + "?" + urlencode(query), data=body, headers=headers)
    limit = MAX_IMAGE_BYTES if action == "image" else MAX_RESPONSE_BYTES
    with build_opener(NoRedirect()).open(request, timeout=30) as response:
        content = response.read(limit + 1)
    if len(content) > limit:
        raise ValueError(f"{action} response exceeds the size limit")
    return content


def recognize(image_bytes: bytes, rotation: int, executable: str, languages: str) -> str:
    """Apply the saved rotation and run Tesseract on a temporary image."""
    with Image.open(io.BytesIO(image_bytes)) as source:
        image = ImageOps.exif_transpose(source).convert("RGBA")
        image = image.rotate(-rotation, expand=True)
        background = Image.new("RGBA", image.size, "white")
        background.alpha_composite(image)
        with tempfile.TemporaryDirectory(prefix="bookshelf-ocr-") as directory:
            path = Path(directory) / "image.png"
            background.convert("RGB").save(path)
            try:
                result = subprocess.run(
                    [executable, str(path), "stdout", "-l", languages, "--psm", "11"],
                    capture_output=True,
                    check=True,
                    timeout=120,
                )
            except subprocess.CalledProcessError as error:
                detail = error.stderr.decode("utf-8", errors="replace").strip()
                raise RuntimeError(f"Tesseract failed: {detail}") from error
    return result.stdout.decode("utf-8").strip()


def process_pending(url: str, token: str, executable: str, languages: str) -> bool:
    """Process each image pending at the beginning of this pass."""
    response = json.loads(request_api(url, token, "pending"))
    if not isinstance(response, dict) or not isinstance(response.get("images"), list):
        raise ValueError("Invalid pending image list")
    images = response["images"]
    LOGGER.info("%d pending image(s)", len(images))
    success = True
    for image in images:
        if not isinstance(image, dict) or "id" not in image or "rotation" not in image:
            raise ValueError("Invalid image in server response")
        image_id = image["id"]
        rotation = image["rotation"]
        if (type(image_id) is not int or image_id <= 0 or type(rotation) is not int or
                rotation not in (0, 90, 180, 270)):
            raise ValueError("Invalid image ID or rotation in server response")
        try:
            image_bytes = request_api(url, token, "image", {"id": image_id})
            text = recognize(image_bytes, rotation, executable, languages)
            request_api(url, token, "result", payload={"id": image_id, "rotation": rotation, "text": text})
            LOGGER.info("Image %s: OCR saved", image_id)
        except (HTTPError, URLError, OSError, ValueError, RuntimeError,
                subprocess.SubprocessError, Image.DecompressionBombError) as error:
            LOGGER.error("Image %s: OCR failed: %s", image_id, error)
            success = False
    return success


def create_parser() -> argparse.ArgumentParser:
    """Create the worker command-line parser."""
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--url", required=True, help="HTTPS URL of api/ocr.php")
    parser.add_argument("--tesseract", default="tesseract", help="Tesseract executable or full path")
    parser.add_argument("--languages", default="deu+eng", help="Installed Tesseract language codes")
    parser.add_argument("--watch", action="store_true", help="Continue checking for new images")
    parser.add_argument("--interval", type=float, default=60, help="Seconds between checks in watch mode")
    return parser


def main() -> int:
    """Validate configuration and run the worker."""
    logging.basicConfig(level=logging.INFO, format="%(levelname)s: %(message)s")
    parser = create_parser()
    args = parser.parse_args()
    parsed_url = urlsplit(args.url)
    if (parsed_url.scheme != "https" or not parsed_url.hostname or parsed_url.username or
            parsed_url.password or parsed_url.query or parsed_url.fragment):
        parser.error("--url must be an HTTPS URL without credentials, query, or fragment")
    if args.interval <= 0:
        parser.error("--interval must be greater than zero")
    token = os.environ.get("BOOKSHELF_OCR_TOKEN", "")
    if len(token) < 32:
        parser.error("BOOKSHELF_OCR_TOKEN must contain at least 32 characters")

    try:
        while True:
            try:
                success = process_pending(args.url, token, args.tesseract, args.languages)
            except (HTTPError, URLError, OSError, ValueError, KeyError) as error:
                LOGGER.error("Worker request failed: %s", error)
                success = False
            if not args.watch:
                return 0 if success else 1
            time.sleep(args.interval)
    except KeyboardInterrupt:
        LOGGER.info("Worker stopped")
        return 130


if __name__ == "__main__":
    sys.exit(main())
