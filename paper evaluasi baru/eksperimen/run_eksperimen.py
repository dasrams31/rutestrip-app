"""Eksperimen untuk naskah JIPI: evaluasi ulang pencarian RuteStrip.

Dijalankan dari folder ini:
    python run_eksperimen.py

Membaca dataset publik di ../../dataset (143 jalur, v2.1) dan dataset masa
penelitian di ../../kaggle_dataset (39 jalur), memakai kode pencarian yang sama
dengan situs (../../python/search_scoring.py), lalu menulis hasil.json.

Daftar kalimat uji dan aturan label ditetapkan di file ini sebelum pengujian
dijalankan dan tidak diubah setelah hasil keluar.
"""
import csv
import json
import math
import re
import statistics
import sys
import time
from pathlib import Path

import numpy as np
from scipy import stats
from sklearn.feature_extraction.text import TfidfVectorizer

HERE = Path(__file__).resolve().parent
ROOT = HERE.parent.parent
sys.path.insert(0, str(ROOT / "python"))

import search_scoring as ss  # noqa: E402
from processor import difficulty_score, get_model, preprocess_text  # noqa: E402

csv.field_size_limit(10 ** 9)
K = 5

# ----------------------------------------------------------------------------
# Kalimat uji. (kalimat, label, gaya)
# label: atribut | name:<gunung> | region:<provinsi> | regency:<kabupaten>
#        | gabungan "<entitas>+<atribut>"
# ----------------------------------------------------------------------------
ATTRIBUTE_QUERIES = [
    ("jalur landai", "gentle", "baku"),
    ("jalur pendakian yang datar dan landai", "gentle", "baku"),
    ("jalur yang nggak terlalu curam", "gentle", "negasi"),
    ("gentle hiking trail", "gentle", "inggris"),
    ("jalur curam", "steep", "baku"),
    ("jalur terjal buat latihan fisik", "steep", "percakapan"),
    ("jalur yang tidak landai", "steep", "negasi"),
    ("steepest trail", "steep", "inggris"),
    ("jalur untuk pemula", "easy", "baku"),
    ("pendakian santai bareng keluarga", "easy", "percakapan"),
    ("jalur termudah", "easy", "superlatif"),
    ("jalur yang gak susah", "easy", "negasi"),
    ("easy hike for beginners", "easy", "inggris"),
    ("jalur sulit untuk pendaki berpengalaman", "hard", "baku"),
    ("pendakian ekstrem", "hard", "baku"),
    ("jalur paling berat", "hard", "superlatif"),
    ("jalur yang tidak mudah", "hard", "negasi"),
    ("hardest trail", "hard", "inggris"),
    ("pendakian singkat", "short", "baku"),
    ("jalur pendek bisa tektok", "short", "percakapan"),
    ("jalur tercepat", "short", "superlatif"),
    ("naik gunung yang cepet aja", "short", "percakapan"),
    ("shortest hike", "short", "inggris"),
    ("jalur panjang untuk ekspedisi", "long", "baku"),
    ("pendakian lama beberapa hari", "long", "baku"),
    ("jalur terpanjang", "long", "superlatif"),
    ("pendakian yang tidak singkat", "long", "negasi"),
    ("long trek", "long", "inggris"),
]
NAME_QUERIES = [
    ("merbabu", "name:merbabu", "nama"),
    ("gunung slamet", "name:slamet", "nama"),
    ("pendakian lawu", "name:lawu", "nama"),
    ("sumbing", "name:sumbing", "nama"),
    ("jalur gunung ciremai", "name:ciremai", "nama"),
    ("arjuna", "name:arjuno", "nama"),
    ("naik sindoro lewat mana", "name:sindoro", "nama"),
    ("gunung salak", "name:salak", "nama"),
]
REGION_QUERIES = [
    ("gunung di jawa barat", "region:jawa barat", "daerah"),
    ("pendakian di jawa tengah", "region:jawa tengah", "daerah"),
    ("gunung di jatim", "region:jawa timur", "daerah"),
    ("jalur pendakian jabar", "region:jawa barat", "daerah"),
    ("gunung di garut", "regency:garut", "daerah"),
    ("pendakian di wonosobo", "regency:wonosobo", "daerah"),
]
COMBINED_QUERIES = [
    ("jalur landai di jawa barat", "region:jawa barat+gentle", "gabungan"),
    ("pendakian di jawa tengah untuk pemula", "region:jawa tengah+easy", "gabungan"),
    ("jalur pendek jabar", "region:jawa barat+short", "gabungan"),
    ("jalur paling sulit di jawa timur", "region:jawa timur+hard", "gabungan"),
    ("pendakian singkat di jawa timur", "region:jawa timur+short", "gabungan"),
    ("jalur tercepat ke merbabu", "name:merbabu+short", "gabungan"),
    ("jalur pemula merbabu", "name:merbabu+easy", "gabungan"),
    ("jalur curam gunung sumbing", "name:sumbing+steep", "gabungan"),
    ("jalur terpanjang gunung slamet", "name:slamet+long", "gabungan"),
    ("jalur ciremai yang paling landai", "name:ciremai+gentle", "gabungan"),
]
GROUPS = [("atribut", ATTRIBUTE_QUERIES), ("nama", NAME_QUERIES), ("daerah", REGION_QUERIES), ("gabungan", COMBINED_QUERIES)]

# Empat skenario pada artikel SISTEMASI.
OLD_SCENARIOS = [
    ("S1", "jalur mudah untuk pemula"),
    ("S2", "trek menantang elevasi tinggi"),
    ("S3", "pendakian singkat 2-3 jam"),
    ("S4", "gunung dengan sabana dan sunrise"),
]

POLARITY_PAIRS = [
    ("jalur landai", "jalur curam", "average_grade_pct"),
    ("jalur mudah", "jalur sulit", "difficulty_points"),
    ("pendakian singkat", "pendakian lama", "naismith_duration_hour"),
]


# ----------------------------------------------------------------------------
# Data
# ----------------------------------------------------------------------------
def load_k143():
    routes = json.load(open(ROOT / "dataset" / "routes.json", encoding="utf-8"))
    emb = {}
    with open(ROOT / "dataset" / "embeddings.csv", encoding="utf-8-sig") as f:
        reader = csv.reader(f)
        next(reader)
        for row in reader:
            emb[int(row[0])] = [float(x) for x in row[1:]]
    out = []
    for r in routes:
        out.append({
            "id": r["route_id"], "name": r["name"], "distance_km": r["distance_km"],
            "elevation_gain_m": r["elevation_gain_m"], "naismith_duration_hour": r["naismith_duration_hour"],
            "average_grade_pct": r["average_grade_pct"], "steepest_grade_pct": r["steepest_grade_pct"],
            "max_elevation_m": r["max_elevation_m"], "narrative_text": r["narrative_text"] or "",
            "description": r["description"] or "", "province": r["province"], "regency": r["regency"],
            "difficulty": (r["difficulty"] or "").lower(), "sbert_embedding": emb[r["route_id"]],
        })
    return out


def load_k39():
    emb = {}
    with open(ROOT / "kaggle_dataset" / "rutestrip_hiking_route_embeddings.csv", encoding="utf-8-sig") as f:
        reader = csv.reader(f)
        next(reader)
        for row in reader:
            emb[int(row[0])] = [float(x) for x in row[2:]]
    out = []
    with open(ROOT / "kaggle_dataset" / "rutestrip_hiking_routes.csv", encoding="utf-8-sig") as f:
        for r in csv.DictReader(f):
            rid = int(r["route_id"])
            out.append({
                "id": rid, "name": r["route_name"], "distance_km": float(r["distance_km"]),
                "elevation_gain_m": float(r["elevation_gain_m"]), "naismith_duration_hour": float(r["naismith_duration_hour"]),
                "average_grade_pct": float(r["average_grade_pct"]), "steepest_grade_pct": None,
                "max_elevation_m": float(r["max_elevation_m"]),
                # narrative_text di dataset lama sudah memuat deskripsi literatur (fusi data pada artikel lama)
                "narrative_text": r["narrative_text"], "description": "", "manual_description": r["manual_description"],
                "province": r["province"] or None, "regency": None,
                "difficulty": (r["difficulty"] or "").lower(), "sbert_embedding": emb[rid],
            })
    return out


# ----------------------------------------------------------------------------
# Label relevansi
# ----------------------------------------------------------------------------
def points(r):
    return difficulty_score(r["distance_km"], r["elevation_gain_m"], r["average_grade_pct"], ss._max_elevation(r))


ATTR_VALUE = {
    "gentle": lambda r: float(r["average_grade_pct"] or 0), "steep": lambda r: float(r["average_grade_pct"] or 0),
    "easy": points, "hard": points,
    "short": lambda r: float(r["naismith_duration_hour"] or 0), "long": lambda r: float(r["naismith_duration_hour"] or 0),
}
LOW = {"gentle", "easy", "short"}


def entity_ids(routes, label):
    kind, key = label.split(":", 1)
    if kind == "name":
        return {r["id"] for r in routes if key in ss.clean_route_name(r["name"]).lower().replace("arjuna", "arjuno")}
    field = "province" if kind == "region" else "regency"
    return {r["id"] for r in routes if (r.get(field) or "").lower() == key}


def relevant(routes, label):
    """Jalur relevan untuk satu label.

    atribut  : sepertiga jalur dengan nilai atribut paling sesuai (tertil)
    entitas  : nama jalur memuat nama gunung / jalur berada di daerah itu
    gabungan : jalur entitas yang nilai atributnya berada di separuh yang sesuai
               di antara jalur entitas itu (median)
    """
    if "+" in label:
        entity, attr = label.split("+")
        ids = entity_ids(routes, entity)
        subset = [r for r in routes if r["id"] in ids]
        value = ATTR_VALUE[attr]
        med = statistics.median(value(r) for r in subset)
        return {r["id"] for r in subset if (value(r) <= med if attr in LOW else value(r) >= med)}
    if ":" in label:
        return entity_ids(routes, label)
    value = ATTR_VALUE[label]
    values = sorted(value(r) for r in routes)
    low_cut, high_cut = values[len(values) // 3], values[(2 * len(values)) // 3]
    return {r["id"] for r in routes if (value(r) <= low_cut if label in LOW else value(r) >= high_cut)}


def expected_intents(label):
    attr = label.split("+")[-1]
    return {attr} if attr in ATTR_VALUE else set()


# ----------------------------------------------------------------------------
# Metode
# ----------------------------------------------------------------------------
def cos(a, b):
    a = np.asarray(a, dtype=np.float32)
    b = np.asarray(b, dtype=np.float32)
    return float(a @ b / (np.linalg.norm(a) * np.linalg.norm(b) + 1e-12))


class Index:
    def __init__(self, routes, model):
        self.routes = routes
        self.model = model
        t0 = time.time()
        self.docs = {r["id"]: ss.build_document(r) for r in routes}
        self.doc_vecs = {rid: model.encode(d["text"]).tolist() for rid, d in self.docs.items()}
        self.aspect_vecs = {rid: model.encode(d["aspects"]).tolist() for rid, d in self.docs.items()}
        self.index_seconds = time.time() - t0
        self.n_aspects = sum(len(d["aspects"]) for d in self.docs.values())
        # leksikal: teks dokumen yang sama, praproses yang sama dengan artikel lama
        self.tokens = [preprocess_text(self.docs[r["id"]]["text"]).split() for r in routes]
        self.tfidf = TfidfVectorizer(tokenizer=str.split, preprocessor=None, lowercase=False, token_pattern=None)
        self.tfidf_matrix = self.tfidf.fit_transform([" ".join(t) for t in self.tokens])
        self.df = {}
        for toks in self.tokens:
            for w in set(toks):
                self.df[w] = self.df.get(w, 0) + 1
        self.avgdl = sum(len(t) for t in self.tokens) / len(self.tokens)

    def tfidf_rank(self, query):
        q = self.tfidf.transform([preprocess_text(query)])
        sims = (self.tfidf_matrix @ q.T).toarray().ravel()
        return self._order(sims)

    def bm25_rank(self, query, k1=1.5, b=0.75):
        n = len(self.tokens)
        scores = []
        q_words = preprocess_text(query).split()
        for toks in self.tokens:
            s = 0.0
            for w in q_words:
                f = toks.count(w)
                if not f:
                    continue
                idf = math.log(1 + (n - self.df[w] + 0.5) / (self.df[w] + 0.5))
                s += idf * f * (k1 + 1) / (f + k1 * (1 - b + b * len(toks) / self.avgdl))
            scores.append(s)
        return self._order(scores)

    def _order(self, scores):
        # seri diputus dengan urutan data (stabil), sama untuk semua metode leksikal
        pairs = [(r["id"], float(s)) for r, s in zip(self.routes, scores)]
        return sorted(pairs, key=lambda x: -x[1])

    def dense_rank(self, query):
        q = self.model.encode(preprocess_text(query)).tolist()
        return sorted(((r["id"], cos(q, r["sbert_embedding"])) for r in self.routes), key=lambda x: -x[1])

    def q_vec(self, query):
        return self.model.encode(ss.query_text(query)).tolist()

    def aspect_rank(self, query):
        q = self.q_vec(query)
        out = []
        for r in self.routes:
            c_doc = cos(q, self.doc_vecs[r["id"]])
            c_asp = max([cos(q, a) for a in self.aspect_vecs[r["id"]]] + [c_doc])
            out.append((r["id"], ss.W_DOC * c_doc + ss.W_ASPECT * c_asp))
        return sorted(out, key=lambda x: -x[1])

    def fusion_rank(self, query):
        q = self.q_vec(query)
        out = [(r["id"], ss.hybrid_score(query, q, self.doc_vecs[r["id"]], self.aspect_vecs[r["id"]], r, self.routes)["score"])
               for r in self.routes]
        return sorted(out, key=lambda x: -x[1])

    def ranked(self, query, filters=True, intents=True):
        original = ss.detect_intents
        if not intents:
            ss.detect_intents = lambda q: set()
        try:
            rows = ss.rank_routes(query, self.q_vec(query), self.routes, self.doc_vecs, self.aspect_vecs, apply_filters=filters)
        finally:
            ss.detect_intents = original
        return [(row["id"], row["score"]) for row in rows]


METHODS = [
    ("tfidf", "TF-IDF"),
    ("bm25", "BM25"),
    ("dense", "SBERT + cosine (artikel lama)"),
    ("aspect", "SBERT dokumen + aspek"),
    ("filter", "aspek + penyaringan entitas"),
    ("order", "aspek + urutan atribut"),
    ("fusion", "fusi skor berbobot"),
    ("full", "sistem sekarang"),
]


def run_method(index, key, query):
    if key == "tfidf":
        return index.tfidf_rank(query)
    if key == "bm25":
        return index.bm25_rank(query)
    if key == "dense":
        return index.dense_rank(query)
    if key == "aspect":
        return index.aspect_rank(query)
    if key == "fusion":
        return index.fusion_rank(query)
    if key == "filter":
        return index.ranked(query, filters=True, intents=False)
    if key == "order":
        return index.ranked(query, filters=False, intents=True)
    return index.ranked(query)


def measures(ranking, rel, k=K):
    ids = [rid for rid, _ in ranking]
    top = ids[:k]
    p = sum(1 for rid in top if rid in rel) / k
    rr = next((1.0 / i for i, rid in enumerate(ids, 1) if rid in rel), 0.0)
    dcg = sum(1.0 / math.log2(i + 1) for i, rid in enumerate(top, 1) if rid in rel)
    ideal = sum(1.0 / math.log2(i + 1) for i in range(1, min(k, len(rel)) + 1))
    return {"p": p, "rr": rr, "ndcg": dcg / ideal if ideal else 0.0}


def summary(rows, name_of):
    return [name_of[rid] for rid, _ in rows[:K]]


# ----------------------------------------------------------------------------
def main():
    model = get_model()
    k143 = load_k143()
    k39 = load_k39()
    result = {"generated": time.strftime("%Y-%m-%d %H:%M"), "k": K}

    idx = Index(k143, model)
    names = {r["id"]: r["name"] for r in k143}
    by_id = {r["id"]: r for r in k143}
    result["collection"] = {
        "routes": len(k143), "aspects": idx.n_aspects, "index_seconds_local": round(idx.index_seconds, 1),
        "tokens_per_document_mean": round(idx.avgdl, 1), "vocabulary": len(idx.df),
    }

    # --- 1. Evaluasi utama ---------------------------------------------------
    per_query = []
    for group, queries in GROUPS:
        for query, label, style in queries:
            rel = relevant(k143, label)
            detected = set(ss.detect_intents(query))
            row = {"group": group, "query": query, "label": label, "style": style, "n_relevant": len(rel),
                   "intent_expected": sorted(expected_intents(label)), "intent_detected": sorted(detected),
                   "intent_ok": detected == expected_intents(label), "methods": {}}
            for key, _ in METHODS:
                ranking = run_method(idx, key, query)
                m = measures(ranking, rel)
                m["top5"] = summary(ranking, names)
                m["returned"] = len(ranking)
                row["methods"][key] = m
            per_query.append(row)
            print(f"{query!r:48s} " + " ".join(f"{k}={row['methods'][k]['p']:.1f}" for k, _ in METHODS), flush=True)
    result["per_query"] = per_query

    def mean(rows, key, metric):
        return round(float(np.mean([r["methods"][key][metric] for r in rows])), 3)

    table = {}
    for group in [g for g, _ in GROUPS] + ["semua"]:
        rows = [r for r in per_query if group == "semua" or r["group"] == group]
        table[group] = {"n": len(rows), **{key: {m: mean(rows, key, m) for m in ("p", "rr", "ndcg")} for key, _ in METHODS}}
    result["summary"] = table

    styles = {}
    for style in sorted({r["style"] for r in per_query if r["group"] == "atribut"}):
        rows = [r for r in per_query if r["group"] == "atribut" and r["style"] == style]
        styles[style] = {"n": len(rows), "intent_ok": sum(r["intent_ok"] for r in rows),
                         **{key: mean(rows, key, "p") for key in ("dense", "full")}}
    result["by_style"] = styles
    result["intent_detection"] = {"ok": sum(r["intent_ok"] for r in per_query), "n": len(per_query),
                                  "missed": [r["query"] for r in per_query if not r["intent_ok"]]}

    # --- 2. Uji signifikansi (Wilcoxon berpasangan, dua sisi) ------------------
    tests = {}
    for other in ("tfidf", "bm25", "dense", "aspect", "fusion"):
        tests[other] = {}
        for metric in ("p", "rr", "ndcg"):
            a = [r["methods"]["full"][metric] for r in per_query]
            b = [r["methods"][other][metric] for r in per_query]
            diff = [x - y for x, y in zip(a, b)]
            if not any(diff):
                tests[other][metric] = None
                continue
            w = stats.wilcoxon(a, b, zero_method="wilcox", alternative="two-sided")
            # uji randomisasi berpasangan (tukar tanda), dua sisi, 100.000 ulangan
            rng = np.random.default_rng(20261205)
            d_arr = np.asarray(diff)
            signs = rng.choice([-1.0, 1.0], size=(100000, len(d_arr)))
            p_rand = float((np.abs((signs * d_arr).mean(axis=1)) >= abs(d_arr.mean()) - 1e-12).mean())
            tests[other][metric] = {"W": float(w.statistic), "p": float(w.pvalue), "p_randomization": p_rand, "n_nonzero": sum(1 for d in diff if d),
                                    "better": sum(1 for d in diff if d > 0), "worse": sum(1 for d in diff if d < 0),
                                    "mean_diff": round(float(np.mean(diff)), 3)}
    result["wilcoxon_full_vs"] = tests

    # --- 3. Arah kriteria pada SBERT (tanpa label) ----------------------------
    polarity = []
    for q_a, q_b, field in POLARITY_PAIRS:
        value = points if field == "difficulty_points" else (lambda r, f=field: float(r[f]))
        attr = [value(r) for r in k143]
        entry = {"pair": [q_a, q_b], "attribute": field}
        for variant, ranker in (("dense", idx.dense_rank), ("aspect", idx.aspect_rank)):
            ra, rb = dict(ranker(q_a)), dict(ranker(q_b))
            sa = [ra[r["id"]] for r in k143]
            sb = [rb[r["id"]] for r in k143]
            top_a = set(sorted(ra, key=lambda i: -ra[i])[:10])
            top_b = set(sorted(rb, key=lambda i: -rb[i])[:10])
            if variant == "dense":
                entry["per_route"] = {"attr": [round(x, 2) for x in attr], "score_a": [round(x, 4) for x in sa], "score_b": [round(x, 4) for x in sb]}
            entry[variant] = {
                "spearman_a_vs_attribute": round(float(stats.spearmanr(sa, attr).statistic), 3),
                "spearman_b_vs_attribute": round(float(stats.spearmanr(sb, attr).statistic), 3),
                "spearman_between_scores": round(float(stats.spearmanr(sa, sb).statistic), 3),
                "top10_overlap": len(top_a & top_b),
                "top5_attr_mean_a": round(float(np.mean([value(by_id[i]) for i in sorted(ra, key=lambda i: -ra[i])[:5]])), 2),
                "top5_attr_mean_b": round(float(np.mean([value(by_id[i]) for i in sorted(rb, key=lambda i: -rb[i])[:5]])), 2),
            }
        entry["query_cosine"] = round(cos(model.encode(preprocess_text(q_a)), model.encode(preprocess_text(q_b))), 3)
        entry["attribute_median"] = round(float(np.median(attr)), 2)
        full_a = [value(by_id[i]) for i, _ in idx.ranked(q_a)[:5]]
        full_b = [value(by_id[i]) for i, _ in idx.ranked(q_b)[:5]]
        entry["full"] = {"top5_attr_mean_a": round(float(np.mean(full_a)), 2), "top5_attr_mean_b": round(float(np.mean(full_b)), 2)}
        polarity.append(entry)
    result["polarity"] = polarity

    # --- 3b. Kepekaan terhadap definisi label dan keterurutan hasil -----------
    # Label pembanding untuk landai/curam: tertil bagian paling curam (~1 km),
    # bukan tertil kemiringan rata-rata.
    steepest = sorted(float(r["steepest_grade_pct"]) for r in k143)
    s_low, s_high = steepest[len(steepest) // 3], steepest[(2 * len(steepest)) // 3]
    alt_rel = {
        "gentle": {r["id"] for r in k143 if float(r["steepest_grade_pct"]) <= s_low},
        "steep": {r["id"] for r in k143 if float(r["steepest_grade_pct"]) >= s_high},
    }
    sensitivity = {}
    for attr in ("gentle", "steep"):
        qs = [q for q, label, _ in ATTRIBUTE_QUERIES if label == attr]
        sensitivity[attr] = {"n": len(qs), "overlap_of_label_sets": len(alt_rel[attr] & relevant(k143, attr)),
                             "label_size": len(alt_rel[attr])}
        for key in ("dense", "fusion", "full"):
            main_p = [measures(run_method(idx, key, q), relevant(k143, attr))["p"] for q in qs]
            alt_p = [measures(run_method(idx, key, q), alt_rel[attr])["p"] for q in qs]
            sensitivity[attr][key] = {"p_label_rata_rata": round(float(np.mean(main_p)), 3),
                                      "p_label_paling_curam": round(float(np.mean(alt_p)), 3)}
    result["label_sensitivity"] = sensitivity

    # Keterurutan: Kendall tau antara posisi 10 hasil teratas dan atribut yang
    # diminta (1 = terurut sempurna ke arah yang diminta).
    order_attr = {
        "gentle": (lambda r: float(r["steepest_grade_pct"]), 1), "steep": (lambda r: float(r["steepest_grade_pct"]), -1),
        "easy": (points, 1), "hard": (points, -1),
        "short": (lambda r: float(r["naismith_duration_hour"]), 1), "long": (lambda r: float(r["naismith_duration_hour"]), -1),
    }
    taus = {key: [] for key in ("dense", "fusion", "full")}
    for query, label, _ in ATTRIBUTE_QUERIES:
        value, sign = order_attr[label]
        for key in taus:
            top = [rid for rid, _ in run_method(idx, key, query)[:10]]
            vals = [sign * value(by_id[rid]) for rid in top]
            tau = stats.kendalltau(range(len(vals)), vals).statistic
            taus[key].append(0.0 if tau != tau else float(tau))
    result["orderedness_tau_top10"] = {key: {"mean": round(float(np.mean(v)), 3), "min": round(min(v), 3)} for key, v in taus.items()}

    # --- 4. Empat skenario artikel lama, pada dua koleksi ---------------------
    idx39 = Index(k39, model)

    def scenario_rel(routes, code):
        if code == "S1":
            return {r["id"] for r in routes if r["difficulty"] == "mudah"}
        if code == "S2":
            gains = sorted(float(r["elevation_gain_m"]) for r in routes)
            cut = gains[(2 * len(gains)) // 3]
            return {r["id"] for r in routes if r["difficulty"] in ("sulit", "sangat sulit") and float(r["elevation_gain_m"]) >= cut}
        if code == "S3":
            return {r["id"] for r in routes if float(r["naismith_duration_hour"]) <= 3.0}
        text = lambda r: ((r.get("manual_description") or "") + " " + (r.get("description") or "")).lower()
        return {r["id"] for r in routes if re.search(r"sabana|savana|sunrise|matahari terbit", text(r))}

    scenarios = []
    for coll_name, routes, index in (("K39", k39, idx39), ("K143", k143, idx)):
        rmap = {r["id"]: r for r in routes}
        for code, query in OLD_SCENARIOS:
            rel = scenario_rel(routes, code)
            entry = {"collection": coll_name, "scenario": code, "query": query, "n_relevant": len(rel),
                     "intents": sorted(ss.detect_intents(query)), "methods": {}}
            if code == "S3":
                entry["n_strict_2_3_hours"] = sum(1 for r in routes if 2.0 <= float(r["naismith_duration_hour"]) <= 3.0)
            for key in ("tfidf", "bm25", "dense", "full"):
                ranking = run_method(index, key, query)
                m = measures(ranking, rel)
                m["p3"] = sum(1 for rid, _ in ranking[:3] if rid in rel) / 3
                m["top5"] = [{
                    "name": rmap[rid]["name"], "score": round(score, 4), "relevant": rid in rel,
                    "hours": rmap[rid]["naismith_duration_hour"], "km": rmap[rid]["distance_km"],
                    "gain": rmap[rid]["elevation_gain_m"], "grade": rmap[rid]["average_grade_pct"],
                    "difficulty": rmap[rid]["difficulty"],
                } for rid, score in ranking[:5]]
                if code == "S3":
                    m["p5_strict"] = sum(1 for rid, _ in ranking[:5] if 2.0 <= float(rmap[rid]["naismith_duration_hour"]) <= 3.0) / 5
                entry["methods"][key] = m
            scenarios.append(entry)
    result["old_scenarios"] = scenarios
    result["k39"] = {
        "routes": len(k39),
        "zero_gain": [r["name"] for r in k39 if float(r["elevation_gain_m"]) == 0],
        "over_60_km": [r["name"] for r in k39 if float(r["distance_km"]) > 60],
        "outside_java": [r["name"] for r in k39 if (r["province"] or "") in ("Bali",)],
        "naismith_min_max": [min(r["naismith_duration_hour"] for r in k39), max(r["naismith_duration_hour"] for r in k39)],
    }

    # --- 5. Waktu pencarian lokal (tanpa jaringan), per tahap -----------------
    timing = {"encode_ms": [], "rank_ms": []}
    sample = [q for q, _, _ in ATTRIBUTE_QUERIES[:10] + NAME_QUERIES[:5] + COMBINED_QUERIES[:5]]
    for query in sample * 3:
        t0 = time.perf_counter()
        q = idx.q_vec(query)
        t1 = time.perf_counter()
        ss.rank_routes(query, q, k143, idx.doc_vecs, idx.aspect_vecs)
        t2 = time.perf_counter()
        timing["encode_ms"].append((t1 - t0) * 1000)
        timing["rank_ms"].append((t2 - t1) * 1000)
    result["timing_local"] = {k: {"median": round(statistics.median(v), 1), "p95": round(float(np.percentile(v, 95)), 1), "n": len(v)}
                              for k, v in timing.items()}

    (HERE / "hasil.json").write_text(json.dumps(result, ensure_ascii=False, indent=1), encoding="utf-8")
    print(json.dumps(result["summary"], indent=1))
    print(json.dumps(result["wilcoxon_full_vs"], indent=1))
    print(json.dumps(result["polarity"], indent=1))
    print(json.dumps(result["by_style"], indent=1), result["intent_detection"])


if __name__ == "__main__":
    main()
