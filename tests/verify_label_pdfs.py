from __future__ import annotations

import sys
from pathlib import Path

import pdfplumber

MM_PER_POINT = 25.4 / 72
root = Path(sys.argv[1] if len(sys.argv) > 1 else 'tmp/pdfs/label-designer')
expected = {
    'a4-standard.pdf': (40, '3,50'),
    'herlitz-083230.pdf': (24, '3,50'),
    'herma-4464-2x2.pdf': (96, 'Äpfel'),
    'herma-4464-3x2.pdf': (144, '3,50'),
}

image_expected = {
    'direct-download.pdf': (210, 297),
}

for name, (minimum_words, required_text) in expected.items():
    path = root / name
    assert path.is_file() and path.stat().st_size > 1000, f'{name}: PDF missing'
    with pdfplumber.open(path) as document:
        assert len(document.pages) == 1, f'{name}: expected one page'
        page = document.pages[0]
        width = float(page.width) * MM_PER_POINT
        height = float(page.height) * MM_PER_POINT
        assert abs(width - 210) <= 0.25, f'{name}: wrong width {width}'
        assert abs(height - 297) <= 0.25, f'{name}: wrong height {height}'
        text = page.extract_text() or ''
        assert required_text in text, f'{name}: required glyphs/text missing'
        words = page.extract_words()
        assert len(words) >= minimum_words, f'{name}: too few rendered text objects ({len(words)})'
        assert min(float(word['x0']) for word in words) >= -0.25, f'{name}: content clipped on left'
        assert max(float(word['x1']) for word in words) <= float(page.width) + 0.25, f'{name}: content clipped on right'
        assert min(float(word['top']) for word in words) >= -0.25, f'{name}: content clipped on top'
        assert max(float(word['bottom']) for word in words) <= float(page.height) + 0.25, f'{name}: content clipped on bottom'

for name, (expected_width, expected_height) in image_expected.items():
    path = root / name
    assert path.is_file() and path.stat().st_size > 1000, f'{name}: PDF missing'
    with pdfplumber.open(path) as document:
        assert len(document.pages) == 1, f'{name}: expected one page'
        page = document.pages[0]
        width = float(page.width) * MM_PER_POINT
        height = float(page.height) * MM_PER_POINT
        assert abs(width - expected_width) <= 0.25, f'{name}: wrong width {width}'
        assert abs(height - expected_height) <= 0.25, f'{name}: wrong height {height}'
        assert len(page.images) == 1, f'{name}: expected one rendered page image'

print('PASS PDF page sizes, glyphs and content bounds')
