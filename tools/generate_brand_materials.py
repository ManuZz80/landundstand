from pathlib import Path
from tempfile import TemporaryDirectory

import qrcode
from qrcode.constants import ERROR_CORRECT_H
from reportlab.graphics import renderPDF
from reportlab.lib.colors import HexColor, white
from reportlab.lib.pagesizes import A5, A6, landscape
from reportlab.lib.units import mm
from reportlab.pdfgen import canvas
from svglib.svglib import svg2rlg


ROOT = Path(__file__).resolve().parents[1]
OUTPUT = ROOT / "public" / "downloads" / "markenmaterial"
LOGO = ROOT / "public" / "assets" / "brand" / "logo-horizontal.svg"
TARGET = "https://www.landundstand.de/"
GREEN = HexColor("#173B2D")
PRIMARY = HexColor("#2E7D32")
MEADOW = HexColor("#7CB342")
YELLOW = HexColor("#FBC02D")
TERRA = HexColor("#D96F4A")
BEIGE = HexColor("#F8F5EB")


def qr_image(path: Path) -> None:
    qr = qrcode.QRCode(version=None, error_correction=ERROR_CORRECT_H, box_size=20, border=4)
    qr.add_data(TARGET)
    qr.make(fit=True)
    qr.make_image(fill_color="#173B2D", back_color="white").save(path, dpi=(600, 600))


def draw_logo(pdf: canvas.Canvas, x: float, y: float, width: float) -> float:
    drawing = svg2rlg(str(LOGO))
    scale = width / drawing.width
    pdf.saveState()
    pdf.translate(x, y)
    pdf.scale(scale, scale)
    renderPDF.draw(drawing, pdf, 0, 0)
    pdf.restoreState()
    return drawing.height * scale


def text(pdf: canvas.Canvas, value: str, x: float, y: float, size: float, bold: bool = False, color=GREEN) -> None:
    pdf.setFillColor(color)
    pdf.setFont("Helvetica-Bold" if bold else "Helvetica", size)
    pdf.drawCentredString(x, y, value)


def discovery_message(pdf: canvas.Canvas, x: float, y: float, size: float = 12) -> None:
    text(pdf, "Entdecke weitere Verkaufsstände", x, y, size, True)
    text(pdf, "in deiner Nähe!", x, y - size * 1.25, size, True)


def finish(pdf: canvas.Canvas, title: str) -> None:
    pdf.setTitle(title)
    pdf.setAuthor("Land & Stand")
    pdf.setSubject("Offizielles Land-&-Stand-Markenmaterial")
    pdf.showPage()
    pdf.save()


def sticker(path: Path, qr_path: Path) -> None:
    size = (100 * mm, 100 * mm)
    pdf = canvas.Canvas(str(path), pagesize=size)
    w, h = size
    pdf.setFillColor(BEIGE); pdf.circle(w / 2, h / 2, 47 * mm, fill=1, stroke=0)
    pdf.setStrokeColor(PRIMARY); pdf.setLineWidth(1.2 * mm); pdf.circle(w / 2, h / 2, 46 * mm, fill=0, stroke=1)
    draw_logo(pdf, 14 * mm, 66 * mm, 72 * mm)
    pdf.drawImage(str(qr_path), 33 * mm, 25 * mm, 34 * mm, 34 * mm, preserveAspectRatio=True, mask="auto")
    discovery_message(pdf, w / 2, 19 * mm, 9)
    text(pdf, "landundstand.de", w / 2, 8 * mm, 9, True, PRIMARY)
    finish(pdf, "Land & Stand - Aufklebervorlage")


def sign(path: Path, qr_path: Path, page_size, material_title: str) -> None:
    pdf = canvas.Canvas(str(path), pagesize=page_size)
    w, h = page_size
    pdf.setFillColor(BEIGE); pdf.rect(0, 0, w, h, fill=1, stroke=0)
    pdf.setFillColor(PRIMARY); pdf.rect(0, h - 8 * mm, w, 8 * mm, fill=1, stroke=0)
    draw_logo(pdf, 12 * mm, h - 42 * mm, min(78 * mm, w - 24 * mm))
    qr_size = min(48 * mm, h * .35)
    pdf.drawImage(str(qr_path), (w - qr_size) / 2, 25 * mm, qr_size, qr_size, preserveAspectRatio=True, mask="auto")
    discovery_message(pdf, w / 2, 20 * mm, min(12, w / mm * .09))
    text(pdf, "landundstand.de", w / 2, 6 * mm, 9, True, TERRA)
    finish(pdf, "Land & Stand - " + material_title)


def qr_card(path: Path, qr_path: Path) -> None:
    size = (85 * mm, 55 * mm)
    pdf = canvas.Canvas(str(path), pagesize=size)
    w, h = size
    pdf.setFillColor(BEIGE); pdf.rect(0, 0, w, h, fill=1, stroke=0)
    draw_logo(pdf, 5 * mm, 35 * mm, 49 * mm)
    pdf.drawImage(str(qr_path), 57 * mm, 11 * mm, 24 * mm, 24 * mm, preserveAspectRatio=True, mask="auto")
    pdf.setFillColor(YELLOW); pdf.circle(74 * mm, 44 * mm, 3.2 * mm, fill=1, stroke=0)
    pdf.setFillColor(GREEN); pdf.setFont("Helvetica-Bold", 10); pdf.drawString(5 * mm, 26 * mm, "Gutes vom Wegesrand")
    pdf.setFont("Helvetica-Bold", 7.2); pdf.drawString(5 * mm, 19 * mm, "Entdecke weitere Verkaufsstände")
    pdf.drawString(5 * mm, 14 * mm, "in deiner Nähe!")
    pdf.setFillColor(PRIMARY); pdf.setFont("Helvetica-Bold", 9); pdf.drawString(5 * mm, 7 * mm, "landundstand.de")
    finish(pdf, "Land & Stand - QR-Code-Karte")


def main() -> None:
    OUTPUT.mkdir(parents=True, exist_ok=True)
    temporary_root = ROOT / "tmp" / "pdfs"
    temporary_root.mkdir(parents=True, exist_ok=True)
    with TemporaryDirectory(prefix="landstand-pdf-", dir=temporary_root) as temporary:
        qr_path = Path(temporary) / "qr.png"
        qr_image(qr_path)
        sticker(OUTPUT / "land-und-stand-aufkleber.pdf", qr_path)
        sign(OUTPUT / "land-und-stand-hinweisschild.pdf", qr_path, landscape(A6), "Hinweisschild")
        sign(OUTPUT / "land-und-stand-aufsteller-a6.pdf", qr_path, A6, "Aufsteller A6")
        sign(OUTPUT / "land-und-stand-schild-a5.pdf", qr_path, A5, "Schild A5")
        sign(OUTPUT / "land-und-stand-flyer-a5.pdf", qr_path, A5, "Flyer A5")
        qr_card(OUTPUT / "land-und-stand-qr-karte.pdf", qr_path)
    print(f"CREATED={len(list(OUTPUT.glob('*.pdf')))}")


if __name__ == "__main__":
    main()
