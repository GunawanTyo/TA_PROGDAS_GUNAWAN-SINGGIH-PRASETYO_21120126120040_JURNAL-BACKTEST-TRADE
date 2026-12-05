<?php
// =====================================================================
// JURNAL TRADING SIMPEL (Tugas Akhir)
// Modul yang dipakai:
//   Modul 1 = variabel, tipe data, array
//   Modul 2 = pengkondisian (if / elseif / else)
//   Modul 3 = perulangan (for)
//   Modul 4 = function
//   Modul 5 = OOP I (class Trade di file Trade.php, dipanggil pakai require_once)
//   Modul 7 = stack (tambah = array_push, tombol Undo = array_pop)
//   Modul 8 = GUI (form + tabel + kartu statistik pakai HTML & CSS)
// =====================================================================

// Panggil file Trade.php supaya class Trade
require_once "Trade.php";


// ---------------------------------------------------------------------
// BAGIAN 1: FUNCTION  (Modul 4)
// ---------------------------------------------------------------------

// Lokasi file penyimpanan data. __DIR__ = folder tempat index.php berada,
// jadi data.json otomatis dibuat di folder yang sama.
const FILE_DATA = __DIR__ . "/data.json";

// Baca semua trade dari file. Hasilnya: array berisi array data trade.
function muatData(): array
{
    // Kalau file belum ada (belum pernah simpan), kembalikan array kosong.
    if (!file_exists(FILE_DATA)) {
        return [];
    }
    // file_get_contents = baca isi file jadi teks.
    // json_decode(..., true) = ubah teks JSON jadi array PHP.
    $isi = json_decode(file_get_contents(FILE_DATA), true);

    // Kalau hasilnya bukan array (file rusak/kosong), pakai array kosong.
    return is_array($isi) ? $isi : [];
}

// Simpan array data ke file JSON.
function simpanData(array $data): void
{
    file_put_contents(FILE_DATA, json_encode($data, JSON_PRETTY_PRINT));
}

function buatTrade(array $r): Trade
{
    // (float) = paksa nilainya jadi angka desimal.
    return new Trade(
        $r["tanggal"], $r["pair"], $r["arah"],
        (float) $r["entry"], (float) $r["sl"], (float) $r["exit"],
        $r["setup"], $r["catatan"]
    );
}

// Hitung statistik dari kumpulan object Trade (Modul 3 - for).
function hitungStatistik(array $daftarTrade): array
{
    $total    = count($daftarTrade);
    $win      = 0;
    $loss     = 0;
    $be       = 0;
    $totalR   = 0.0;
    $terbaik  = 0.0;
    $terburuk = 0.0;

    for ($i = 0; $i < $total; $i++) {
        $t = $daftarTrade[$i];
        $r = $t->hitungR();
        $totalR += $r;

        // Hitung jumlah menang/kalah/impas
        if ($t->status() === "WIN") {
            $win++;  
        } elseif ($t->status() === "LOSS") {
            $loss++;
        } else {
            $be++;
        }

        // Cari trade terbaik
        if ($r > $terbaik) {
            $terbaik = $r;
        }
        if ($r < $terburuk) {
            $terburuk = $r;
        }
    }

    $winrate = $total > 0 ? round($win / $total * 100, 1) : 0;
    $rataR   = $total > 0 ? round($totalR / $total, 2) : 0;

    // Kembalikan semua hasil dalam satu array
    return [
        "total"    => $total,
        "win"      => $win,
        "loss"     => $loss,
        "be"       => $be,
        "winrate"  => $winrate,
        "totalR"   => round($totalR, 2),
        "rataR"    => $rataR,
        "terbaik"  => $terbaik,
        "terburuk" => $terburuk,
    ];
}

// Dipakai tiap menampilkan teks buatan user ke HTML (sama kayak Modul 5 & 7).
function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, "UTF-8");
}

// Ambil input angka dari form. Terima "1,2345" maupun "1.2345".
// Kembalikan null kalau bukan angka.
function ambilAngka(string $nama): ?float
{
    $teks = trim($_POST[$nama] ?? ""); 
    $teks = str_replace(",", ".", $teks);   
    return is_numeric($teks) ? (float) $teks : null;
}


// ---------------------------------------------------------------------
// BAGIAN 2: LOGIKA UTAMA
// ---------------------------------------------------------------------

$daftarSetup = ["POC", "VAH", "VAL", "VWAP", "SNR", "Lainnya"];

$error = ""; 

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Ambil nilai "aksi" dari tombol yang ditekan: "tambah" atau "undo".
    $aksi = $_POST["aksi"] ?? "";

    if ($aksi === "tambah") {
        // ----- Ambil & bersihkan input dari form -----
        $tanggal = trim($_POST["tanggal"] ?? "");
        $pair    = strtoupper(trim($_POST["pair"] ?? ""));
        $arah    = $_POST["arah"] ?? "";
        $setup   = $_POST["setup"] ?? "";
        $catatan = trim($_POST["catatan"] ?? "");
        $entry   = ambilAngka("entry");
        $sl      = ambilAngka("sl");
        $exit    = ambilAngka("exit");

        if ($tanggal === "" || $pair === "") {
            $error = "Tanggal dan pair wajib diisi.";
        } elseif ($arah !== "Long" && $arah !== "Short") {
            $error = "Pilih arah Long atau Short.";
        } elseif ($entry === null || $sl === null || $exit === null) {
            $error = "Entry, SL, dan Exit harus berupa angka.";
        } elseif ($entry == $sl) {
            $error = "Entry tidak boleh sama dengan SL (risiko jadi 0).";
        } elseif ($arah === "Long" && $sl >= $entry) {
            $error = "Untuk Long, SL harus di bawah entry.";
        } elseif ($arah === "Short" && $sl <= $entry) {
            $error = "Untuk Short, SL harus di atas entry.";
        } elseif (!in_array($setup, $daftarSetup, true)) {
            $error = "Pilih setup dari daftar.";
        } else {
          
            $trade = new Trade($tanggal, $pair, $arah, $entry, $sl, $exit, $setup, $catatan);

            $data = muatData();             
            array_push($data, $trade->keArray());  
            simpanData($data);                     

            header("Location: index.php");
            exit; 
        }

    } elseif ($aksi === "undo") {

        $data = muatData();
        if (count($data) > 0) {   
            array_pop($data);      
            simpanData($data);
        }
    }
}


// ---------------------------------------------------------------------
// BAGIAN 3: SIAPKAN DATA UNTUK DITAMPILKAN
// ---------------------------------------------------------------------

$dataMentah  = muatData();   
$daftarTrade = [];          

// Ubah tiap baris array jadi object Trade
for ($i = 0; $i < count($dataMentah); $i++) {
    array_push($daftarTrade, buatTrade($dataMentah[$i]));
}
$stat = hitungStatistik($daftarTrade);

$nilai = [
    "tanggal" => $_POST["tanggal"] ?? date("Y-m-d"),  
    "pair"    => $_POST["pair"] ?? "",
    "arah"    => $_POST["arah"] ?? "Long",
    "entry"   => $_POST["entry"] ?? "",
    "sl"      => $_POST["sl"] ?? "",
    "exit"    => $_POST["exit"] ?? "",
    "setup"   => $_POST["setup"] ?? "POC",
    "catatan" => $_POST["catatan"] ?? "",
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jurnal Trading</title>
        <style>
        :root {
            --bg: #f5efe6;              /* warna latar halaman 
            --gambar: url("woylahcik.png"); /* gambar latar. Ganti none kalau mau polos */
            --pembungkus: rgba(255, 255, 255, 0.86); /* warna kotak besar di belakang kartu */
            --garis-pembungkus: #c8b6a6; /* warna border kotak besar */
            --judul: #3e2723;           /* warna judul (coklat tua) */
            --kartu: #ffffff;           /* warna kotak/kartu (putih bersih) */
            --teks: #3e2723;            /* warna teks utama */
            --teks-redup: #795548;      /* warna teks kecil/keterangan (coklat kalem) */
            --garis: #e6ddd3;           /* garis pinggir kartu */
            --garis-input: #c8b6a6;     /* garis pinggir kolom input */
            --garis-tabel: #efe8e0;     /* garis antar baris tabel */
            --header-tabel: #f7f2ec;    /* latar baris judul tabel */

            --utama: #6d4c41;           /* tombol Simpan trade (coklat kopi) */
            --utama-hover: #4e342e;     /* tombol Simpan saat disorot mouse */
            --undo: #ede4db;            /* tombol Undo (krem kecoklatan) */
            --undo-hover: #dfd2c4;      /* tombol Undo saat disorot mouse */

            --win: #15803d;             /* teks WIN / profit */
            --loss: #b91c1c;            /* teks LOSS */
            --be: #8d6e63;              /* teks BE (impas) */

            --error-bg: #fde8e8;        /* latar kotak error */
            --error-teks: #8a1c1c;      /* teks kotak error */
            --error-garis: #c62828;     /* garis kiri kotak error */
        }

        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px 14px; font-family: "Segoe UI", Arial, sans-serif; background-color: var(--bg); background-image: var(--gambar); background-size: cover; background-position: center; background-attachment: fixed; color: var(--teks); }
        .wrap { max-width: 1000px; margin: 0 auto; padding: 24px; background: var(--pembungkus); border: 2px solid var(--garis-pembungkus); border-radius: 14px; }
        h1 { margin: 0 0 4px; font-size: 1.6rem; color: var(--judul); }
        h2 { margin: 0 0 12px; font-size: 1.1rem; color: var(--judul); }
        .sub { margin: 0 0 20px; color: var(--teks-redup); font-size: .92rem; }

        /* Kartu statistik: grid otomatis, minimal 130px per kartu */
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; margin-bottom: 20px; }
        .stat { background: var(--kartu); border: 1px solid var(--garis); border-radius: 8px; padding: 12px 14px; }
        .stat span { display: block; font-size: .8rem; color: var(--teks-redup); }
        .stat strong { font-size: 1.35rem; }

        .box { background: var(--kartu); border: 1px solid var(--garis); border-radius: 8px; padding: 18px; margin-bottom: 20px; }

        /* Form: beberapa kolom di layar lebar, otomatis jadi 1 kolom di HP */
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; }
        label { display: block; font-size: .85rem; font-weight: 600; margin-bottom: 4px; }
        input, select, textarea { width: 100%; padding: 8px 10px; border: 1px solid var(--garis-input); border-radius: 6px; font-size: .95rem; font-family: inherit; }
        .full { grid-column: 1 / -1; }

        button { padding: 9px 18px; border: none; border-radius: 6px; font-size: .95rem; font-weight: 600; cursor: pointer; }
        .btn-simpan { background: var(--utama); color: #fff; }
        .btn-simpan:hover { background: var(--utama-hover); }
        .btn-undo { background: var(--undo); color: var(--teks); }
        .btn-undo:hover { background: var(--undo-hover); }

        .error { background: var(--error-bg); color: var(--error-teks); border-left: 4px solid var(--error-garis); padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }

        /* Tabel: dibungkus div supaya bisa digeser di HP */
        .tabel-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: .9rem; }
        th, td { padding: 8px 10px; text-align: left; border-bottom: 1px solid var(--garis-tabel); white-space: nowrap; }
        th { background: var(--header-tabel); }
        td.catatan { white-space: normal; min-width: 140px; }

        /* Warna status: hijau menang, merah kalah, abu impas */
        .win { color: var(--win); font-weight: 700; }
        .loss { color: var(--loss); font-weight: 700; }
        .be { color: var(--be); font-weight: 700; }
        .kosong { color: var(--teks-redup); padding: 12px 0; }
    </style>
</head>
<body>
<div class="wrap">

    <h1>Jurnal Trading</h1>
    <p class="sub">Catat trade, lihat hasilnya dalam R, pantau win rate.</p>

    <!-- ===== KARTU STATISTIK ===== -->
    <div class="stats">
        <div class="stat"><span>Total trade</span><strong><?= $stat["total"] ?></strong></div>
        <div class="stat"><span>Win rate</span><strong><?= $stat["winrate"] ?>%</strong></div>
        <div class="stat"><span>Win / Loss / BE</span><strong><?= $stat["win"] ?> / <?= $stat["loss"] ?> / <?= $stat["be"] ?></strong></div>
        <div class="stat"><span>Total R</span><strong><?= sprintf("%+.2f", $stat["totalR"]) ?></strong></div>
        <div class="stat"><span>Rata-rata R</span><strong><?= sprintf("%+.2f", $stat["rataR"]) ?></strong></div>
        <div class="stat"><span>Terbaik</span><strong><?= sprintf("%+.2f", $stat["terbaik"]) ?>R</strong></div>
        <div class="stat"><span>Terburuk</span><strong><?= sprintf("%+.2f", $stat["terburuk"]) ?>R</strong></div>
    </div>

    <!-- ===== FORM INPUT TRADE ===== -->
    <div class="box">
        <h2>Tambah trade</h2>

        <!-- Tampilkan kotak error hanya kalau $error tidak kosong (Modul 2) -->
        <?php if ($error !== ""): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- method="post" = data dikirim ke PHP lewat $_POST -->
        <form method="post">
            <div class="form-grid">
                <div>
                    <label for="tanggal">Tanggal</label>
                    <input type="date" id="tanggal" name="tanggal" value="<?= e($nilai["tanggal"]) ?>">
                </div>
                <div>
                    <label for="pair">Pair</label>
                    <input type="text" id="pair" name="pair" placeholder="GBPUSD" value="<?= e($nilai["pair"]) ?>">
                </div>
                <div>
                    <label for="arah">Arah</label>
                    <select id="arah" name="arah">
                        <option value="Long"  <?= $nilai["arah"] === "Long"  ? "selected" : "" ?>>Long (buy)</option>
                        <option value="Short" <?= $nilai["arah"] === "Short" ? "selected" : "" ?>>Short (sell)</option>
                    </select>
                </div>
                <div>
                    <label for="setup">Setup / level</label>
                    <select id="setup" name="setup">
                        <!-- Perulangan for: bikin satu <option> untuk tiap item di $daftarSetup (Modul 3) -->
                        <?php for ($i = 0; $i < count($daftarSetup); $i++): ?>
                            <option value="<?= e($daftarSetup[$i]) ?>" <?= $nilai["setup"] === $daftarSetup[$i] ? "selected" : "" ?>><?= e($daftarSetup[$i]) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label for="entry">Entry</label>
                    <input type="text" id="entry" name="entry" inputmode="decimal" value="<?= e($nilai["entry"]) ?>">
                </div>
                <div>
                    <label for="sl">Stop loss</label>
                    <input type="text" id="sl" name="sl" inputmode="decimal" value="<?= e($nilai["sl"]) ?>">
                </div>
                <div>
                    <label for="exit">Exit</label>
                    <input type="text" id="exit" name="exit" inputmode="decimal" value="<?= e($nilai["exit"]) ?>">
                </div>
                <div class="full">
                    <label for="catatan">Catatan</label>
                    <textarea id="catatan" name="catatan" rows="2"><?= e($nilai["catatan"]) ?></textarea>
                </div>
            </div>
            <!-- name="aksi" value="tambah" -> PHP tahu tombol ini yang ditekan -->
            <p><button type="submit" name="aksi" value="tambah" class="btn-simpan">Simpan trade</button></p>
        </form>
    </div>

    <!-- ===== TABEL RIWAYAT ===== -->
    <div class="box">
        <h2>Riwayat trade</h2>

        <?php if ($stat["total"] === 0): ?>
            <!-- Jurnal masih kosong -->
            <p class="kosong">Belum ada trade. Isi form di atas lalu klik Simpan trade.</p>
        <?php else: ?>
            <div class="tabel-wrap">
                <table>
                    <tr>
                        <th>#</th><th>Tanggal</th><th>Pair</th><th>Arah</th><th>Setup</th>
                        <th>Entry</th><th>SL</th><th>Exit</th><th>Hasil</th><th>Status</th><th>Catatan</th>
                    </tr>
                    <?php
                    // Perulangan for dari belakang: mulai dari trade terakhir ($total - 1)
                    // turun sampai 0, jadi trade terbaru tampil paling atas (Modul 3).
                    for ($i = $stat["total"] - 1; $i >= 0; $i--):
                        $t = $daftarTrade[$i];             
                        $r = $t->hitungR();                   
                        $kelas = strtolower($t->status());    
                    ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($t->getTanggal()) ?></td>
                        <td><?= e($t->getPair()) ?></td>
                        <td><?= e($t->getArah()) ?></td>
                        <td><?= e($t->getSetup()) ?></td>
                        <td><?= $t->getEntry() ?></td>
                        <td><?= $t->getSl() ?></td>
                        <td><?= $t->getExit() ?></td>
                        <td class="<?= $kelas ?>"><?= sprintf("%+.2f", $r) ?>R</td>
                        <td class="<?= $kelas ?>"><?= $t->status() ?></td>
                        <td class="catatan"><?= e($t->getCatatan()) ?></td>
                    </tr>
                    <?php endfor; ?>
                </table>
            </div>

            <form method="post" style="margin-top:14px"
                  onsubmit="return confirm('Hapus trade terakhir?');">
                <button type="submit" name="aksi" value="undo" class="btn-undo">Undo trade terakhir</button>
                <div style="margin-top:14px">
            </div>
        </form>
            </form>
        <?php endif; ?>
    </div>

</div>
</body>
</html>
