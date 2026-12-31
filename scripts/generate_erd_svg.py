#!/usr/bin/env python3
"""
Generate the Multi-Tenant Entity Relationship Diagram (ERD) for TemuDosen
in clean SVG format, styled consistently with Gambar 3.3 of the UAS Report.

Zero external dependencies (uses Python 3 standard library only).
Usage:
    python scripts/generate_erd_svg.py
Output:
    docs/diagrams/erd_temudosen_multitenant.svg
"""

from dataclasses import dataclass
from html import escape
from pathlib import Path
from typing import List, Tuple


@dataclass(frozen=True)
class Column:
    key: str       # "PK", "FK", "UQ", or ""
    name: str      # SQL column name
    dtype: str     # SQL data type label


@dataclass(frozen=True)
class Entity:
    name: str
    x: int
    y: int
    width: int
    header_fill: str
    stroke: str
    columns: List[Column]

    @property
    def height(self) -> int:
        return HEADER_HEIGHT + TOP_PAD + len(self.columns) * ROW_HEIGHT + BOTTOM_PAD

    def row_y(self, index: int) -> int:
        return self.y + HEADER_HEIGHT + TOP_PAD + index * ROW_HEIGHT + ROW_HEIGHT // 2


# Visual constants matching Gambar 3.3 (Laporan UAS TemuDosen)
CANVAS_WIDTH = 1120
CANVAS_HEIGHT = 716
HEADER_HEIGHT = 30
TOP_PAD = 6
BOTTOM_PAD = 8
ROW_HEIGHT = 22
CARD_RADIUS = 6

LINE_COLOR = "#475569"
TEXT_DARK = "#1E293B"
TEXT_ATTR = "#1F2937"
TEXT_TYPE = "#64748B"
TEXT_LABEL = "#334155"


def render_entity(entity: Entity) -> str:
    """Render a single ERD table card with pastel header and attribute rows."""
    x, y, w, h = entity.x, entity.y, entity.width, entity.height
    clip_id = f"clip-{entity.name}"

    parts = [
        f'  <g id="entity-{escape(entity.name)}">',
        f'    <defs>',
        f'      <clipPath id="{clip_id}">',
        f'        <rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{CARD_RADIUS}" ry="{CARD_RADIUS}"/>',
        f'      </clipPath>',
        f'    </defs>',
        # Card background
        f'    <rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{CARD_RADIUS}" ry="{CARD_RADIUS}" '
        f'fill="#FFFFFF" stroke="{entity.stroke}" stroke-width="1.4"/>',
        # Clipped pastel header bar
        f'    <rect x="{x}" y="{y}" width="{w}" height="{HEADER_HEIGHT}" '
        f'fill="{entity.header_fill}" clip-path="url(#{clip_id})"/>',
        # Header divider line
        f'    <line x1="{x}" y1="{y + HEADER_HEIGHT}" x2="{x + w}" y2="{y + HEADER_HEIGHT}" '
        f'stroke="{entity.stroke}" stroke-width="1.1"/>',
        # Table name
        f'    <text x="{x + w / 2:.1f}" y="{y + 20}" text-anchor="middle" '
        f'font-family="Segoe UI, Arial, Helvetica, sans-serif" font-size="12.5" font-weight="700" '
        f'fill="{TEXT_DARK}">{escape(entity.name)}</text>',
    ]

    for idx, col in enumerate(entity.columns):
        cy = entity.row_y(idx) + 4
        if col.key:
            parts.append(
                f'    <text x="{x + 12}" y="{cy}" '
                f'font-family="Segoe UI, Arial, Helvetica, sans-serif" font-size="9.5" font-weight="700" '
                f'fill="{TEXT_LABEL}">{escape(col.key)}</text>'
            )
        parts.append(
            f'    <text x="{x + 40}" y="{cy}" '
            f'font-family="Consolas, Liberation Mono, Courier New, monospace" font-size="11" '
            f'fill="{TEXT_ATTR}">{escape(col.name)}</text>'
        )
        parts.append(
            f'    <text x="{x + w - 12}" y="{cy}" text-anchor="end" '
            f'font-family="Segoe UI, Arial, Helvetica, sans-serif" font-size="9.5" '
            f'fill="{TEXT_TYPE}">{escape(col.dtype)}</text>'
        )

    # Outer border re-stroke on top of clipped header for crisp corners
    parts.append(
        f'    <rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{CARD_RADIUS}" ry="{CARD_RADIUS}" '
        f'fill="none" stroke="{entity.stroke}" stroke-width="1.4"/>'
    )
    parts.append("  </g>")
    return "\n".join(parts)


def render_one_marker(x: float, y: float, direction: str) -> str:
    """
    Render mandatory-one Crow's Foot marker (||).
    `direction` is the vector pointing AWAY from the entity border: 'right', 'left', 'up', 'down'.
    """
    lines = []
    offsets = (7, 12)
    half = 6
    for d in offsets:
        if direction == "right":
            lines.append(f'    <line x1="{x + d}" y1="{y - half}" x2="{x + d}" y2="{y + half}" stroke="{LINE_COLOR}" stroke-width="1.3"/>')
        elif direction == "left":
            lines.append(f'    <line x1="{x - d}" y1="{y - half}" x2="{x - d}" y2="{y + half}" stroke="{LINE_COLOR}" stroke-width="1.3"/>')
        elif direction == "down":
            lines.append(f'    <line x1="{x - half}" y1="{y + d}" x2="{x + half}" y2="{y + d}" stroke="{LINE_COLOR}" stroke-width="1.3"/>')
        elif direction == "up":
            lines.append(f'    <line x1="{x - half}" y1="{y - d}" x2="{x + half}" y2="{y - d}" stroke="{LINE_COLOR}" stroke-width="1.3"/>')
    return "\n".join(lines)


def render_many_marker(x: float, y: float, direction: str) -> str:
    """
    Render zero-or-many Crow's Foot marker (o<) touching the entity border at (x, y).
    `direction` is the vector pointing AWAY from the entity border: 'right', 'left', 'up', 'down'.
    """
    spread = 6.5
    foot_len = 12
    circle_offset = 16
    r = 3.6
    parts = []

    if direction == "left":
        parts.extend([
            f'    <line x1="{x - foot_len}" y1="{y}" x2="{x}" y2="{y - spread}" stroke="{LINE_COLOR}" stroke-width="1.3"/>',
            f'    <line x1="{x - foot_len}" y1="{y}" x2="{x}" y2="{y + spread}" stroke="{LINE_COLOR}" stroke-width="1.3"/>',
            f'    <circle cx="{x - circle_offset}" cy="{y}" r="{r}" fill="#FFFFFF" stroke="{LINE_COLOR}" stroke-width="1.3"/>',
        ])
    elif direction == "right":
        parts.extend([
            f'    <line x1="{x + foot_len}" y1="{y}" x2="{x}" y2="{y - spread}" stroke="{LINE_COLOR}" stroke-width="1.3"/>',
            f'    <line x1="{x + foot_len}" y1="{y}" x2="{x}" y2="{y + spread}" stroke="{LINE_COLOR}" stroke-width="1.3"/>',
            f'    <circle cx="{x + circle_offset}" cy="{y}" r="{r}" fill="#FFFFFF" stroke="{LINE_COLOR}" stroke-width="1.3"/>',
        ])
    elif direction == "up":
        parts.extend([
            f'    <line x1="{x}" y1="{y - foot_len}" x2="{x - spread}" y2="{y}" stroke="{LINE_COLOR}" stroke-width="1.3"/>',
            f'    <line x1="{x}" y1="{y - foot_len}" x2="{x + spread}" y2="{y}" stroke="{LINE_COLOR}" stroke-width="1.3"/>',
            f'    <circle cx="{x}" cy="{y - circle_offset}" r="{r}" fill="#FFFFFF" stroke="{LINE_COLOR}" stroke-width="1.3"/>',
        ])
    elif direction == "down":
        parts.extend([
            f'    <line x1="{x}" y1="{y + foot_len}" x2="{x - spread}" y2="{y}" stroke="{LINE_COLOR}" stroke-width="1.3"/>',
            f'    <line x1="{x}" y1="{y + foot_len}" x2="{x + spread}" y2="{y}" stroke="{LINE_COLOR}" stroke-width="1.3"/>',
            f'    <circle cx="{x}" cy="{y + circle_offset}" r="{r}" fill="#FFFFFF" stroke="{LINE_COLOR}" stroke-width="1.3"/>',
        ])
    return "\n".join(parts)


def render_polyline(points: List[Tuple[int, int]]) -> str:
    pts = " ".join(f"{px},{py}" for px, py in points)
    return f'    <polyline points="{pts}" fill="none" stroke="{LINE_COLOR}" stroke-width="1.3" stroke-linejoin="round"/>'


def render_text(
    x: float,
    y: float,
    text: str,
    anchor: str = "start",
    size: float = 10.5,
    color: str = TEXT_LABEL,
    italic: bool = False,
) -> str:
    style = ' font-style="italic"' if italic else ""
    return (
        f'    <text x="{x}" y="{y}" text-anchor="{anchor}" '
        f'font-family="Segoe UI, Arial, Helvetica, sans-serif" font-size="{size}"{style} '
        f'fill="{color}">{escape(text)}</text>'
    )


def build_erd_svg() -> str:
    """Assemble the complete 6-table Multi-Tenant TemuDosen ERD SVG."""
    entities = {
        "tenants": Entity(
            name="tenants",
            x=430,
            y=24,
            width=260,
            header_fill="#D7EFE8",
            stroke="#4E9A8A",
            columns=[
                Column("PK", "id", "INT"),
                Column("UQ", "kode", "VARCHAR(30)"),
                Column("", "nama", "VARCHAR(150)"),
                Column("UQ", "slug", "VARCHAR(100)"),
                Column("", "fakultas_institusi", "VARCHAR(150)"),
                Column("", "is_active", "TINYINT(1)"),
                Column("", "created_at", "TIMESTAMP"),
            ],
        ),
        "lecturer_profiles": Entity(
            name="lecturer_profiles",
            x=36,
            y=210,
            width=260,
            header_fill="#DCE5F8",
            stroke="#5F7DB5",
            columns=[
                Column("PK", "id", "INT"),
                Column("FK", "user_id", "INT, UNIQUE"),
                Column("", "nidn", "VARCHAR(20)"),
                Column("", "bidang_keahlian", "VARCHAR(150)"),
                Column("", "ruang_kerja", "VARCHAR(100)"),
            ],
        ),
        "users": Entity(
            name="users",
            x=430,
            y=286,
            width=260,
            header_fill="#DCE7F7",
            stroke="#5D80B6",
            columns=[
                Column("PK", "id", "INT"),
                Column("FK", "tenant_id", "INT"),
                Column("", "nama", "VARCHAR(100)"),
                Column("UQ", "nim_nip", "VARCHAR(30)"),
                Column("UQ", "email", "VARCHAR(100)"),
                Column("", "no_wa", "VARCHAR(20)"),
                Column("", "password_hash", "VARCHAR(255)"),
                Column("", "role", "ENUM"),
                Column("", "is_active", "TINYINT(1)"),
                Column("", "created_at", "TIMESTAMP"),
            ],
        ),
        "schedules": Entity(
            name="schedules",
            x=824,
            y=24,
            width=260,
            header_fill="#FBEAD2",
            stroke="#C78A44",
            columns=[
                Column("PK", "id", "INT"),
                Column("FK", "lecturer_id", "INT"),
                Column("", "tanggal", "DATE"),
                Column("", "jam_mulai", "TIME"),
                Column("", "jam_selesai", "TIME"),
                Column("", "lokasi", "VARCHAR(100)"),
                Column("", "durasi_menit", "TINYINT"),
                Column("", "kuota", "TINYINT"),
                Column("", "status", "ENUM"),
                Column("", "created_at", "TIMESTAMP"),
            ],
        ),
        "appointments": Entity(
            name="appointments",
            x=824,
            y=396,
            width=260,
            header_fill="#E8E3FA",
            stroke="#7C6CB8",
            columns=[
                Column("PK", "id", "INT"),
                Column("FK", "schedule_id", "INT"),
                Column("FK", "student_id", "INT"),
                Column("UQ", "no_antrean", "SMALLINT"),
                Column("", "topik", "VARCHAR(150)"),
                Column("", "deskripsi", "TEXT"),
                Column("", "status", "ENUM"),
                Column("", "catatan_dosen", "TEXT"),
                Column("", "created_at", "TIMESTAMP"),
                Column("", "updated_at", "TIMESTAMP"),
            ],
        ),
        "appointment_logs": Entity(
            name="appointment_logs",
            x=36,
            y=484,
            width=260,
            header_fill="#E4E6F6",
            stroke="#737EB3",
            columns=[
                Column("PK", "id", "INT"),
                Column("FK", "appointment_id", "INT"),
                Column("", "status_lama", "VARCHAR(20)"),
                Column("", "status_baru", "VARCHAR(20)"),
                Column("FK", "changed_by", "INT"),
                Column("", "created_at", "TIMESTAMP"),
            ],
        ),
    }

    t = entities["tenants"]
    lp = entities["lecturer_profiles"]
    u = entities["users"]
    s = entities["schedules"]
    a = entities["appointments"]
    al = entities["appointment_logs"]

    connectors = [
        '  <g id="relationships">',
        # 1. tenants (1) -- menaungi -- (N) users
        render_polyline([(t.x + t.width // 2, t.y + t.height), (u.x + u.width // 2, u.y)]),
        render_one_marker(t.x + t.width // 2, t.y + t.height, "down"),
        render_many_marker(u.x + u.width // 2, u.y, "up"),
        render_text(t.x + t.width // 2 + 12, t.y + t.height + 16, "1", size=10),
        render_text(t.x + t.width // 2 + 12, (t.y + t.height + u.y) / 2 + 4, "menaungi", size=10.5),
        render_text(u.x + u.width // 2 + 12, u.y - 10, "N", size=10),

        # 2. lecturer_profiles (1) -- 1 : 1 -- (1) users
        render_polyline([
            (lp.x + lp.width, lp.row_y(1)),
            (362, lp.row_y(1)),
            (362, u.row_y(0)),
            (u.x, u.row_y(0)),
        ]),
        render_one_marker(lp.x + lp.width, lp.row_y(1), "right"),
        render_one_marker(u.x, u.row_y(0), "left"),
        render_text(lp.x + lp.width + 18, lp.row_y(1) - 10, "1 : 1", size=10),

        # 3. users (1) -- membuat -- (N) schedules
        render_polyline([
            (u.x + u.width, u.row_y(0)),
            (758, u.row_y(0)),
            (758, s.row_y(1)),
            (s.x, s.row_y(1)),
        ]),
        render_one_marker(u.x + u.width, u.row_y(0), "right"),
        render_many_marker(s.x, s.row_y(1), "left"),
        render_text(u.x + u.width + 10, u.row_y(0) - 10, "1", size=10),
        render_text(749, 214, "membuat", anchor="end", size=10.5),
        render_text(s.x - 22, s.row_y(1) - 10, "N", anchor="end", size=10),

        # 4. schedules (1) -- menampung -- (N) appointments
        render_polyline([(s.x + s.width // 2, s.y + s.height), (a.x + a.width // 2, a.y)]),
        render_one_marker(s.x + s.width // 2, s.y + s.height, "down"),
        render_many_marker(a.x + a.width // 2, a.y, "up"),
        render_text(s.x + s.width // 2 + 12, s.y + s.height + 16, "1", size=10),
        render_text(s.x + s.width // 2 + 12, (s.y + s.height + a.y) / 2 + 4, "menampung", size=10.5),
        render_text(a.x + a.width // 2 + 12, a.y - 10, "N", size=10),

        # 5. users (1) -- memesan -- (N) appointments
        render_polyline([
            (u.x + u.width, u.row_y(6)),
            (758, u.row_y(6)),
            (758, a.row_y(2)),
            (a.x, a.row_y(2)),
        ]),
        render_one_marker(u.x + u.width, u.row_y(6), "right"),
        render_many_marker(a.x, a.row_y(2), "left"),
        render_text(u.x + u.width + 10, u.row_y(6) - 10, "1", size=10),
        render_text(749, 474, "memesan", anchor="end", size=10.5),
        render_text(a.x - 22, a.row_y(2) - 10, "N", anchor="end", size=10),

        # 6. users (1) -- mengubah -- (N) appointment_logs
        render_polyline([
            (u.x, u.row_y(7)),
            (362, u.row_y(7)),
            (362, al.row_y(4)),
            (al.x + al.width, al.row_y(4)),
        ]),
        render_one_marker(u.x, u.row_y(7), "left"),
        render_many_marker(al.x + al.width, al.row_y(4), "right"),
        render_text(u.x - 16, u.row_y(7) - 10, "1", anchor="end", size=10),
        render_text(371, 558, "mengubah", size=10.5),
        render_text(al.x + al.width + 20, al.row_y(4) - 10, "N", size=10),

        # 7. appointments (1) -- mencatat perubahan -- (N) appointment_logs
        render_polyline([
            (a.x, a.y + a.height - 12),
            (al.x + al.width, a.y + a.height - 12),
        ]),
        render_one_marker(a.x, a.y + a.height - 12, "left"),
        render_many_marker(al.x + al.width, a.y + a.height - 12, "right"),
        render_text(a.x - 16, a.y + a.height - 22, "1", anchor="end", size=10),
        render_text((al.x + al.width + a.x) / 2, a.y + a.height - 20, "mencatat perubahan", anchor="middle", size=10.5),
        render_text(al.x + al.width + 20, a.y + a.height + 4, "N", size=10),
        "  </g>",
    ]

    footnote = (
        f'  <text x="{CANVAS_WIDTH / 2:.1f}" y="{CANVAS_HEIGHT - 16}" text-anchor="middle" '
        f'font-family="Segoe UI, Arial, Helvetica, sans-serif" font-size="10.5" fill="{TEXT_TYPE}">'
        "PK: kunci utama, FK: kunci asing, UQ: unik. no_antrean unik per schedule_id. "
        "Isolasi multi-tenant melalui tenants (1:N) users."
        "</text>"
    )

    svg_lines = [
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {CANVAS_WIDTH} {CANVAS_HEIGHT}" '
        f'width="{CANVAS_WIDTH}" height="{CANVAS_HEIGHT}" role="img" '
        f'aria-label="Entity Relationship Diagram TemuDosen Multi-Tenant">',
        f'  <rect width="100%" height="100%" fill="#FFFFFF"/>',
        "\n".join(connectors),
        "\n".join(render_entity(ent) for ent in entities.values()),
        footnote,
        "</svg>",
    ]
    return "\n".join(svg_lines) + "\n"


def main() -> None:
    root = Path(__file__).resolve().parent.parent
    output_path = root / "docs" / "diagrams" / "erd_temudosen_multitenant.svg"
    output_path.parent.mkdir(parents=True, exist_ok=True)
    output_path.write_text(build_erd_svg(), encoding="utf-8")
    print(f"SVG ERD berhasil dibuat di: {output_path}")


if __name__ == "__main__":
    main()
