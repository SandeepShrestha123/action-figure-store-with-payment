from pathlib import Path
from PIL import Image, ImageDraw, ImageFont
import math


ROOT = Path(r"C:\xamp\htdocs\actionfig_store")
OUT0 = ROOT / "ActionFigure_Store_DFD_Level_0.png"
OUT1 = ROOT / "ActionFigure_Store_DFD_Level_1.png"
OUT2 = ROOT / "ActionFigure_Store_DFD_Level_2.png"
OUT_COMBINED = ROOT / "ActionFigure_Store_DFD_Level_0_to_2.png"


def load_font(size, bold=False):
    candidates = [
        r"C:\Windows\Fonts\arialbd.ttf" if bold else r"C:\Windows\Fonts\arial.ttf",
        r"C:\Windows\Fonts\timesbd.ttf" if bold else r"C:\Windows\Fonts\times.ttf",
    ]
    for path in candidates:
        if Path(path).exists():
            return ImageFont.truetype(path, size)
    return ImageFont.load_default()


FONT = load_font(18)
SMALL = load_font(14)
BOLD = load_font(18, True)
TITLE = load_font(30, True)


def center_text(draw, box, text, font=FONT, fill="black"):
    x1, y1, x2, y2 = box
    lines = text.split("\n")
    heights = []
    widths = []
    for line in lines:
        bbox = draw.textbbox((0, 0), line, font=font)
        widths.append(bbox[2] - bbox[0])
        heights.append(bbox[3] - bbox[1])
    total_h = sum(heights) + 5 * (len(lines) - 1)
    y = y1 + (y2 - y1 - total_h) / 2
    for line, w, h in zip(lines, widths, heights):
        draw.text((x1 + (x2 - x1 - w) / 2, y), line, font=font, fill=fill)
        y += h + 5


def arrow(draw, start, end, label="", label_pos=0.5, label_offset=(0, -24)):
    draw.line((start, end), fill="white", width=2)
    dx = end[0] - start[0]
    dy = end[1] - start[1]
    angle = math.atan2(dy, dx)
    size = 12
    points = [
        end,
        (end[0] - size * math.cos(angle - math.pi / 6), end[1] - size * math.sin(angle - math.pi / 6)),
        (end[0] - size * math.cos(angle + math.pi / 6), end[1] - size * math.sin(angle + math.pi / 6)),
    ]
    draw.polygon(points, fill="white")
    if label:
        lx = start[0] + dx * label_pos + label_offset[0]
        ly = start[1] + dy * label_pos + label_offset[1]
        bbox = draw.textbbox((0, 0), label, font=SMALL)
        pad = 3
        draw.rectangle((lx - pad, ly - pad, lx + bbox[2] - bbox[0] + pad, ly + bbox[3] - bbox[1] + pad), fill="black")
        draw.text((lx, ly), label, font=SMALL, fill="white")


def external(draw, box, label):
    draw.rectangle(box, fill="white", outline="white", width=2)
    center_text(draw, box, label, BOLD)


def process(draw, box, number, label):
    x1, y1, x2, y2 = box
    draw.rounded_rectangle(box, radius=10, fill="white", outline="white", width=2)
    split = x1 + 48
    draw.line((split, y1, split, y2), fill="black", width=2)
    center_text(draw, (x1, y1, split, y1 + 35), number, SMALL)
    center_text(draw, (split, y1, x2, y2), label, BOLD)


def data_store(draw, box, code, label):
    x1, y1, x2, y2 = box
    draw.rectangle(box, fill="white", outline="white", width=2)
    split = x1 + 45
    draw.line((split, y1, split, y2), fill="black", width=2)
    center_text(draw, (x1, y1, split, y2), code, BOLD)
    center_text(draw, (split, y1, x2, y2), label, FONT)


def title(draw, text):
    draw.text((50, 35), text, font=TITLE, fill="white")


def level_0():
    img = Image.new("RGB", (1400, 850), "black")
    d = ImageDraw.Draw(img)
    title(d, "DFD Level 0 - Context Diagram")
    external(d, (95, 350, 245, 410), "Customer")
    external(d, (1160, 350, 1310, 410), "Admin")
    process(d, (520, 285, 880, 475), "0", "Action Figure\nStore System")
    arrow(d, (245, 350), (520, 350), "Browse / cart / order", 0.22)
    arrow(d, (520, 420), (245, 420), "Product and order status", 0.35)
    arrow(d, (1160, 350), (880, 350), "Product management", 0.18)
    arrow(d, (880, 420), (1160, 420), "Reports / order info", 0.45)
    img.save(OUT0)
    return img


def level_1():
    img = Image.new("RGB", (1400, 1050), "black")
    d = ImageDraw.Draw(img)
    title(d, "DFD Level 1 - Main Processes")
    external(d, (65, 120, 225, 690), "Customer")
    external(d, (1150, 720, 1325, 830), "Admin")

    process(d, (390, 130, 700, 200), "1.0", "Manage Account")
    process(d, (390, 285, 700, 355), "2.0", "Browse Products")
    process(d, (390, 440, 700, 510), "3.0", "Manage Cart")
    process(d, (390, 595, 700, 665), "4.0", "Place Order")
    process(d, (700, 750, 1010, 820), "5.0", "Manage Products")

    data_store(d, (870, 140, 1120, 190), "D1", "User Database")
    data_store(d, (870, 295, 1120, 345), "D2", "Product Database")
    data_store(d, (870, 450, 1120, 500), "D3", "Cart Database")
    data_store(d, (870, 605, 1120, 655), "D4", "Order Database")
    data_store(d, (390, 760, 640, 810), "D2", "Product Database")

    arrow(d, (225, 150), (390, 150), "login", 0.34)
    arrow(d, (390, 185), (225, 185), "account status", 0.42, (0, 10))
    arrow(d, (700, 165), (870, 165), "user data", 0.35)

    arrow(d, (225, 305), (390, 305), "search", 0.34)
    arrow(d, (390, 340), (225, 340), "product list", 0.42, (0, 10))
    arrow(d, (700, 320), (870, 320), "products", 0.35)

    arrow(d, (225, 460), (390, 460), "cart item", 0.34)
    arrow(d, (390, 495), (225, 495), "cart status", 0.42, (0, 10))
    arrow(d, (700, 475), (870, 475), "cart data", 0.35)

    arrow(d, (225, 615), (390, 615), "checkout", 0.34)
    arrow(d, (390, 650), (225, 650), "order receipt", 0.42, (0, 10))
    arrow(d, (700, 630), (870, 630), "order data", 0.35)

    arrow(d, (1150, 775), (1010, 775), "product update", 0.45, (-35, -34))
    arrow(d, (700, 785), (640, 785), "catalog data", 0.5, (-45, -34))
    arrow(d, (1120, 630), (1150, 745), "orders", 0.35)
    img.save(OUT1)
    return img


def level_2():
    img = Image.new("RGB", (1400, 1200), "black")
    d = ImageDraw.Draw(img)
    title(d, "DFD Level 2 - Place Order Process")
    external(d, (70, 155, 225, 815), "Customer")

    process(d, (410, 165, 740, 235), "4.1", "Verify Login")
    process(d, (410, 355, 740, 425), "4.2", "Validate Cart")
    process(d, (410, 545, 740, 615), "4.3", "Calculate Total")
    process(d, (410, 735, 740, 805), "4.4", "Save Order")

    data_store(d, (930, 175, 1185, 225), "D1", "User Database")
    data_store(d, (930, 365, 1185, 415), "D3", "Cart Database")
    data_store(d, (930, 555, 1185, 605), "D2", "Product Database")
    data_store(d, (930, 745, 1185, 795), "D4", "Order Database")

    arrow(d, (225, 185), (410, 185), "checkout", 0.34)
    arrow(d, (740, 200), (930, 200), "user id", 0.38)
    arrow(d, (930, 218), (740, 218), "login status", 0.42, (0, 10))

    arrow(d, (225, 375), (410, 375), "cart request", 0.34)
    arrow(d, (410, 408), (225, 408), "cart ok/error", 0.42, (0, 10))
    arrow(d, (740, 390), (930, 390), "fetch cart", 0.38)
    arrow(d, (930, 408), (740, 408), "cart items", 0.42, (0, 10))

    arrow(d, (410, 580), (225, 580), "summary", 0.42, (0, 10))
    arrow(d, (740, 580), (930, 580), "price check", 0.38)
    arrow(d, (930, 598), (740, 598), "price data", 0.42, (0, 10))

    arrow(d, (225, 755), (410, 755), "confirm", 0.34)
    arrow(d, (740, 770), (930, 770), "new order", 0.38)
    arrow(d, (930, 788), (740, 788), "status", 0.42, (0, 10))
    arrow(d, (410, 790), (225, 790), "receipt", 0.42, (0, 10))
    img.save(OUT2)
    return img


def combined(images):
    width = 1400
    gap = 40
    total_h = sum(im.height for im in images) + gap * (len(images) - 1)
    out = Image.new("RGB", (width, total_h), "black")
    y = 0
    for im in images:
        out.paste(im, (0, y))
        y += im.height + gap
    out.save(OUT_COMBINED)


def main():
    imgs = [level_0(), level_1(), level_2()]
    combined(imgs)
    print(OUT0)
    print(OUT1)
    print(OUT2)
    print(OUT_COMBINED)


if __name__ == "__main__":
    main()
