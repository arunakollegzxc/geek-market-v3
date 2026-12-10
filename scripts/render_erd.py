"""Render database/ERD.png from actual migrated MySQL metadata (Pillow)."""
from pathlib import Path
import json
from PIL import Image, ImageDraw, ImageFont

root = Path(__file__).resolve().parents[1]
schema = json.loads((root / "database/schema.json").read_text(encoding="utf-8"))
columns = {}
for column in schema["columns"]:
    columns.setdefault(column["TABLE_NAME"], []).append(column)

font_path = "C:/Windows/Fonts/consola.ttf"
body = ImageFont.truetype(font_path, 20)
small = ImageFont.truetype(font_path, 17)
heading = ImageFont.truetype("C:/Windows/Fonts/segoeuib.ttf", 27)
title = ImageFont.truetype("C:/Windows/Fonts/segoeuib.ttf", 42)
canvas = Image.new("RGB", (2640, 2940), "#f4f7f4")
draw = ImageDraw.Draw(canvas)
draw.text((65, 38), "Geek Market / ERD / Variant 3", font=title, fill="#174b36")
draw.text((65, 102), "MySQL 8 | UTC | PK = primary key | FK = foreign key | UQ = unique | ? = nullable", font=body, fill="#6a7e70")
draw.text((65, 137), "Source: database/schema.json, read from information_schema after migrate:fresh --seed", font=small, fill="#6a7e70")

positions = {
    "users": (65, 220), "categories": (935, 220), "adverts": (1805, 220),
    "advert_status_history": (65, 840), "advert_services": (935, 840), "advert_photos": (1805, 840),
    "export_logs": (65, 1460), "sessions": (935, 1460), "password_reset_tokens": (1805, 1460),
    "cache": (65, 2010), "cache_locks": (935, 2010), "migrations": (1805, 2010),
    "jobs": (65, 2330), "job_batches": (935, 2330), "failed_jobs": (1805, 2330),
}
foreign = {(k["TABLE_NAME"], k["COLUMN_NAME"]): k for k in schema["foreign_keys"]}
# Route the actual foreign keys through gutters. Field labels below retain exact targets.
for n, fk in enumerate(schema["foreign_keys"]):
    source, target = fk["TABLE_NAME"], fk["REFERENCED_TABLE_NAME"]
    sx, sy = positions[source]
    tx, ty = positions[target]
    index = next(i for i, c in enumerate(columns[source]) if c['COLUMN_NAME'] == fk['COLUMN_NAME'])
    y1, y2 = sy + 75 + index * 27, ty + 75
    color = ['#78a88b', '#94aec5', '#b5a2c8'][n % 3]
    if source == target:
        points = [(sx+770, y1), (sx+800, y1), (sx+800, y2), (sx+770, y2)]
    else:
        x1 = sx if tx < sx else sx+770
        x2 = tx+770 if tx < sx else tx
        lane1 = x1 + (-28 if tx < sx else 28)
        lane2 = x2 + (28 if tx < sx else -28)
        if sy == ty:
            points = [(x1,y1), (lane1,y1), (lane1,y2), (x2,y2)]
        else:
            gutter = sy - 18 - (n % 3)*8
            points = [(x1,y1), (lane1,y1), (lane1,gutter), (lane2,gutter), (lane2,y2), (x2,y2)]
    draw.line(points, fill=color, width=3)
for table, (x, y) in positions.items():
    cols = columns[table]
    fks = [k for k in schema["foreign_keys"] if k["TABLE_NAME"] == table]
    h = 62 + len(cols) * 27 + (len(fks) * 26 + 18 if fks else 12)
    draw.rounded_rectangle((x, y, x + 770, y + h), 15, fill="white", outline="#d8e4da", width=2)
    draw.rounded_rectangle((x, y, x + 770, y + 52), 15, fill="#1b6045")
    draw.rectangle((x, y + 30, x + 770, y + 52), fill="#1b6045")
    draw.text((x + 20, y + 9), table, font=heading, fill="white")
    for i, c in enumerate(cols):
        line_y = y + 63 + i * 27
        key = "PK" if c["COLUMN_KEY"] == "PRI" else "FK" if (table, c["COLUMN_NAME"]) in foreign else "UQ" if c["COLUMN_KEY"] == "UNI" else ""
        name = c["COLUMN_NAME"] + (" ?" if c["IS_NULLABLE"] == "YES" else "")
        draw.text((x + 14, line_y), key, font=small, fill="#477f5c")
        draw.text((x + 57, line_y), name, font=body, fill="#334e3b")
        type_text = c["COLUMN_TYPE"].replace(" unsigned", " u")
        if c["GENERATION_EXPRESSION"]: type_text = "GENERATED COALESCE(parent_id,0)"
        draw.text((x + 360, line_y + 1), type_text, font=small, fill="#798b7d")
    if fks:
        base_y = y + 65 + len(cols) * 27
        draw.line((x + 18, base_y - 4, x + 752, base_y - 4), fill="#e0eae0", width=1)
        for i, fk in enumerate(fks):
            label = f"{fk['COLUMN_NAME']} -> {fk['REFERENCED_TABLE_NAME']}.{fk['REFERENCED_COLUMN_NAME']} / {fk['DELETE_RULE']}"
            draw.text((x + 18, base_y + i * 26), label, font=small, fill="#557360")

# All authoritative links (including multiple user roles and self-reference) are labeled in each FK card.
draw.text((65, 2885), "All FK targets and ON DELETE rules are listed in each card. Auxiliary Laravel tables are included.", font=body, fill="#6a7e70")
canvas.save(root / "database/ERD.png")
print("database/ERD.png: 2640 x 2940;", len(columns), "tables;", len(foreign), "FK fields")
