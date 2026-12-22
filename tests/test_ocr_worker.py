"""Focused tests for the local OCR worker."""

import io
from types import SimpleNamespace
from urllib.error import HTTPError

from PIL import Image

import ocr_worker


def test_given_rotation_when_recognizing_then_tesseract_receives_rotated_image(monkeypatch):
    source = Image.new("RGB", (2, 1))
    source.putpixel((0, 0), (255, 0, 0))
    source.putpixel((1, 0), (0, 0, 255))
    image_bytes = io.BytesIO()
    source.save(image_bytes, format="PNG")

    def fake_run(command, **kwargs):
        with Image.open(command[1]) as image:
            assert image.size == (1, 2)
            assert image.getpixel((0, 0)) == (255, 0, 0)
            assert image.getpixel((0, 1)) == (0, 0, 255)
        return SimpleNamespace(stdout=b"Book title\n")

    monkeypatch.setattr(ocr_worker.subprocess, "run", fake_run)

    assert ocr_worker.recognize(image_bytes.getvalue(), 90, "tesseract", "deu") == "Book title"


def test_given_no_recognized_text_when_processing_then_empty_result_is_saved(monkeypatch):
    calls = []

    def fake_request(url, token, action, params=None, payload=None):
        calls.append((action, payload))
        if action == "pending":
            return b'{"images":[{"id":7,"rotation":90}]}'
        if action == "image":
            return b"image"
        return b'{"success":true}'

    monkeypatch.setattr(ocr_worker, "request_api", fake_request)
    monkeypatch.setattr(ocr_worker, "recognize", lambda *args: "")

    assert ocr_worker.process_pending("https://example.test/ocr.php", "token", "tesseract", "deu")
    assert calls[-1] == ("result", {"id": 7, "rotation": 90, "text": ""})


def test_given_stale_result_when_processing_then_failure_is_reported(monkeypatch):
    def fake_request(url, token, action, params=None, payload=None):
        if action == "pending":
            return b'{"images":[{"id":7,"rotation":90}]}'
        if action == "image":
            return b"image"
        raise HTTPError(url, 409, "Conflict", None, None)

    monkeypatch.setattr(ocr_worker, "request_api", fake_request)
    monkeypatch.setattr(ocr_worker, "recognize", lambda *args: "title")

    assert not ocr_worker.process_pending("https://example.test/ocr.php", "token", "tesseract", "deu")
