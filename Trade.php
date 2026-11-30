<?php
// =====================================================================
// Trade.php  -  class untuk satu catatan trade
// Gaya penulisan sama kayak Modul 5 (OOP I):
//   - properti dibuat private (enkapsulasi), diakses lewat getter
//   - constructor promotion: deklarasi properti + isi nilainya sekaligus
// Class = "cetakan". Satu object Trade = satu catatan trade.
// =====================================================================
class Trade
{
    // Constructor = fungsi khusus yang otomatis jalan waktu "new Trade(...)".
    // Tulisan "private string $tanggal" di dalam kurung artinya:
    //   1) bikin properti private bernama $tanggal bertipe string
    //   2) langsung isi dengan nilai yang dikirim saat "new Trade(...)"
    // private = hanya bisa diakses dari dalam class ini. Dari luar harus lewat getter.
    // string = teks, float = angka desimal (tipe data, Modul 1).
    public function __construct(
        private string $tanggal,   // tanggal trade, contoh 2026-11-29
        private string $pair,      // instrumen, contoh GBPUSD / ETHUSD
        private string $arah,      // "Long" (buy) atau "Short" (sell)
        private float $entry,      // harga masuk
        private float $sl,         // harga stop loss
        private float $exit,       // harga keluar (saat posisi ditutup)
        private string $setup,    // level/setup, contoh POC, VAH, VAL
        private string $catatan   // catatan bebas
    ) {
        // Badan constructor kosong karena semua properti sudah diisi otomatis di atas.
    }

    // ----- GETTER: cara membaca properti private dari luar class -----
    // "$this" = object ini sendiri. "->" artinya "ambil properti/method".
    // ": string" / ": float" = tipe data yang dikembalikan method.
    public function getTanggal(): string { return $this->tanggal; }
    public function getPair(): string    { return $this->pair; }
    public function getArah(): string    { return $this->arah; }
    public function getEntry(): float    { return $this->entry; }
    public function getSl(): float       { return $this->sl; }
    public function getExit(): float     { return $this->exit; }
    public function getSetup(): string   { return $this->setup; }
    public function getCatatan(): string { return $this->catatan; }

    // Method = fungsi milik class. Ini menghitung hasil trade dalam satuan R.
    // R = untung/rugi dibagi jarak SL. Contoh: risiko 30 pip, untung 60 pip => +2R.
    public function hitungR(): float
    {
        // abs() = nilai mutlak (selalu positif). Ini jarak entry ke SL = 1R.
        $risiko = abs($this->entry - $this->sl);

        // Cegah pembagian dengan nol (kalau entry sama dengan SL).
        if ($risiko == 0) {
            return 0.0;
        }

        // Rumus profit beda antara Long dan Short (Modul 2 - if/else).
        if ($this->arah === "Long") {
            $profit = $this->exit - $this->entry;   // Long untung kalau harga naik
        } else {
            $profit = $this->entry - $this->exit;   // Short untung kalau harga turun
        }

        // round(angka, 2) = bulatkan 2 angka di belakang koma.
        return round($profit / $risiko, 2);
    }

    // Menentukan status trade dari hasil R.
    public function status(): string
    {
        $r = $this->hitungR();   // panggil method di atas
        if ($r > 0) {
            return "WIN";
        } elseif ($r < 0) {
            return "LOSS";
        } else {
            return "BE";         // BE = break even (impas)
        }
    }

    // Ubah object jadi array supaya bisa disimpan ke file JSON.
    public function keArray(): array
    {
        return [
            "tanggal" => $this->tanggal,
            "pair"    => $this->pair,
            "arah"    => $this->arah,
            "entry"   => $this->entry,
            "sl"      => $this->sl,
            "exit"    => $this->exit,
            "setup"   => $this->setup,
            "catatan" => $this->catatan,
        ];
    }
}
