# Eksperimen evaluasi ulang pencarian RuteStrip

Skrip dan keluaran eksperimen untuk evaluasi ulang pencarian jalur pendakian pada
143 jalur (dataset v2.1 di folder `dataset/`) dan 39 jalur masa penelitian sebelumnya
(folder `kaggle_dataset/`, tag git `penelitian-39-jalur`).

## Isi

| Berkas | Isi |
|---|---|
| `run_eksperimen.py` | Menjalankan seluruh eksperimen dan menulis `hasil.json`. Daftar 52 kalimat uji dan aturan label relevansi ada di bagian atas berkas ini. |
| `hasil.json` | Keluaran: hasil per kalimat uji, ringkasan per kelompok, uji Wilcoxon dan randomisasi, korelasi skor SBERT dengan statistik jalur, kepekaan label, empat skenario artikel sebelumnya, dan waktu proses. |
| `versi_gpx.json` | Statistik 61 jalur sebelum dan sesudah perapian rekaman GPX (versi 1 dan versi aktif), dihitung dengan `python/processor.py`. |
| `buat_gambar.py` | Membuat gambar di folder `gambar/` dari dua berkas JSON di atas. |

## Menjalankan ulang

Dari folder ini, dengan paket di `python/requirements.txt` ditambah `scipy`,
`scikit-learn`, dan `matplotlib`:

```bash
python run_eksperimen.py
python buat_gambar.py
```

Peringkat dihitung oleh `python/search_scoring.py`, modul yang sama dengan yang dipakai
situs. Label relevansi diturunkan dari statistik GPX dan metadata lokasi, bukan dari
penilai manusia. Waktu proses di `hasil.json` bergantung pada perangkat.
