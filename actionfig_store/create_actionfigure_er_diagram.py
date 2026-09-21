from pathlib import Path
from PIL import Image, ImageDraw, ImageFont


OUT = Path(r"C:\xamp\htdocs\actionfig_store\ActionFigure_Store_ER_Diagram.png")


def load_font(size, bold=False):
    candidates = [
        r"C:\Windows\Fonts\timesbd.ttf" if bold else r"C:\Windows\Fonts\times.ttf",
        r"C:\Windows\Fonts\arialbd.ttf" if bold else r"C:\Windows\Fonts\arial.ttf",
    ]
    for path in candidates:
        if Path(path).exists():
            return ImageFont.truetype(path, size)
    return ImageFont.load_default()


def text_center(draw, box, text, font, fill="black"):
    x1, y1, x2, y2 = box
    bbox = draw.textbbox((0, 0), text, font=font)
    w = bbox[2] - bbox[0]
    h = bbox[3] - bbox[1]
    draw.text((x1 + (x2 - x1 - w) / 2, y1 + (y2 - y1 - h) / 2), text, font=font, fill=fill)


def rect(draw, box, label, font):
    draw.rectangle(box, outline="black", width=2)
    text_center(draw, box, label, font)


def oval(draw, box, label, font, underline=False):
    draw.ellipse(box, outline="black", width=2)
    text_center(draw, box, label, font)
    if underline:
        bbox = draw.textbbox((0, 0), label, font=font)
        tw = bbox[2] - bbox[0]
        x1, y1, x2, y2 = box
        cx = x1 + (x2 - x1) / 2
        y = y1 + (y2 - y1) / 2 + 10
        draw.line((cx - tw / 2, y, cx + tw / 2, y), fill="black", width=1)


def diamond(draw, cx, cy, w, h, label, font):
    pts = [(cx, cy - h / 2), (cx + w / 2, cy), (cx, cy + h / 2), (cx - w / 2, cy)]
    draw.polygon(pts, outline="black", fill="white")
    draw.line(pts + [pts[0]], fill="black", width=2)
    text_center(draw, (cx - w / 2, cy - h / 2, cx + w / 2, cy + h / 2), label, font)


def line(draw, p1, p2, label=None, font=None):
    draw.line((p1, p2), fill="black", width=2)
    if label and font:
        mx = (p1[0] + p2[0]) / 2
        my = (p1[1] + p2[1]) / 2
        text_center(draw, (mx - 22, my - 13, mx + 22, my + 13), label, font)


def main():
    img = Image.new("RGB", (1400, 1000), "white")
    draw = ImageDraw.Draw(img)
    title_font = load_font(34, True)
    entity_font = load_font(20)
    attr_font = load_font(17)
    rel_font = load_font(18)
    small_font = load_font(15)

    draw.text((55, 35), "ER- Diagram:", font=title_font, fill="black")

    # Entity boxes
    entities = {
        "Admin": (80, 185, 230, 245),
        "Product": (1040, 185, 1200, 245),
        "User": (120, 590, 270, 650),
        "Cart": (560, 590, 710, 650),
        "Order": (1000, 590, 1150, 650),
    }
    for label, box in entities.items():
        rect(draw, box, label, entity_font)

    # Admin attributes
    oval(draw, (30, 95, 150, 145), "admin_id", attr_font, underline=True)
    oval(draw, (160, 95, 310, 145), "admin_name", attr_font)
    line(draw, (115, 145), (130, 185))
    line(draw, (230, 145), (180, 185))

    # User attributes
    oval(draw, (25, 500, 145, 550), "user_id", attr_font, underline=True)
    oval(draw, (155, 500, 295, 550), "full_name", attr_font)
    oval(draw, (300, 500, 430, 550), "email", attr_font)
    line(draw, (85, 550), (155, 590))
    line(draw, (225, 550), (195, 590))
    line(draw, (365, 550), (245, 590))

    # Product attributes
    oval(draw, (965, 95, 1100, 145), "product_id", attr_font, underline=True)
    oval(draw, (1110, 95, 1240, 145), "name", attr_font)
    oval(draw, (1245, 160, 1360, 210), "price", attr_font)
    oval(draw, (1235, 245, 1360, 295), "category", attr_font)
    line(draw, (1035, 145), (1080, 185))
    line(draw, (1175, 145), (1150, 185))
    line(draw, (1245, 185), (1200, 210))
    line(draw, (1235, 270), (1200, 235))

    # Cart attributes
    oval(draw, (470, 505, 590, 555), "cart_id", attr_font, underline=True)
    oval(draw, (690, 505, 820, 555), "quantity", attr_font)
    line(draw, (545, 555), (590, 590))
    line(draw, (735, 555), (680, 590))

    # Order attributes
    oval(draw, (875, 505, 1005, 555), "order_id", attr_font, underline=True)
    oval(draw, (1145, 505, 1295, 555), "total_price", attr_font)
    oval(draw, (1060, 695, 1190, 745), "status", attr_font)
    line(draw, (965, 555), (1025, 590))
    line(draw, (1190, 555), (1130, 590))
    line(draw, (1100, 695), (1095, 650))

    # Relationships
    diamond(draw, 635, 215, 120, 70, "manages", rel_font)
    line(draw, (230, 215), (575, 215), "1", small_font)
    line(draw, (695, 215), (1040, 215), "M", small_font)

    diamond(draw, 415, 620, 90, 65, "has", rel_font)
    line(draw, (270, 620), (370, 620), "1", small_font)
    line(draw, (460, 620), (560, 620), "M", small_font)

    diamond(draw, 835, 455, 125, 70, "contains", rel_font)
    line(draw, (690, 590), (785, 490), "M", small_font)
    line(draw, (885, 420), (1040, 240), "M", small_font)

    diamond(draw, 625, 800, 95, 65, "places", rel_font)
    line(draw, (230, 650), (585, 775), "1", small_font)
    line(draw, (665, 775), (1030, 650), "M", small_font)

    diamond(draw, 1085, 405, 120, 65, "includes", rel_font)
    line(draw, (1120, 245), (1095, 372), "1", small_font)
    line(draw, (1085, 438), (1080, 590), "M", small_font)

    caption_font = load_font(20)
    caption = "Figure 3 ER diagram for Action Figure Store"
    bbox = draw.textbbox((0, 0), caption, font=caption_font)
    draw.text(((1400 - (bbox[2] - bbox[0])) / 2, 925), caption, font=caption_font, fill="#2F5597")

    img.save(OUT)
    print(OUT)


if __name__ == "__main__":
    main()
