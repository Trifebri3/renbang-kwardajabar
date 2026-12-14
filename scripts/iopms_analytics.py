#!/usr/bin/env python3
"""
IOPMS Data Science, NLP, Sentiment & Systems Thinking Engine
Bidang Perencanaan dan Pengembangan Gerakan Pramuka Kwarda Jawa Barat

Zero external dependencies (pure Python 3 stdlib) so it runs reliably
on both local development and production Linux servers.
"""

import json
import math
import re
import statistics
import sys
from collections import Counter

STOPWORDS_ID = {
    "yang", "dan", "di", "ke", "dari", "untuk", "pada", "dengan", "adalah",
    "ini", "itu", "dalam", "atau", "sebagai", "dapat", "akan", "juga", "oleh",
    "karena", "serta", "tersebut", "agar", "telah", "sudah", "masih", "belum",
    "tidak", "bukan", "ada", "lebih", "sangat", "antara", "melalui", "secara",
    "tahun", "kegiatan", "program", "pramuka", "kwarda", "jawa", "barat",
    "jabar", "bidang", "gerakan", "peserta", "pelaksanaan", "rencana",
    "kabupaten", "kota", "daerah", "kwartir", "cabang", "kwarcab", "rp",
}

POSITIVE_WORDS = {
    "berhasil", "selesai", "terlaksana", "lancar", "meningkat", "optimal",
    "efektif", "efisien", "sinergi", "tepat", "baik", "tuntas", "aktif",
    "antusias", "unggul", "maju", "sukses", "tercapai", "positif", "kuat",
    "solid", "kolaborasi", "inovasi", "mandiri", "prestasi", "lumpat",
}

NEGATIVE_WORDS = {
    "kendala", "terlambat", "hambatan", "kurang", "belum", "tertunda",
    "defisit", "masalah", "sulit", "minim", "batal", "rendah", "kosong",
    "macet", "lambat", "deviasi", "bengkak", "gagal", "ngorondang", "risiko",
}

NEGATIONS = {"tidak", "belum", "kurang", "bukan", "tanpa"}

DOMAIN_CLUSTERS = {
    "Pendidikan & Pelatihan SDM": {"diklat", "kursus", "kpd", "kmd", "kpl", "pelatihan", "pembina", "pelatih", "orientasi", "bimtek", "workshop", "kpdk", "ppim"},
    "Kelembagaan & Tata Kelola": {"rakerda", "rakorda", "akreditasi", "gudep", "organisasi", "tata", "kelola", "evaluasi", "renstra", "monitoring", "puslitbangda"},
    "Pengabdian, Bencana & Lingkungan": {"peduli", "bencana", "sigap", "rescue", "lingkungan", "gembbira", "masyarakat", "bakti", "sosial", "kesehatan", "lingkungan"},
    "Kehumasan, Digital & Data": {"digital", "pusdatin", "humas", "media", "informasi", "publikasi", "sistem", "data", "teknologi", "aplikasi"},
    "Kegiatan Muda, Kemah & Prestasi": {"jambore", "raimuna", "kemah", "lomba", "prestasi", "penggalang", "penegak", "pandega", "siaga", "garuda", "perkemahan"},
    "Kemitraan, Aset & Usaha": {"koperasi", "aset", "usaha", "kemitraan", "sponsor", "keuangan", "hibah", "nphd", "audit"},
}

KENDALA_THEMES = {
    "Pendanaan & Anggaran Hibah": {"anggaran", "dana", "biaya", "hibah", "pemda", "apbd", "keuangan", "pendanaan", "swadaya", "kas", "pembiayaan"},
    "SDM Pembina, Pelatih & Pengurus": {"sdm", "pembina", "pelatih", "kader", "andalan", "kompetensi", "kursus", "kmd", "kpd", "pelatihan", "tenaga"},
    "Sarana, Prasarana & Sekretariat": {"sarana", "prasarana", "sarpras", "sekretariat", "buper", "gedung", "fasilitas", "alat", "perlengkapan", "tempat"},
    "Koordinasi, Regulasi & Tata Kelola": {"koordinasi", "komunikasi", "jadwal", "tata", "kelola", "akreditasi", "gudep", "kwarran", "disdik", "izin", "sinkronisasi"},
    "Digitalisasi, Data & Pelaporan": {"data", "digital", "aplikasi", "sistem", "laporan", "administrasi", "pusdatin", "internet", "pendataan", "ayopramuka"},
    "Partisipasi & Minat Peserta": {"peserta", "minat", "aktif", "keaktifan", "sekolah", "siswa", "muda", "penegak", "penggalang", "siaga"},
}


def tokenize(text: str) -> list[str]:
    if not text:
        return []
    tokens = re.findall(r"[a-zA-Z0-9]{3,}", text.lower())
    return [t for t in tokens if t not in STOPWORDS_ID and not t.isdigit()]


def compute_tfidf(docs: list[list[str]]) -> list[dict[str, float]]:
    n_docs = len(docs)
    if n_docs == 0:
        return []
    df = Counter()
    for doc in docs:
        for term in set(doc):
            df[term] += 1

    vectors = []
    for doc in docs:
        tf = Counter(doc)
        total = len(doc) or 1
        vec = {}
        for term, count in tf.items():
            idf = math.log((n_docs + 1) / (df[term] + 1)) + 1.0
            vec[term] = (count / total) * idf
        vectors.append(vec)
    return vectors


def cosine_similarity(v1: dict[str, float], v2: dict[str, float]) -> float:
    if not v1 or not v2:
        return 0.0
    common = set(v1.keys()) & set(v2.keys())
    if not common:
        return 0.0
    dot = sum(v1[k] * v2[k] for k in common)
    norm1 = math.sqrt(sum(x * x for x in v1.values()))
    norm2 = math.sqrt(sum(x * x for x in v2.values()))
    if norm1 == 0 or norm2 == 0:
        return 0.0
    return dot / (norm1 * norm2)


def analyze_sentiment(texts: list[str]) -> dict:
    pos_hits = 0
    neg_hits = 0
    pos_terms = Counter()
    neg_terms = Counter()
    all_tokens = []

    for text in texts:
        raw_words = re.findall(r"[a-zA-Z]{2,}", (text or "").lower())
        all_tokens.extend(tokenize(text or ""))
        for idx, w in enumerate(raw_words):
            prev = raw_words[idx - 1] if idx > 0 else ""
            negated = prev in NEGATIONS
            if w in POSITIVE_WORDS:
                if negated:
                    neg_hits += 1
                    neg_terms[f"{prev} {w}"] += 1
                else:
                    pos_hits += 1
                    pos_terms[w] += 1
            elif w in NEGATIVE_WORDS:
                if negated:
                    pos_hits += 1
                else:
                    neg_hits += 1
                    neg_terms[w] += 1

    total = pos_hits + neg_hits
    if total == 0:
        score = 10.0
    else:
        score = round(((pos_hits - neg_hits) / total) * 100, 1)

    if score >= 25:
        label = "Positif / Optimis"
    elif score >= -10:
        label = "Netral / Stabil"
    else:
        label = "Perlu Perhatian"

    topic_counts = Counter(all_tokens)
    top_topics = [{"kata": k, "frekuensi": v} for k, v in topic_counts.most_common(10)]

    if total == 0:
        ringkasan = (
            "Narasi laporan dan catatan lapangan masih bersifat administratif/rencana awal. "
            "Tambahkan catatan realisasi dan hasil koordinasi agar analisis sentimen lapangan makin akurat."
        )
    elif score >= 25:
        ringkasan = (
            f"Secara umum sentimen pelaksanaan positif (skor {score:+.1f}). "
            "Banyak catatan menunjukkan progres lancar dan ketercapaian sesuai rencana."
        )
    elif score >= -10:
        ringkasan = (
            f"Sentimen pelaksanaan berada pada kondisi netral-stabil (skor {score:+.1f}). "
            "Sebagian program berjalan baik, namun tetap perlu mengawal kendala teknis di lapangan."
        )
    else:
        ringkasan = (
            f"Sentimen menunjukkan sinyal kewaspadaan (skor {score:+.1f}) karena munculnya kata kunci kendala/keterlambatan. "
            "Disarankan percepatan tindak lanjut koordinasi."
        )

    return {
        "score": score,
        "label": label,
        "positif_count": pos_hits,
        "negatif_count": neg_hits,
        "kata_positif": [k for k, _ in pos_terms.most_common(5)],
        "kata_risiko": [k for k, _ in neg_terms.most_common(5)],
        "top_topics": top_topics,
        "penjelasan_mudah": ringkasan,
    }


def linear_regression_forecast(trend: list[dict], current_year: int) -> dict:
    active_points = [t for t in trend if (t.get("pagu") or 0) > 0]
    if len(active_points) < 2:
        # Use current year baseline as anchor
        curr = next((t for t in trend if t.get("tahun") == current_year), None)
        curr_serapan = float(curr.get("serapan_pct", 0) if curr else 0)
        curr_progres = float(curr.get("progres", 0) if curr else 0)
        proj_serapan = min(100.0, round(curr_serapan + 15.0 if curr_serapan > 0 else 65.0, 1))
        proj_progres = min(100.0, round(curr_progres + 18.0 if curr_progres > 0 else 70.0, 1))
        return {
            "metode": "Proyeksi Baseline (Data Historis 1 Tahun Aktif)",
            "target_tahun": current_year + 1,
            "prediksi_serapan_persen": proj_serapan,
            "prediksi_progres_persen": proj_progres,
            "arah_tren": "Meningkat Moderat",
            "penjelasan_mudah": (
                f"Karena baru ada 1 tahun anggaran aktif (TA {current_year}), sistem memproyeksikan target realistis "
                f"TA {current_year + 1} pada kisaran {proj_serapan}% serapan anggaran dan {proj_progres}% capaian fisik "
                "dengan catatan pelaporan bidang dan Kwarcab berjalan rutin sejak Triwulan I."
            ),
        }

    xs = [float(p["tahun"]) for p in active_points]
    ys_serapan = [float(p.get("serapan_pct", 0)) for p in active_points]
    ys_progres = [float(p.get("progres", 0)) for p in active_points]

    def ols_predict(x_vals: list[float], y_vals: list[float], next_x: float) -> tuple[float, float]:
        x_mean = statistics.mean(x_vals)
        y_mean = statistics.mean(y_vals)
        denom = sum((x - x_mean) ** 2 for x in x_vals)
        if denom == 0:
            return y_mean, 0.0
        slope = sum((x - x_mean) * (y - y_mean) for x, y in zip(x_vals, y_vals)) / denom
        intercept = y_mean - slope * x_mean
        pred = max(0.0, min(100.0, intercept + slope * next_x))
        return round(pred, 1), round(slope, 2)

    next_year = current_year + 1
    pred_serapan, slope_s = ols_predict(xs, ys_serapan, float(next_year))
    pred_progres, slope_p = ols_predict(xs, ys_progres, float(next_year))

    arah = "Naik" if (slope_s + slope_p) > 0.5 else ("Stabil" if abs(slope_s + slope_p) <= 0.5 else "Menurun")

    return {
        "metode": "Regresi Linier Sederhana (OLS)",
        "target_tahun": next_year,
        "prediksi_serapan_persen": pred_serapan,
        "prediksi_progres_persen": pred_progres,
        "arah_tren": arah,
        "penjelasan_mudah": (
            f"Dari pola {len(active_points)} tahun aktif, tren kinerja bergerak {arah.lower()}. "
            f"Diperkirakan pada TA {next_year}, serapan anggaran mencapai {pred_serapan}% dan progres fisik {pred_progres}%."
        ),
    }


def detect_anomalies_and_efficiency(programs: list[dict]) -> dict:
    if not programs:
        return {
            "rata_efisiensi": 0.0,
            "anomali": [],
            "bidang_paling_efisien": None,
            "penjelasan_mudah": "Belum ada program kerja untuk dianalisis efisiensinya.",
        }

    # Aggregate per bidang
    by_bidang = {}
    for p in programs:
        b = p.get("bidang") or "Lainnya"
        if b not in by_bidang:
            by_bidang[b] = {"bidang": b, "pagu": 0, "serapan": 0, "progres_list": [], "kegiatan": 0, "selesai": 0}
        by_bidang[b]["pagu"] += int(p.get("pagu") or 0)
        by_bidang[b]["serapan"] += int(p.get("serapan") or 0)
        by_bidang[b]["progres_list"].append(float(p.get("progres") or 0))
        by_bidang[b]["kegiatan"] += int(p.get("kegiatan_count") or 0)
        by_bidang[b]["selesai"] += int(p.get("kegiatan_selesai") or 0)

    bidang_rows = []
    for b, row in by_bidang.items():
        serapan_pct = round((row["serapan"] / row["pagu"]) * 100, 1) if row["pagu"] > 0 else 0.0
        progres_pct = round(statistics.mean(row["progres_list"]), 1) if row["progres_list"] else 0.0
        gap = round(abs(serapan_pct - progres_pct), 1)
        efisiensi = round((progres_pct * 0.6) + (serapan_pct * 0.4) - (gap * 0.25), 1)
        bidang_rows.append({
            "bidang": b,
            "pagu": row["pagu"],
            "serapan_pct": serapan_pct,
            "progres_pct": progres_pct,
            "gap_poin": gap,
            "skor_efisiensi": max(0.0, efisiensi),
        })

    scores = [r["skor_efisiensi"] for r in bidang_rows]
    mean_score = statistics.mean(scores)
    stdev_score = statistics.stdev(scores) if len(scores) > 1 else 0.0

    anomali = []
    for r in bidang_rows:
        z = ((r["skor_efisiensi"] - mean_score) / stdev_score) if stdev_score > 0 else 0.0
        if r["gap_poin"] >= 20:
            anomali.append({
                "bidang": r["bidang"],
                "jenis": "Kesenjangan Keuangan vs Fisik",
                "detail": f"Serapan {r['serapan_pct']}% vs Progres Fisik {r['progres_pct']}% (selisih {r['gap_poin']} poin).",
                "saran_mudah": "Selaraskan pencairan SPJ/anggaran dengan bukti kegiatan fisik di lapangan.",
            })
        elif abs(z) >= 1.4 and r["skor_efisiensi"] < mean_score:
            anomali.append({
                "bidang": r["bidang"],
                "jenis": "Outlier Kinerja Rendah (Z-Score)",
                "detail": f"Skor efisiensi {r['skor_efisiensi']} berada jauh di bawah rata-rata organisasi ({round(mean_score, 1)}).",
                "saran_mudah": "Lakukan pendampingan khusus melalui Mode Operator atau rapat koordinasi.",
            })

    best = max(bidang_rows, key=lambda x: x["skor_efisiensi"]) if bidang_rows else None

    if all(r["serapan_pct"] == 0 and r["progres_pct"] == 0 for r in bidang_rows):
        penjelasan = (
            "Seluruh bidang masih berada pada fase awal (0% serapan & progres). "
            "Begitu laporan realisasi mulai masuk, deteksi anomali Z-Score otomatis menandai bidang yang paling efisien dan yang butuh percepatan."
        )
    else:
        penjelasan = (
            f"Rata-rata indeks efisiensi organisasi berada di angka {round(mean_score, 1)}/100. "
            + (f"Bidang paling seimbang saat ini adalah {best['bidang']} (skor {best['skor_efisiensi']}). " if best else "")
            + f"Ditemukan {len(anomali)} catatan kesenjangan/anomali yang perlu ditindaklanjuti."
        )

    return {
        "rata_efisiensi": round(mean_score, 1),
        "bidang_paling_efisien": best,
        "anomali": anomali[:5],
        "penjelasan_mudah": penjelasan,
    }


def detect_systems_thinking(programs: list[dict], kwarcab_submissions: list[dict]) -> dict:
    if len(programs) < 2:
        return {
            "program_serupa": [],
            "causal_loops": [],
            "penjelasan_mudah": "Minimal dibutuhkan 2 program kerja untuk memetakan irisan dan peluang sinergi lintas bidang.",
        }

    docs = []
    clusters_per_prog = []
    for p in programs:
        text = " ".join([
            str(p.get("nama_program") or ""),
            str(p.get("latar_belakang") or ""),
            " ".join(p.get("wilayahs") or []),
        ])
        tokens = tokenize(text)
        docs.append(tokens)
        token_set = set(tokens)
        matched_clusters = {
            cname for cname, cwords in DOMAIN_CLUSTERS.items() if token_set & cwords
        }
        clusters_per_prog.append(matched_clusters)

    vectors = compute_tfidf(docs)
    overlaps = []

    for i in range(len(programs)):
        for j in range(i + 1, len(programs)):
            p1, p2 = programs[i], programs[j]
            # Focus on cross-bidang or cross-program synergy
            sim = cosine_similarity(vectors[i], vectors[j])
            shared_clusters = clusters_per_prog[i] & clusters_per_prog[j]
            shared_wilayah = set(p1.get("wilayahs") or []) & set(p2.get("wilayahs") or [])
            shared_terms = sorted(list((set(docs[i]) & set(docs[j]))))[:4]

            combined_score = sim + (0.12 * len(shared_clusters)) + (0.08 if shared_wilayah else 0.0)
            if combined_score >= 0.20 or (len(shared_clusters) >= 1 and p1.get("bidang") != p2.get("bidang")):
                similarity_pct = min(98, int(round(combined_score * 100)))
                alasan_parts = []
                if shared_clusters:
                    alasan_parts.append("Fokus serumpun: " + ", ".join(sorted(shared_clusters)))
                if shared_terms:
                    alasan_parts.append("Kata kunci sama: " + ", ".join(shared_terms))
                if shared_wilayah:
                    alasan_parts.append("Lokasi sama: " + ", ".join(sorted(shared_wilayah)[:2]))

                gabung_pagu = int(p1.get("pagu") or 0) + int(p2.get("pagu") or 0)
                potensi_hemat = int(round(gabung_pagu * 0.12))

                overlaps.append({
                    "score": combined_score,
                    "similarity_pct": similarity_pct,
                    "program_a": p1.get("nama_program"),
                    "bidang_a": p1.get("bidang"),
                    "program_b": p2.get("nama_program"),
                    "bidang_b": p2.get("bidang"),
                    "alasan_irisan": " · ".join(alasan_parts) or "Kesamaan sasaran kegiatan",
                    "potensi_efisiensi_rp": potensi_hemat,
                    "rekomendasi_mudah": (
                        f"Sinergikan jadwal, narasumber, dan publikasi antara '{p1.get('nama_program')}' ({p1.get('bidang_kode')}) "
                        f"dengan '{p2.get('nama_program')}' ({p2.get('bidang_kode')}). "
                        + (f"Dengan pelaksanaan terpadu di wilayah yang sama, potensi efisiensi operasional diperkirakan ~Rp {potensi_hemat:,}".replace(",", ".") + " dan jangkauan peserta lebih optimal."
                           if potensi_hemat > 0 else "Pelaksanaan bersama akan menghindari duplikasi undangan Kwarcab.")
                    ),
                })

    overlaps.sort(key=lambda x: x["score"], reverse=True)
    top_overlaps = overlaps[:5]

    total_kwarcab = len({s.get("kwarcab_nama") for s in kwarcab_submissions if s.get("kwarcab_nama")})
    causal_loops = [
        {
            "judul": "1. Penguatan Sinergi Lintas Bidang (Mengurangi Duplikasi)",
            "dampak": f"Terdeteksi {len(top_overlaps)} pasangan program dengan kemiripan tinggi.",
            "penjelasan_mudah": (
                "Dalam Systems Thinking, dua bidang yang menggelar pelatihan atau rapat di bulan/lokasi berdekatan "
                "sering memanggil peserta Kwarcab yang sama. Menyatukan kalender kegiatan membuat anggaran perjalanan & logistik lebih hemat."
            ),
        },
        {
            "judul": "2. Keseimbangan Serapan Anggaran & Progres Fisik",
            "dampak": "Mencegah penumpukan SPJ di akhir tahun.",
            "penjelasan_mudah": (
                "Setiap kegiatan yang sudah selesai di lapangan harus langsung diikuti input realisasi di Mode Operator. "
                "Dengan demikian angka serapan keuangan selalu mencerminkan kerja nyata organisasi."
            ),
        },
        {
            "judul": "3. Umpan Balik Kwarda ↔ 27 Kwarcab",
            "dampak": f"Saat ini {total_kwarcab}/27 Kwarcab sudah terhubung di Layer Kwarcab.",
            "penjelasan_mudah": (
                "Perencanaan Kwarda akan jauh lebih tepat sasaran bila disinkronkan dengan usulan dan laporan realisasi dari 27 Kwarcab."
            ),
        },
    ]

    return {
        "program_serupa": top_overlaps,
        "causal_loops": causal_loops,
        "penjelasan_mudah": (
            f"Analisis kemiripan teks (TF-IDF & Cosine Similarity) menemukan {len(top_overlaps)} peluang sinergi program serupa antarbidang. "
            "Jika disatukan jadwal dan logistiknya, organisasi bisa lebih hemat biaya sekaligus memperbesar dampak ke peserta."
        ),
    }


def analyze_kwarcab(kwarcab_submissions: list[dict], year: int) -> dict:
    if not kwarcab_submissions:
        return {
            "total_kwarcab_melapor": 0,
            "kendala_terbesar": [],
            "nlp_sentiment": analyze_sentiment([]),
            "klaster_sinergi": [],
            "penjelasan_mudah": f"Belum ada data isian Kwarcab pada TA {year} untuk dianalisis.",
        }

    texts = []
    theme_hits: dict[str, dict] = {
        theme: {"tema": theme, "jumlah_kwarcab": 0, "kwarcab_list": [], "contoh": ""}
        for theme in KENDALA_THEMES
    }

    kwarcab_docs = []
    kwarcab_names = []
    for sub in kwarcab_submissions:
        kname = sub.get("kwarcab_nama") or "Kwarcab"
        kendala_txt = str(sub.get("kendala_teks") or "").strip()
        full_txt = str(sub.get("teks") or "").strip()
        combined = f"{kendala_txt} {full_txt}".strip()
        texts.append(combined)
        kwarcab_names.append(kname)
        kwarcab_docs.append(tokenize(combined))

        focus_text = kendala_txt if kendala_txt else full_txt
        focus_tokens = set(re.findall(r"[a-zA-Z0-9]{2,}", focus_text.lower()))
        for theme, keywords in KENDALA_THEMES.items():
            if focus_tokens & keywords:
                if kname not in theme_hits[theme]["kwarcab_list"]:
                    theme_hits[theme]["jumlah_kwarcab"] += 1
                    theme_hits[theme]["kwarcab_list"].append(kname)
                    if not theme_hits[theme]["contoh"] and focus_text:
                        theme_hits[theme]["contoh"] = focus_text[:180]

    total_subs = len(kwarcab_submissions)
    unique_kwarcab = len(set(kwarcab_names))
    kendala_ranked = [
        {
            "tema": v["tema"],
            "jumlah_kwarcab": v["jumlah_kwarcab"],
            "persentase": round((v["jumlah_kwarcab"] / max(1, unique_kwarcab)) * 100, 1),
            "kwarcab_sampel": v["kwarcab_list"][:6],
            "contoh": v["contoh"],
        }
        for v in theme_hits.values()
        if v["jumlah_kwarcab"] > 0
    ]
    kendala_ranked.sort(key=lambda x: x["jumlah_kwarcab"], reverse=True)

    # Systems thinking: klaster Kwarcab dengan kebutuhan/fokus serupa
    klaster_sinergi = []
    for tema_item in kendala_ranked[:3]:
        if tema_item["jumlah_kwarcab"] >= 2:
            klaster_sinergi.append({
                "fokus": tema_item["tema"],
                "jumlah_kwarcab": tema_item["jumlah_kwarcab"],
                "kwarcab_terkait": tema_item["kwarcab_sampel"],
                "rekomendasi_mudah": (
                    f"Sebanyak {tema_item['jumlah_kwarcab']} Kwarcab ({', '.join(tema_item['kwarcab_sampel'][:3])}"
                    + (" dll." if len(tema_item['kwarcab_sampel']) > 3 else "")
                    + f") menghadapi isu serupa di bidang {tema_item['tema']}. "
                    "Kwarda dapat menyelenggarakan 1 program pendampingan/klinik terpadu lintas Kwarcab agar lebih hemat biaya dan cepat tuntas."
                ),
            })

    sentiment = analyze_sentiment(texts)
    top_kendala = kendala_ranked[0]["tema"] if kendala_ranked else "Belum teridentifikasi"

    penjelasan = (
        f"Dari {unique_kwarcab} Kwarcab ({total_subs} jawaban) pada TA {year}, "
        + (f"kendala paling dominan adalah '{top_kendala}' (disebut oleh {kendala_ranked[0]['jumlah_kwarcab']} Kwarcab / {kendala_ranked[0]['persentase']}%). "
           if kendala_ranked else "belum ditemukan kendala dominan pada isian teks. ")
        + f"Sentimen umum jawaban Kwarcab berada pada kategori {sentiment['label']} (skor {sentiment['score']:+.1f})."
    )

    return {
        "total_kwarcab_melapor": unique_kwarcab,
        "total_jawaban": total_subs,
        "kendala_terbesar": kendala_ranked,
        "nlp_sentiment": sentiment,
        "klaster_sinergi": klaster_sinergi,
        "penjelasan_mudah": penjelasan,
    }


def main():
    raw = sys.stdin.read()
    if not raw.strip():
        print(json.dumps({"error": "Empty input"}))
        return

    payload = json.loads(raw)
    year = int(payload.get("tahun") or 2026)
    programs = payload.get("programs") or []
    koordinasi = payload.get("koordinasi") or []
    kwarcab_submissions = payload.get("kwarcab_submissions") or []
    trend_by_year = payload.get("trend_by_year") or []

    texts = []
    for p in programs:
        texts.append(f"{p.get('nama_program', '')} {p.get('latar_belakang', '')}")
    for k in koordinasi:
        texts.append(f"{k.get('judul', '')} {k.get('kendala', '')} {k.get('tindak_lanjut', '')}")
    for s in kwarcab_submissions:
        texts.append(str(s.get("teks") or ""))

    result = {
        "engine": "python-data-science-nlp-v1",
        "nlp_sentiment": analyze_sentiment(texts),
        "forecast": linear_regression_forecast(trend_by_year, year),
        "efficiency_anomalies": detect_anomalies_and_efficiency(programs),
        "systems_thinking": detect_systems_thinking(programs, kwarcab_submissions),
        "kwarcab_analytics": analyze_kwarcab(kwarcab_submissions, year),
    }

    print(json.dumps(result, ensure_ascii=False))


if __name__ == "__main__":
    main()
