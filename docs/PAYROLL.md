# Perhitungan Payroll

Semua parameter berada di [`config/hris.php`](../config/hris.php). Angka di bawah
mengikuti aturan yang berlaku umum per 2025/2026 dan **disederhanakan untuk demonstrasi**.

## Urutan perhitungan

```
upah dasar      = gaji pokok + tunjangan tetap
upah lembur     = (upah dasar / 173) × jam upah lembur  [jika berhak]
bruto           = upah dasar + upah lembur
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

Metode: **disetahunkan sederhana**.

```
bruto setahun   = bruto bulanan × 12
biaya jabatan   = min(5% × bruto setahun, Rp 6.000.000)
iuran pensiun   = (JHT + JP karyawan) × 12
PTKP            = sesuai status (TK/0 … K/3)
PKP             = bruto − biaya jabatan − iuran − PTKP   (dibulatkan ke bawah ribuan)
pajak setahun   = tarif progresif × PKP
PPh 21 bulanan  = pajak setahun ÷ 12
```

Tarif progresif (UU HPP):

| Lapisan PKP | Tarif |
|---|---:|
| 0 – 60 jt | 5% |
| 60 – 250 jt | 15% |
| 250 – 500 jt | 25% |
| 500 jt – 5 M | 30% |
| > 5 M | 35% |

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
| PPh 21 | 880.675 |
| **Netto** | **14.328.851** |

Perhitungan PPh 21:

```
bruto setahun     = 15.750.000 × 12          = 189.000.000
biaya jabatan     = min(5% × 189 jt, 6 jt)   =   6.000.000
iuran JHT + JP    = (315.000 + 105.474) × 12 =   5.045.688
PTKP K/2                                     =  67.500.000
PKP               = 110.454.312 → 110.454.000
pajak             = 5% × 60.000.000          =   3.000.000
                  + 15% × 50.454.000         =   7.568.100
                  = 10.568.100 / 12          =     880.675
```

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

- Belum memakai skema **TER bulanan** (PMK 168/2023) dan penyesuaian pajak Desember.
- Premi yang dibayar perusahaan belum diperlakukan sebagai penghasilan bruto karyawan.
- Belum ada THR, bonus, atau tunjangan tidak tetap.
- Pembulatan mengikuti `round()` PHP untuk rupiah dan pembulatan ke bawah ribuan untuk PKP.

Untuk produksi, rumus ini perlu direview konsultan pajak dan disesuaikan dengan
peraturan yang berlaku pada tahun berjalan.
