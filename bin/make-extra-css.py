#!/usr/bin/env python3
"""
Buat public/assets/crm-extra.css berisi semua rule CSS yang ada di build baru
tetapi BELUM ada di CSS yang sedang dipakai server (DBK-CRM-deploy.zip).

Parser recursive penuh — memahami nesting Tailwind v4:
  @layer utilities { .foo { ...; @media (width>=40rem) { & { ... } } } }
Hasil: file tambahan yang bisa di-upload tanpa mengganti app.css.
"""
import re
import sys

NEW_CSS = "crm-laravel/public/assets/app.css"
OLD_CSS = "/tmp/dbk-deploy/public/assets/app.css"
OUT = "crm-laravel/public/assets/crm-extra.css"


def split_blocks(css: str):
    """Split CSS menjadi (head, body) dengan kesadaran kedalaman brace."""
    blocks = []
    i, n = 0, len(css)
    while i < n:
        brace = css.find("{", i)
        if brace == -1:
            break
        head = css[i:brace].strip()
        depth, j = 1, brace + 1
        while j < n and depth:
            if css[j] == "{":
                depth += 1
            elif css[j] == "}":
                depth -= 1
            j += 1
        blocks.append((head, css[brace + 1 : j - 1]))
        i = j
    return blocks


def split_body(body: str):
    """Pisahkan body rule menjadi (deklarasi, [(at_head, at_body), ...]) level-atas.

    Menangani CSS nesting: `.sel{color:red;@media(...){&{...}}}`
    """
    decls = ""
    ats = []
    i, n = 0, len(body)
    while i < n:
        at = body.find("@", i)
        if at == -1:
            decls += body[i:]
            break
        brace = body.find("{", at)
        if brace == -1:
            decls += body[i:]
            break
        decls += body[i:at]
        depth, j = 1, brace + 1
        while j < n and depth:
            if body[j] == "{":
                depth += 1
            elif body[j] == "}":
                depth -= 1
            j += 1
        ats.append((body[at:brace].strip(), body[brace + 1 : j - 1]))
        i = j
    return decls.strip().rstrip(";"), ats


def norm(head: str) -> str:
    return re.sub(r"\s*,\s*", ",", re.sub(r"\s+", " ", head.strip()))


def walk(css: str, context=()):
    """Yield (context, head, decls) untuk tiap rule leaf, rekursif penuh.

    context = tuple berisi at-rule pembungkus (@media/@supports/@layer).
    """
    for head, body in split_blocks(css):
        h = norm(head)
        if not h:
            continue
        if h.startswith("@media") or h.startswith("@supports") or h.startswith("@layer") or h.startswith("@container"):
            yield from walk(body, context + (h,))
        elif h.startswith("@keyframes") or h.startswith("@property") or h.startswith("@font-face"):
            yield (context, h, body)
        else:
            decls, ats = split_body(body)
            if decls:
                yield (context, h, decls)
            for at_head, at_body in ats:
                if at_head.startswith("@media") or at_head.startswith("@supports"):
                    inner = at_body.strip()
                    # bentuk nesting `&{...}` → terapkan ke selector induk
                    if inner.startswith("&{") and inner.endswith("}"):
                        yield (context + (at_head,), h, inner[2:-1])
                    else:
                        # nested berisi selector lain — ganti `&` dgn induk
                        patched = inner.replace("&", head)
                        yield from walk(patched, context + (at_head,))
                else:
                    # nested at-rule lain (jarang) — treat sebagai block biasa
                    yield from walk(at_body, context + (at_head,))


def main():
    with open(NEW_CSS) as f:
        new_css = f.read()
    with open(OLD_CSS) as f:
        old_css = f.read()

    # context tanpa @layer untuk output (rule polos menang cascade & aman)
    def out_ctx(ctx):
        return tuple(c for c in ctx if not c.startswith("@layer"))

    groups = {}   # context -> list[rule_str]
    seen = set()

    for ctx, head, body in walk(new_css):
        if head.startswith(":root"):
            continue
        # rule sudah ada di CSS server? lewati
        if head in old_css:
            continue
        key = (ctx, head)
        if key in seen:
            continue
        seen.add(key)

        if head.startswith("@keyframes") or head.startswith("@property") or head.startswith("@font-face"):
            rule = f"{head}{{{body}}}"
        else:
            rule = f"{head}{{{body}}}"
        groups.setdefault(out_ctx(ctx), []).append(rule)

    with open(OUT, "w") as f:
        f.write(
            "/* ============================================================\n"
            " * DBK CRM — crm-extra.css\n"
            " * Rule tambahan modul baru: Laporan, Tugas, Karyawan, Absensi,\n"
            " * Kalender, submenu sidebar Laporan, & CSS cetak laporan.\n"
            " * Di-generate otomatis (bin/make-extra-css.py) dari build terbaru.\n"
            " * Dimuat SETELAH app.css — aman walau app.css server masih lama.\n"
            " * ============================================================ */\n\n"
        )
        f.write("\n".join(groups.get((), [])))
        for ctx, rules in groups.items():
            if not ctx:
                continue
            f.write("\n" + "\n".join(ctx) + "{\n" + "\n".join(rules) + "\n}\n")

    total = sum(len(r) for r in groups.values())
    print(f"✔ {OUT}: {total} rule, {len(groups)} grup konteks")


if __name__ == "__main__":
    sys.exit(main())
