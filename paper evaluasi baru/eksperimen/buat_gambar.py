"""Gambar naskah dari hasil.json dan versi_gpx.json. Jalankan setelah run_eksperimen.py."""
import json
from pathlib import Path

import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
import matplotlib.ticker
from matplotlib.patches import FancyArrowPatch, FancyBboxPatch

HERE = Path(__file__).resolve().parent
OUT = HERE / "gambar"
OUT.mkdir(exist_ok=True)
d = json.load(open(HERE / "hasil.json", encoding="utf-8"))
versions = json.load(open(HERE / "versi_gpx.json", encoding="utf-8"))

plt.rcParams.update({"font.family": "Times New Roman", "font.size": 9, "axes.spines.top": False, "axes.spines.right": False,
                     "axes.linewidth": 0.6, "savefig.dpi": 300, "savefig.bbox": "tight"})
INK, MID, LIGHT, ACCENT = "#1a1a1a", "#7a7a7a", "#c9c9c9", "#1f5f8b"


# --- Gambar 1: alur sistem ----------------------------------------------------
def box(ax, x, y, w, h, text, fill="white", bold=False):
    ax.add_patch(FancyBboxPatch((x, y), w, h, boxstyle="round,pad=0.02,rounding_size=0.06", fc=fill, ec=INK, lw=0.7))
    ax.text(x + w / 2, y + h / 2, text, ha="center", va="center", fontsize=7.6, color=INK, weight="bold" if bold else "normal")


def arrow(ax, x1, y1, x2, y2):
    ax.add_patch(FancyArrowPatch((x1, y1), (x2, y2), arrowstyle="-|>", mutation_scale=7, lw=0.7, color=INK))


fig, ax = plt.subplots(figsize=(7.0, 3.0))
ax.set_xlim(0, 14)
ax.set_ylim(0.6, 6.6)
ax.axis("off")
ax.text(0.05, 6.3, "Pengindeksan (sekali per jalur)", fontsize=8, weight="bold", color=INK)
top = [("File GPX", 0.05), ("Perapian\nrekaman", 2.4), ("Statistik GPX\ndan Naismith", 4.75), ("Narasi\notomatis", 7.1),
       ("SBERT", 9.45), ("Vektor dokumen\ndan vektor aspek", 11.8)]
for i, (label, x) in enumerate(top):
    box(ax, x, 4.75, 2.05, 1.15, label, fill="#eef3f7" if i in (1, 5) else "white")
    if i:
        arrow(ax, x - 0.3, 5.32, x, 5.32)
ax.plot([0.05, 13.85], [4.2, 4.2], color=LIGHT, lw=0.6, ls=(0, (4, 3)))
ax.text(0.05, 3.75, "Pencarian (setiap kalimat pengguna)", fontsize=8, weight="bold", color=INK)
bottom = [("Kalimat\npengguna", 0.05), ("Praproses\ndan SBERT", 2.4), ("Saring: nama\ngunung, daerah", 4.75), ("Relevansi:\ncosine dokumen\n+ aspek", 7.1),
          ("Urutkan: kata\nkriteria memakai\nangka GPX", 9.45), ("Hasil dan\nketerangan\nurutan", 11.8)]
for i, (label, x) in enumerate(bottom):
    box(ax, x, 1.9, 2.05, 1.35, label, fill="#eef3f7" if i in (2, 4) else "white")
    if i:
        arrow(ax, x - 0.3, 2.57, x, 2.57)
arrow(ax, 12.8, 4.75, 8.3, 3.25)
arrow(ax, 5.77, 4.75, 10.3, 3.25)
ax.text(0.05, 0.95, "Kotak berwarna: bagian yang ditambahkan setelah artikel sebelumnya. Tanpa kata kriteria, urutan mengikuti skor relevansi.",
        fontsize=7.4, color=MID)
fig.savefig(OUT / "gambar1_alur.png")
plt.close(fig)

# --- Gambar 2: P@5 per kelompok -----------------------------------------------
groups = [("atribut", "Kriteria terukur\n(28)"), ("nama", "Nama gunung\n(8)"), ("daerah", "Daerah\n(6)"), ("gabungan", "Gabungan\n(10)"), ("semua", "Semua\n(52)")]
methods = [("bm25", "BM25", LIGHT, None), ("dense", "SBERT + cosine (artikel sebelumnya)", MID, None), ("fusion", "Fusi skor berbobot", "white", "///"),
           ("full", "Sistem sekarang", ACCENT, None)]
fig, ax = plt.subplots(figsize=(7.0, 2.7))
w = 0.2
for mi, (key, label, color, hatch) in enumerate(methods):
    vals = [d["summary"][g][key]["p"] for g, _ in groups]
    xs = [gi + (mi - 1.5) * w for gi in range(len(groups))]
    ax.bar(xs, vals, w * 0.92, label=label, color=color, edgecolor=INK, linewidth=0.5, hatch=hatch)
    for x, v in zip(xs, vals):
        ax.text(x, v + 0.015, f"{v:.2f}".replace(".", ","), ha="center", va="bottom", fontsize=6.3)
ax.set_xticks(range(len(groups)))
ax.set_xticklabels([label for _, label in groups])
ax.set_ylim(0, 1.13)
ax.set_ylabel("Precision@5")
ax.set_yticks([0, 0.25, 0.5, 0.75, 1.0])
ax.set_yticklabels(["0", "0,25", "0,50", "0,75", "1,00"])
ax.legend(ncol=4, frameon=False, loc="upper center", bbox_to_anchor=(0.5, 1.2), fontsize=7.6)
fig.savefig(OUT / "gambar2_p5.png")
plt.close(fig)

# --- Gambar 3: skor cosine terhadap kemiringan ---------------------------------
pair = d["polarity"][0]
pr = pair["per_route"]
fig, axes = plt.subplots(1, 2, figsize=(7.0, 2.6), sharey=False)
for ax, key, query, rho in ((axes[0], "score_a", pair["pair"][0], pair["dense"]["spearman_a_vs_attribute"]),
                            (axes[1], "score_b", pair["pair"][1], pair["dense"]["spearman_b_vs_attribute"])):
    ax.scatter(pr["attr"], pr[key], s=9, color=ACCENT, alpha=0.75, linewidths=0)
    ax.set_xlabel("Kemiringan rata-rata jalur (%)")
    ax.set_ylabel("Skor cosine")
    ax.yaxis.set_major_formatter(matplotlib.ticker.FuncFormatter(lambda v, _: f"{v:.2f}".replace(".", ",")))
    ax.set_title(f"Kalimat \"{query}\"  (ρ = {rho:.3f})".replace(".", ",").replace("-", "−"), fontsize=8.5)
fig.tight_layout()
fig.savefig(OUT / "gambar3_arah.png")
plt.close(fig)

# --- Gambar 4: waktu Naismith sebelum dan sesudah perapian ---------------------
trim = [v for v in versions if v["kind"] != "osm"]
trim.sort(key=lambda v: v["old"]["naismith_duration_hour"])
fig, ax = plt.subplots(figsize=(7.0, 2.8))
for i, v in enumerate(trim):
    old, new = v["old"]["naismith_duration_hour"], v["new"]["h"]
    ax.plot([i, i], [new, old], color=LIGHT, lw=1.2, zorder=1)
ax.scatter(range(len(trim)), [v["old"]["naismith_duration_hour"] for v in trim], s=14, facecolors="white", edgecolors=INK, linewidths=0.7,
           label="Rekaman asli", zorder=2)
ax.scatter(range(len(trim)), [v["new"]["h"] for v in trim], s=14, color=ACCENT, label="Setelah perapian", zorder=3)
ax.set_xlabel("40 jalur yang rekamannya dipangkas, diurutkan menurut waktu rekaman asli")
ax.set_ylabel("Waktu Naismith (jam)")
ax.set_xticks([])
ax.legend(frameon=False, loc="upper left", fontsize=8)
fig.savefig(OUT / "gambar4_perapian.png")
plt.close(fig)
print("ok", sorted(p.name for p in OUT.iterdir()))
