from copy import deepcopy
from pathlib import Path
import shutil

from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_TAB_ALIGNMENT, WD_TAB_LEADER
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor
from PIL import Image, ImageDraw, ImageFont


ROOT = Path(r"C:\xamp\htdocs\actionfig_store")
SAMPLE = Path(r"C:\Users\asus\Downloads\Documentation Sample of SAD.docx")
OUT = ROOT / "ActionFigure_Store_SAD_Documentation_Final.docx"
ASSETS = ROOT / "generated_report_assets"


def set_cell_text(cell, text, bold=False, size=9):
    cell.text = ""
    p = cell.paragraphs[0]
    p.alignment = WD_ALIGN_PARAGRAPH.LEFT
    r = p.add_run(text)
    r.bold = bold
    r.font.name = "Times New Roman"
    r.font.size = Pt(size)


def shade_cell(cell, fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:fill"), fill)
    tc_pr.append(shd)


def set_borders(table, color="777777"):
    tbl = table._tbl
    tbl_pr = tbl.tblPr
    borders = tbl_pr.first_child_found_in("w:tblBorders")
    if borders is None:
        borders = OxmlElement("w:tblBorders")
        tbl_pr.append(borders)
    for edge in ("top", "left", "bottom", "right", "insideH", "insideV"):
        tag = "w:{}".format(edge)
        element = borders.find(qn(tag))
        if element is None:
            element = OxmlElement(tag)
            borders.append(element)
        element.set(qn("w:val"), "single")
        element.set(qn("w:sz"), "6")
        element.set(qn("w:space"), "0")
        element.set(qn("w:color"), color)


def clear_table_borders(table):
    tbl_pr = table._tbl.tblPr
    borders = tbl_pr.first_child_found_in("w:tblBorders")
    if borders is None:
        borders = OxmlElement("w:tblBorders")
        tbl_pr.append(borders)
    for edge in ("top", "left", "bottom", "right", "insideH", "insideV"):
        tag = "w:{}".format(edge)
        element = borders.find(qn(tag))
        if element is None:
            element = OxmlElement(tag)
            borders.append(element)
        element.set(qn("w:val"), "nil")


def set_table_width(table, width_twips):
    tbl_pr = table._tbl.tblPr
    tbl_w = tbl_pr.first_child_found_in("w:tblW")
    if tbl_w is None:
        tbl_w = OxmlElement("w:tblW")
        tbl_pr.append(tbl_w)
    tbl_w.set(qn("w:type"), "dxa")
    tbl_w.set(qn("w:w"), str(width_twips))


def add_page_number(paragraph):
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = paragraph.add_run()
    fld_begin = OxmlElement("w:fldChar")
    fld_begin.set(qn("w:fldCharType"), "begin")
    instr = OxmlElement("w:instrText")
    instr.set(qn("xml:space"), "preserve")
    instr.text = " PAGE "
    fld_sep = OxmlElement("w:fldChar")
    fld_sep.set(qn("w:fldCharType"), "separate")
    text = OxmlElement("w:t")
    text.text = "1"
    fld_end = OxmlElement("w:fldChar")
    fld_end.set(qn("w:fldCharType"), "end")
    run._r.extend([fld_begin, instr, fld_sep, text, fld_end])
    run.font.name = "Times New Roman"
    run.font.size = Pt(11)


def restart_page_numbering(section, start=0):
    sect_pr = section._sectPr
    pg_num = sect_pr.find(qn("w:pgNumType"))
    if pg_num is None:
        pg_num = OxmlElement("w:pgNumType")
        sect_pr.append(pg_num)
    pg_num.set(qn("w:start"), str(start))


def style_document(doc):
    for style_name in ("Normal",):
        style = doc.styles[style_name]
        style.font.name = "Times New Roman"
        style.font.size = Pt(12)
    for section in doc.sections:
        section.page_width = Inches(8.27)
        section.page_height = Inches(11.69)
        section.top_margin = Inches(0.9)
        section.bottom_margin = Inches(0.75)
        section.left_margin = Inches(1.0)
        section.right_margin = Inches(1.0)
    if doc.sections:
        doc.sections[0].different_first_page_header_footer = True
        doc.sections[0].footer.paragraphs[0].text = ""
    section = doc.sections[-1]
    section.different_first_page_header_footer = False
    section.footer.is_linked_to_previous = False
    restart_page_numbering(section, 1)
    footer = section.footer
    footer.paragraphs[0].text = ""
    add_page_number(footer.paragraphs[0])


def add_para(doc, text="", bold=False, italic=False, align=None, first_line=True, spacing_after=6):
    p = doc.add_paragraph()
    p.paragraph_format.line_spacing = 1.5
    p.paragraph_format.space_after = Pt(spacing_after)
    if first_line:
        p.paragraph_format.first_line_indent = Inches(0.25)
    if align is not None:
        p.alignment = align
    r = p.add_run(text)
    r.bold = bold
    r.italic = italic
    r.font.name = "Times New Roman"
    r.font.size = Pt(12)
    return p


def add_heading(doc, text, level=1):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(8 if level == 1 else 4)
    p.paragraph_format.space_after = Pt(4)
    p.paragraph_format.keep_with_next = True
    r = p.add_run(text)
    r.bold = True
    r.font.name = "Times New Roman"
    r.font.size = Pt(16 if level == 1 else 14)
    return p


def add_list(doc, items):
    for item in items:
        p = doc.add_paragraph(style=None)
        p.paragraph_format.left_indent = Inches(0.25)
        p.paragraph_format.first_line_indent = Inches(-0.15)
        p.paragraph_format.line_spacing = 1.5
        r = p.add_run("• " + item)
        r.font.name = "Times New Roman"
        r.font.size = Pt(12)


def add_front_title(doc, text):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(12)
    p.paragraph_format.space_after = Pt(18)
    r = p.add_run(text)
    r.bold = True
    r.font.name = "Times New Roman"
    r.font.size = Pt(16)
    return p


def add_toc_line(doc, title, page, indent=0):
    p = doc.add_paragraph()
    p.paragraph_format.left_indent = Inches(indent)
    p.paragraph_format.tab_stops.add_tab_stop(
        Inches(6.25),
        WD_TAB_ALIGNMENT.RIGHT,
        WD_TAB_LEADER.DOTS,
    )
    p.paragraph_format.space_after = Pt(2)
    r = p.add_run(f"{title}\t{page}")
    r.font.name = "Times New Roman"
    r.font.size = Pt(12)


def add_contents_heading(doc, text):
    p = doc.add_paragraph()
    p.paragraph_format.left_indent = Inches(0)
    p.paragraph_format.right_indent = Inches(0)
    p.paragraph_format.space_before = Pt(0)
    p.paragraph_format.space_after = Pt(2)
    r = p.add_run(text)
    r.font.name = "Times New Roman"
    r.font.size = Pt(10)
    r.font.color.rgb = RGBColor(0x05, 0x63, 0xC1)
    return p


def add_contents_entry(doc, number, title, page, indent=0, size=8.5, bold=True):
    p = doc.add_paragraph()
    p.paragraph_format.left_indent = Inches(indent)
    p.paragraph_format.right_indent = Inches(0)
    p.paragraph_format.first_line_indent = Inches(0)
    p.paragraph_format.space_before = Pt(0)
    p.paragraph_format.space_after = Pt(1)
    p.paragraph_format.line_spacing = 1
    p.paragraph_format.tab_stops.add_tab_stop(
        Inches(6.2 - indent),
        WD_TAB_ALIGNMENT.RIGHT,
        WD_TAB_LEADER.DOTS,
    )
    prefix = f"{number}.\t" if number else ""
    r = p.add_run(f"{prefix}{title}\t{page}")
    r.font.name = "Times New Roman"
    r.font.size = Pt(size)
    r.bold = bold
    return p


def font(size=24, bold=False):
    candidates = [
        r"C:\Windows\Fonts\times.ttf",
        r"C:\Windows\Fonts\arial.ttf",
        r"C:\Windows\Fonts\calibri.ttf",
    ]
    for c in candidates:
        if Path(c).exists():
            return ImageFont.truetype(c, size=size)
    return ImageFont.load_default()


def draw_round_rect(draw, xy, fill, outline="#333333", width=2, radius=18):
    draw.rounded_rectangle(xy, radius=radius, fill=fill, outline=outline, width=width)


def center_text(draw, xy, text, fnt, fill="#111111", max_width=None):
    x1, y1, x2, y2 = xy
    words = text.split()
    lines = []
    line = ""
    if max_width:
        for word in words:
            test = (line + " " + word).strip()
            if draw.textbbox((0, 0), test, font=fnt)[2] <= max_width or not line:
                line = test
            else:
                lines.append(line)
                line = word
        if line:
            lines.append(line)
    else:
        lines = [text]
    total_h = sum(draw.textbbox((0, 0), l, font=fnt)[3] - draw.textbbox((0, 0), l, font=fnt)[1] for l in lines) + (len(lines) - 1) * 5
    y = y1 + ((y2 - y1) - total_h) / 2
    for l in lines:
        bbox = draw.textbbox((0, 0), l, font=fnt)
        w = bbox[2] - bbox[0]
        draw.text((x1 + ((x2 - x1) - w) / 2, y), l, font=fnt, fill=fill)
        y += (bbox[3] - bbox[1]) + 5


def make_usecase(path):
    img = Image.new("RGB", (1400, 900), "white")
    d = ImageDraw.Draw(img)
    title = font(32, True)
    body = font(22)
    small = font(18)
    d.text((430, 25), "Use Case Diagram - Action Figure Store", font=title, fill="#1F4E79")
    draw_round_rect(d, (285, 95, 1115, 825), "#F8FBFF", "#6B8FB5", 3, 8)
    d.text((575, 110), "System Boundary", font=small, fill="#4C6680")
    usecases = [
        (510, 170, 760, 235, "Register / Login"),
        (510, 260, 760, 325, "Browse Products"),
        (510, 350, 760, 415, "View Details"),
        (510, 440, 760, 505, "Add to Cart"),
        (510, 530, 760, 595, "Place Order"),
        (820, 210, 1070, 275, "Manage Products"),
        (820, 330, 1070, 395, "View Orders"),
        (820, 450, 1070, 515, "Maintain Catalog"),
    ]
    for uc in usecases:
        d.ellipse(uc[:4], fill="#FFFFFF", outline="#2F75B5", width=3)
        center_text(d, uc[:4], uc[4], body, max_width=190)
    # actors
    for x, y, name in [(140, 355, "Customer"), (1240, 330, "Admin")]:
        d.ellipse((x - 22, y - 70, x + 22, y - 26), outline="#222222", width=3)
        d.line((x, y - 26, x, y + 55), fill="#222222", width=3)
        d.line((x - 48, y + 5, x + 48, y + 5), fill="#222222", width=3)
        d.line((x, y + 55, x - 45, y + 120), fill="#222222", width=3)
        d.line((x, y + 55, x + 45, y + 120), fill="#222222", width=3)
        center_text(d, (x - 95, y + 130, x + 95, y + 170), name, body)
    for target in [(510, 202), (510, 292), (510, 382), (510, 472), (510, 562)]:
        d.line((188, 430, target[0], target[1]), fill="#555555", width=2)
    for target in [(1070, 242), (1070, 362), (1070, 482), (760, 562)]:
        d.line((1190, 405, target[0], target[1]), fill="#555555", width=2)
    img.save(path)


def make_er(path):
    img = Image.new("RGB", (1500, 950), "white")
    d = ImageDraw.Draw(img)
    title = font(32, True)
    head = font(22, True)
    body = font(19)
    d.text((520, 25), "ER Diagram - Action Figure Store", font=title, fill="#1F4E79")
    tables = {
        "users": (90, 130, ["PK id", "full_name", "email", "password", "phone", "address", "city", "country", "created_at"]),
        "admins": (560, 130, ["PK id", "full_name", "email", "password", "created_at"]),
        "products": (1020, 130, ["PK id", "name", "category", "description", "price", "image", "created_at"]),
        "cart": (345, 560, ["PK id", "FK user_id", "FK product_id", "quantity", "added_at"]),
        "orders": (880, 560, ["PK id", "FK user_id", "FK product_id", "quantity", "total_price", "status", "ordered_at"]),
    }
    boxes = {}
    for name, (x, y, fields) in tables.items():
        w = 350
        h = 58 + len(fields) * 31
        boxes[name] = (x, y, x + w, y + h)
        d.rectangle((x, y, x + w, y + h), fill="#FFFFFF", outline="#444444", width=3)
        d.rectangle((x, y, x + w, y + 48), fill="#D9EAF7", outline="#444444", width=3)
        center_text(d, (x, y, x + w, y + 48), name.upper(), head)
        yy = y + 60
        for field in fields:
            d.text((x + 18, yy), field, font=body, fill="#111111")
            yy += 31
    def mid_right(box): return (box[2], (box[1] + box[3]) // 2)
    def mid_left(box): return (box[0], (box[1] + box[3]) // 2)
    for a, b, label in [
        ("users", "cart", "1 to many"),
        ("products", "cart", "1 to many"),
        ("users", "orders", "1 to many"),
        ("products", "orders", "1 to many"),
    ]:
        ax, ay = mid_right(boxes[a]) if a in ("users", "products") else mid_left(boxes[a])
        bx, by = mid_left(boxes[b]) if b in ("cart", "orders") else mid_right(boxes[b])
        d.line((ax, ay, bx, by), fill="#2F75B5", width=4)
        mx, my = (ax + bx) // 2, (ay + by) // 2
        d.rectangle((mx - 62, my - 17, mx + 62, my + 17), fill="white")
        center_text(d, (mx - 62, my - 17, mx + 62, my + 17), label, font(16), fill="#2F75B5")
    img.save(path)


def make_class(path):
    img = Image.new("RGB", (1500, 1000), "white")
    d = ImageDraw.Draw(img)
    title = font(32, True)
    head = font(22, True)
    body = font(18)
    d.text((520, 25), "Class Diagram - Action Figure Store", font=title, fill="#1F4E79")
    classes = {
        "User": (90, 130, ["id: int", "fullName: string", "email: string", "password: string", "phone: string", "address: string"], ["register()", "login()", "browseProducts()", "placeOrder()"]),
        "Admin": (570, 130, ["id: int", "fullName: string", "email: string", "password: string"], ["login()", "addProduct()", "editProduct()", "deleteProduct()"]),
        "Product": (1040, 130, ["id: int", "name: string", "category: string", "description: text", "price: decimal", "image: string"], ["create()", "update()", "delete()", "getDetails()"]),
        "CartItem": (340, 610, ["id: int", "userId: int", "productId: int", "quantity: int", "addedAt: datetime"], ["addToCart()", "removeFromCart()", "checkout()"]),
        "Order": (870, 610, ["id: int", "userId: int", "productId: int", "quantity: int", "totalPrice: decimal", "status: string"], ["place()", "viewOrders()", "updateStatus()"]),
    }
    boxes = {}
    for name, (x, y, attrs, methods) in classes.items():
        w = 370
        h = 62 + len(attrs) * 27 + 18 + len(methods) * 27
        boxes[name] = (x, y, x + w, y + h)
        d.rectangle((x, y, x + w, y + h), fill="#FFFFFF", outline="#444444", width=3)
        d.rectangle((x, y, x + w, y + 48), fill="#E2F0D9", outline="#444444", width=3)
        center_text(d, (x, y, x + w, y + 48), name, head)
        sep1 = y + 55 + len(attrs) * 27
        d.line((x, sep1, x + w, sep1), fill="#444444", width=2)
        yy = y + 58
        for a in attrs:
            d.text((x + 16, yy), "- " + a, font=body, fill="#111111")
            yy += 27
        yy = sep1 + 12
        for m in methods:
            d.text((x + 16, yy), "+ " + m, font=body, fill="#111111")
            yy += 27
    def connect(a, b, txt):
        ax = (boxes[a][0] + boxes[a][2]) // 2
        ay = boxes[a][3]
        bx = (boxes[b][0] + boxes[b][2]) // 2
        by = boxes[b][1]
        d.line((ax, ay, bx, by), fill="#2F75B5", width=4)
        mx, my = (ax + bx) // 2, (ay + by) // 2
        d.rectangle((mx - 55, my - 16, mx + 55, my + 16), fill="white")
        center_text(d, (mx - 55, my - 16, mx + 55, my + 16), txt, font(15), fill="#2F75B5")
    connect("User", "CartItem", "owns")
    connect("User", "Order", "places")
    connect("Product", "CartItem", "selected")
    connect("Product", "Order", "ordered")
    img.save(path)


def add_figure(doc, image_path, caption):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = p.add_run()
    run.add_picture(str(image_path), width=Inches(6.45))
    p.paragraph_format.keep_with_next = True
    cap = doc.add_paragraph()
    cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
    cap.paragraph_format.space_after = Pt(12)
    r = cap.add_run(caption)
    r.bold = True
    r.font.name = "Times New Roman"
    r.font.size = Pt(11)


def prepare_base():
    shutil.copy2(SAMPLE, OUT)
    doc = Document(str(OUT))
    body = doc.element.body
    # Keep the sample cover page elements and the final section properties only.
    sect_pr = body[-1]
    for child in list(body)[3:-1]:
        body.remove(child)
    body.remove(sect_pr)
    doc.add_section(WD_SECTION.NEW_PAGE)
    doc.save(str(OUT))
    return Document(str(OUT))


def main():
    ASSETS.mkdir(exist_ok=True)
    usecase = ASSETS / "usecase_diagram.png"
    er = ASSETS / "er_diagram.png"
    cls = ASSETS / "class_diagram.png"
    make_usecase(usecase)
    make_er(er)
    make_class(cls)

    doc = prepare_base()
    style_document(doc)

    add_front_title(doc, "Acknowledgement")
    add_para(doc, "I would like to express my sincere gratitude to my teachers, classmates, and project supervisors for their guidance and encouragement during the preparation of this Software Analysis and Design documentation. Their feedback helped in understanding the requirements, structure, and documentation standards needed for an organized system report.", first_line=True)
    add_para(doc, "I am also thankful to everyone who supported the development and testing of the Action Figure Store. The project helped me apply concepts of database design, user authentication, product management, cart processing, and order handling in a practical PHP and MySQL based web application.", first_line=True)
    doc.add_page_break()

    add_front_title(doc, "Abstract")
    add_para(doc, "The Action Figure Store is a web based e-commerce system developed to sell collectible action figures through a simple online platform. The system provides separate access for customers and administrators. Customers can register, login, browse available products, view product details, add items to the cart, place orders, and review order history. Administrators can login to a protected dashboard and manage product records including product name, category, price, description, and image.", first_line=True)
    add_para(doc, "This documentation presents the software analysis and design of the system. It describes the purpose, scope, background, user classes, operating environment, external interfaces, functional requirements, non-functional requirements, and design diagrams. The report includes only the Use Case Diagram, ER Diagram, and Class Diagram as the required visual models for understanding the system behavior, database structure, and object-oriented design.", first_line=True)
    doc.add_page_break()

    add_contents_heading(doc, "Contents")
    toc = [
        ("1", "Introduction", 1, 0),
        ("1.1", "Purpose", 1, 0.25),
        ("1.2", "Project Scope", 1, 0.25),
        ("1.3", "Document Convention", 2, 0.25),
        ("1.4", "Additional Information", 2, 0.25),
        ("2", "Background and Literature Review", 3, 0),
        ("2.1", "Background Study", 3, 0.25),
        ("2.2", "Literature Review", 3, 0.25),
        ("2.3", "Existing System", 3, 0.25),
        ("3", "Overall Description", 4, 0),
        ("3.1", "Product perspective", 4, 0.25),
        ("3.2", "Product Feature", 5, 0.25),
        ("3.3", "User Classes and Characteristics", 5, 0.25),
        ("3.4", "Operating Environment", 6, 0.25),
        ("3.5", "Design and Implementation Constraints", 6, 0.25),
        ("3.6", "Assumptions and Constraints", 6, 0.25),
        ("4", "External Interface Requirements", 7, 0),
        ("4.1", "User Interfaces", 7, 0.25),
        ("4.2", "Hardware Interfaces", 7, 0.25),
        ("4.3", "Software Interfaces", 8, 0.25),
        ("4.4", "Interaction between Hardware and Software", 8, 0.25),
        ("5", "Other Requirements", 9, 0),
        ("6", "Non Functional Requirements", 12, 0),
        ("6.1", "Performance Requirements", 12, 0.25),
        ("6.2", "Safety Requirements", 12, 0.25),
        ("6.3", "Security requirements", 13, 0.25),
        ("6.4", "Software Quality Attributes", 13, 0.25),
        ("7", "Conclusion", 14, 0),
        ("8", "Recommendations", 14, 0),
        ("9", "Future Scope", 15, 0),
    ]
    for number, title, page, indent in toc:
        add_contents_entry(doc, number, title, page, indent)
    add_para(doc, "", first_line=False, spacing_after=2)
    figures = [
        ("", "Figure 1 Use Case Diagram for Action Figure Store", 9, 0),
        ("", "Figure 2 ER Diagram for Action Figure Store", 10, 0),
        ("", "Figure 3 Class Diagram for Action Figure Store", 11, 0),
    ]
    for number, title, page, indent in figures:
        add_contents_entry(doc, number, title, page, indent, size=8.5, bold=False)
    doc.add_page_break()

    add_heading(doc, "1. Introduction")
    add_para(doc, "The Action Figure Store is an online shopping platform designed for users who want to browse and purchase collectible action figures. The system provides a simple store front where customers can explore products, check product details, add desired items to a cart, and place orders. It also provides an admin dashboard where the store administrator can add, update, and delete product information.")
    add_heading(doc, "1.1. Purpose", 2)
    add_para(doc, "The purpose of this project is to design and develop a web based store that manages action figure products and supports basic online ordering. It reduces manual store handling by keeping product, user, cart, and order data in a MySQL database and by providing role based access for customers and administrators.")
    add_heading(doc, "1.2. Project Scope", 2)
    add_para(doc, "The scope of the Action Figure Store includes customer registration, customer login, admin login, product browsing, product detail viewing, cart management, checkout, order placement, and admin product management. The system is suitable for a small to medium collectible store that needs a lightweight web application for showcasing and selling action figures.")
    add_heading(doc, "1.3. Document Convention", 2)
    add_para(doc, "This document follows a Software Analysis and Design report format. The main text uses Times New Roman, 12 pt font, with clear numbered headings and aligned page numbers in the footer. Diagrams are captioned and placed in the Other Requirements section.")
    add_heading(doc, "1.4. Additional Information", 2)
    add_para(doc, "The system is implemented using PHP for server side processing, MySQL for persistent data storage, HTML and CSS for the user interface, and session based authentication for access control. Product images are stored in the uploads/products directory and referenced from the database.")
    doc.add_page_break()

    add_heading(doc, "2. Background and Literature Review")
    add_heading(doc, "2.1. Background Study", 2)
    add_para(doc, "E-commerce platforms have become a common way for businesses to present products and receive orders. Collectible items such as action figures often require product images, categories, descriptions, and price information so that customers can make decisions before purchasing. A focused store system helps organize these product records and provides a direct path from browsing to ordering.")
    add_heading(doc, "2.2. Literature Review", 2)
    add_para(doc, "Online store systems generally include catalog management, authentication, cart handling, order records, and administrative control. A database driven approach improves consistency because products, users, carts, and orders can be connected through relational keys. Role based access also helps separate customer activities from administrative activities, improving security and maintainability.")
    add_heading(doc, "2.3. Existing System", 2)
    add_para(doc, "In a manual store or social media based selling process, product availability, customer details, and orders may be tracked through messages or spreadsheets. This can create duplication, missing records, and slow order handling. The proposed Action Figure Store improves this process by keeping all important store data in a centralized database and by allowing customers to interact with the store directly through the website.")
    doc.add_page_break()

    add_heading(doc, "3. Overall Description")
    add_para(doc, "The Action Figure Store is a browser based application with two major roles: customer and administrator. Customers interact with the public store and user dashboard, while administrators manage the product catalog through the admin dashboard.")
    add_heading(doc, "3.1. Product Perspective", 2)
    add_para(doc, "The system works as an independent online store. It uses a MySQL database named action_figure_store and includes tables for users, admins, products, cart, and orders. PHP scripts handle registration, login, logout, cart updates, checkout, order placement, and product management.")
    add_heading(doc, "3.2. Product Feature", 2)
    add_para(doc, "Customer Module:", bold=True, first_line=False)
    add_list(doc, ["Register and login to the system.", "Browse available action figures.", "View product details including category, description, price, and image.", "Add products to cart and remove cart items.", "Checkout cart items and place orders.", "View placed orders from the user dashboard."])
    add_para(doc, "Admin Module:", bold=True, first_line=False)
    add_list(doc, ["Login through the admin login page.", "View the admin dashboard.", "Add new product records with image uploads.", "Edit existing product records.", "Delete products from the catalog.", "Maintain the action figure product list."])
    add_heading(doc, "3.3. User Classes and Characteristics", 2)
    add_para(doc, "Customers are general users who want to view and buy action figures. They need simple navigation, readable product details, and a clear checkout flow. Administrators are store operators who maintain product information and need a protected dashboard for catalog management.")
    add_heading(doc, "3.4. Operating Environment", 2)
    add_para(doc, "The system runs in a local or hosted web server environment with PHP and MySQL support. The current project is suitable for XAMPP based deployment. Users access the application through modern web browsers on desktop or mobile devices.")
    add_heading(doc, "3.5. Design and Implementation Constraints", 2)
    add_list(doc, ["The application depends on PHP, MySQL, and a configured database connection.", "The product image upload feature requires write access to the uploads/products directory.", "The system currently uses session based role checking for customer and admin access.", "Network and server availability affect access to the web application."])
    add_heading(doc, "3.6. Assumptions and Constraints", 2)
    add_para(doc, "It is assumed that users have basic knowledge of using a web browser and that administrators understand product details before adding them to the catalog. It is also assumed that the server environment is properly configured and that database tables are imported before the application is used.")
    doc.add_page_break()

    add_heading(doc, "4. External Interface Requirements")
    add_heading(doc, "4.1. User Interfaces", 2)
    add_para(doc, "The user interface includes the public product listing page, product detail page, user dashboard, cart and order views, admin login page, and admin dashboard. The pages use HTML, CSS, and PHP rendered content to display product records, forms, status messages, and role specific actions.")
    add_heading(doc, "4.2. Hardware Interfaces", 2)
    add_para(doc, "The system does not require special hardware. Customers and administrators can use a desktop, laptop, tablet, or smartphone with a web browser. A keyboard, mouse, or touch input device is used for form entry and navigation. The server requires storage for database records and uploaded product images.")
    add_heading(doc, "4.3. Software Interfaces", 2)
    add_para(doc, "The software interfaces include PHP for application logic, MySQL for database storage, mysqli prepared statements for data access, browser sessions for authentication state, and the file system for storing uploaded product images. The database contains users, admins, products, cart, and orders tables.")
    add_heading(doc, "4.4. Interaction between Hardware and Software", 2)
    add_para(doc, "The browser sends requests to PHP pages and action scripts. PHP validates input, checks sessions, communicates with MySQL, and returns updated pages or redirects. Uploaded images are stored on the server file system, while their relative paths are stored in the products table.")
    doc.add_page_break()

    add_heading(doc, "5. Other Requirements")
    add_para(doc, "Use Case Diagram for Action Figure Store:", bold=True, first_line=False)
    add_figure(doc, usecase, "Figure 1 Use Case Diagram for Action Figure Store")
    add_para(doc, "ER Diagram for Action Figure Store:", bold=True, first_line=False)
    add_figure(doc, er, "Figure 2 ER Diagram for Action Figure Store")
    add_para(doc, "Class Diagram for Action Figure Store:", bold=True, first_line=False)
    add_figure(doc, cls, "Figure 3 Class Diagram for Action Figure Store")
    doc.add_page_break()

    add_heading(doc, "6. Non Functional Requirements")
    add_heading(doc, "6.1. Performance Requirements", 2)
    add_list(doc, ["Product listing and detail pages should load quickly under normal traffic.", "Database queries should use indexed primary and foreign keys for users, products, cart, and orders.", "Image files should be stored in an optimized size to reduce page load time.", "Cart and checkout actions should complete without noticeable delay for the user."])
    add_heading(doc, "6.2. Safety Requirements", 2)
    add_list(doc, ["The application should prevent unauthorized access to admin pages.", "Uploaded product images should be restricted to allowed image formats.", "Important database records should be backed up regularly.", "User sessions should be destroyed properly during logout."])
    add_heading(doc, "6.3. Security Requirements", 2)
    add_list(doc, ["Prepared statements should be used for database operations to reduce SQL injection risk.", "Customer and admin areas should be protected by role based session checks.", "Passwords should be stored using secure hashing in future versions.", "File uploads should be validated before saving to the server.", "Error messages should avoid exposing database or server details."])
    add_heading(doc, "6.4. Software Quality Attributes", 2)
    add_list(doc, ["Usability: The interface should be easy for customers and administrators to understand.", "Maintainability: PHP scripts should remain organized by responsibility.", "Reliability: Orders, cart items, and products should be stored consistently in the database.", "Availability: The store should remain accessible while the server and database are running.", "Scalability: The database design should allow more products and users to be added in the future."])

    add_heading(doc, "7. Conclusion")
    add_para(doc, "The Action Figure Store provides a practical e-commerce solution for displaying and selling collectible action figures. The system separates customer and administrator responsibilities, stores important information in a relational database, and supports the main workflow from product browsing to order placement.")
    add_heading(doc, "8. Recommendations")
    add_list(doc, ["Use password hashing for both customer and admin accounts.", "Add order status management for administrators.", "Improve validation and error handling across all forms.", "Add search and filtering by product category or price.", "Deploy the system with HTTPS when hosted online."])
    add_heading(doc, "9. Future Scope")
    add_para(doc, "Future versions of the Action Figure Store can include online payment integration, product search, wishlists, stock management, customer reviews, delivery tracking, and an admin reporting dashboard. These improvements would make the system more complete for real commercial use.")

    doc.save(str(OUT))
    print(OUT)


if __name__ == "__main__":
    main()
