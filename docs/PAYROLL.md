# Perhitungan Payroll

Semua parameter berada di [`config/hris.php`](../config/hris.php). Angka di bawah
mengikuti aturan yang berlaku umum per 2025/2026 dan **disederhanakan untuk demonstrasi**.

## Urutan perhitungan

```
upah dasar      = gaji pokok + tunjangan tetap
upah lembur     = (upah dasar / 173) × jam upah lembur  [jika berhak]
THR + bonus     = penghasilan tidak tetap periode ini (tabel payroll_additions)
bruto           = upah dasar + upah lembur + THR + bonus
potongan        = BPJS Kesehatan + JHT + JP + PPh 21
netto           = bruto − potongan
beban perusahaan= bruto + BPJS Kesehatan + JHT + JP + JKK + JKM (bagian perusahaan)
```

## 1. Lembur

- Upah per jam = **upah dasar ÷ 173** (angka 173 = 25 hari × 7 jam, kebiasaan payroll Indonesia).
- Jam kerja pertama dikali **1,5**; jam berikutnya dikali **2**.
- Contoh 2,5 jam lembur: `1,5 + (1,5 × 2) = 4,5` jam upah.

Contoh: gaji pokok 9.500.000 + tunjangan 1.250.000 = 10.750.000
→ `10.750.000 / 173 × 4,5 = Rp 279.624`

Hanya pengajuan berstatus **approved** yang dihitung, dan hanya untuk karyawan
dengan `overtime_eligible = true`.

## 2. BPJS

| Komponen | Karyawan | Perusahaan | Cap upah |
|---|---:|---:|---:|
| Kesehatan | 1% | 4% | Rp 12.000.000 |
| JHT | 2% | 3,7% | — |
| JP | 1% | 2% | Rp 10.547.400 |
| JKK | — | 0,24%–1,27% | — |
| JKM | — | 0,3% | — |

JKK mengikuti `risk_ratio` karyawan (0,24% untuk kantor; 0,54% untuk driver).

## 3. PPh 21

Metode mengikuti PP 58/2023 jo. PMK 168/2023 (tabel di `config/ter.php`, dimuat dari
Lampiran A/B/C PP 58/2023):

```
Januari-November : PPh 21 = tarif TER (sesuai kategori PTKP) x bruto sebulan
Desember         : pajak setahun (tarif progresif Pasal 17 atas PKP setahun)
                   dikurangi PPh 21 yang sudah dipotong Januari-November
```

Kategori TER: **A** = TK/0, TK/1, K/0; **B** = TK/2, TK/3, K/1, K/2; **C** = K/3.
Setahun penuh (untuk Desember):

```
biaya jabatan   = min(5% x bruto setahun, Rp 6.000.000)
iuran pensiun   = JHT + JP karyawan setahun
PKP             = bruto − biaya jabatan − iuran − PTKP   (dibulatkan ke bawah ribuan)
```

Tarif progresif (UU HPP):

| Lapisan PKP | Tarif |
|---|---:|
| 0 – 60 jt | 5% |
| 60 – 250 jt | 15% |
| 250 – 500 jt | 25% |
| 500 jt – 5 M | 30% |
| > 5 M | 35% |

### THR dan penghasilan tidak tetap

HR menambahkannya per karyawan per periode di halaman detail periode
(tabel `payroll_additions`: THR, bonus, tunjangan tidak tetap), lalu
memproses payroll. Nominal saran THR dihitung dari masa kerja:
≥12 bulan = 1 bulan upah (pokok + tunjangan tetap); 1–11 bulan
proporsional `masa/12 × upah sebulan`; <1 bulan = Rp0 (PP 36/2021).
THR dan bonus termasuk bruto bulan dibayar sehingga terpotong TER pada
bulan itu dan masuk rekonsiliasi Desember; dasar BPJS tidak berubah
(tetap upah pokok + tunjangan tetap). Periode yang sudah `closed`
tidak menerima tambahan.

## 4. Contoh lengkap (slip November 2026)

Karyawan: **Aditya Nugroho**, IT Manager, status **K/2**.

| Komponen | Jumlah |
|---|---:|
| Gaji pokok | 14.000.000 |
| Tunjangan tetap | 1.750.000 |
| **Bruto** | **15.750.000** |
| BPJS Kesehatan karyawan (1% × cap 12 jt) | 120.000 |
| JHT karyawan (2%) | 315.000 |
| JP karyawan (1% × cap 10.547.400) | 105.474 |
| PPh 21 (TER kategori B untuk bruto 15,75 jt = 6%) | 945.000 |
| **Netto** | **14.264.526** |

Perhitungan PPh 21 November memakai TER, bukan tarif progresif langsung:

```
status K/2 -> kategori B, bruto 15.750.000 masuk bracket 14,95 jt - 16,4 jt (6%)
PPh 21 November = 6% x 15.750.000 = 945.000
```

Pada bulan Desember, slip karyawan yang sama direkonsiliasi setahun: pajak setahun
Rp10.568.100 dikurangi yang sudah dipotong Januari-November (semuanya sudah memakai TER).
Di data demo Desember 2026 hasilnya Rp173.100 untuk karyawan ini.

Kontribusi perusahaan:

```
BPJS Kesehatan 4% × 12 jt = 480.000
JHT 3,7%                  = 582.750
JP 2% × cap               = 210.948
JKK 0,24%                 =  37.800
JKM 0,3%                  =  47.250
Total beban perusahaan    = 17.108.748
```

## 5. Batasan

- Periode yang sudah **closed** tidak dihitung ulang (termasuk PPh 21-nya) — kunci permanen memang disengaja.
- Premi yang dibayar perusahaan belum diperlakukan sebagai penghasilan bruto karyawan.
- Belum ada THR, bonus, atau tunjangan tidak tetap.
- Pembulatan mengikuti `round()` PHP untuk rupiah dan pembulatan ke bawah ribuan untuk PKP.

Untuk produksi, rumus ini perlu direview konsultan pajak dan disesuaikan dengan
peraturan yang berlaku pada tahun berjalan.
