<?php

class Trade
{
    public function __construct(
        private string $tanggal,   // tanggal trade, contoh 2026-11-29
        private string $pair,      // instrumen, contoh GBPUSD / ETHUSD
        private string $arah,      // "Long" (buy) atau "Short" (sell)
        private float $entry,      // harga masuk
        private float $sl,         // harga stop loss
        private float $exit,       // harga keluar (saat posisi ditutup)
        private string $setup,     // level/setup, contoh POC, VAH, VAL
        private string $catatan    // catatan bebas
    ) {
    }

    public function getTanggal(): string { return $this->tanggal; }
    public function getPair(): string    { return $this->pair; }
    public function getArah(): string    { return $this->arah; }
    public function getEntry(): float    { return $this->entry; }
    public function getSl(): float       { return $this->sl; }
    public function getExit(): float     { return $this->exit; }
    public function getSetup(): string   { return $this->setup; }
    public function getCatatan(): string { return $this->catatan; }


    public function hitungR(): float
    {
        $risiko = abs($this->entry - $this->sl);

        if ($risiko == 0) {
            return 0.0;
        }
        if ($this->arah === "Long") {
            $profit = $this->exit - $this->entry;
        } else {
            $profit = $this->entry - $this->exit;
        }


        return round($profit / $risiko, 2);
    }

    public function status(): string
    {
        $r = $this->hitungR(); 
        if ($r > 0) {
            return "WIN";
        } elseif ($r < 0) {
            return "LOSS";
        } else {
            return "BE";
        }
    }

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