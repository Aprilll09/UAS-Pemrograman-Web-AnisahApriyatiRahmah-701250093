<?php

class ItemBelanja
{
    private string $kode;
    private string $nama;
    private string $kategori;
    private int $harga;
    private int $jumlah;

    public function __construct(string $kode, string $nama, string $kategori, int $harga, int $jumlah)
    {
        $this->kode = strtoupper(trim($kode));
        $this->nama = trim($nama);
        $this->kategori = strtolower(trim($kategori));
        $this->harga = $harga;
        $this->jumlah = $jumlah;
    }

    public function getKode(): string
    {
        return $this->kode;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function getKategori(): string
    {
        return $this->kategori;
    }

    public function getHarga(): int
    {
        return $this->harga;
    }

    public function getJumlah(): int
    {
        return $this->jumlah;
    }

    public function setJumlah(int $jumlah): void
    {
        if ($jumlah > 0) {
            $this->jumlah = $jumlah;
        }
    }

    public function getSubtotal(): int
    {
        return $this->harga * $this->jumlah;
    }
}

class KasirMinimarket
{
    private string $namaKasir;
    private string $tipeMember;
    private array $daftarBarang = [];
    private float $tarifPpn = 0.11; // PPN 11%

    public function __construct(string $namaKasir = 'Kasir 01', string $tipeMember = 'non-member')
    {
        $this->setNamaKasir($namaKasir);
        $this->setTipeMember($tipeMember);
    }

    public function setNamaKasir(string $namaKasir): void
    {
        $bersih = trim($namaKasir);
        $this->namaKasir = $bersih !== '' ? $bersih : 'Kasir 01';
    }

    public function getNamaKasir(): string
    {
        return $this->namaKasir;
    }

    public function setTipeMember(string $tipeMember): void
    {
        $tipe = strtolower(trim($tipeMember));
        $validTipe = ['non-member', 'silver', 'gold', 'platinum'];
        $this->tipeMember = in_array($tipe, $validTipe, true) ? $tipe : 'non-member';
    }

    public function getTipeMember(): string
    {
        return $this->tipeMember;
    }

    public function getDaftarBarang(): array
    {
        return $this->daftarBarang;
    }

    public function muatBarang(array $dataBarang): void
    {
        $this->daftarBarang = [];
        foreach ($dataBarang as $row) {
            if (
                isset($row['kode'], $row['nama'], $row['kategori'], $row['harga'], $row['jumlah']) &&
                (int) $row['harga'] > 0 &&
                (int) $row['jumlah'] > 0
            ) {
                $this->daftarBarang[] = new ItemBelanja(
                    (string) $row['kode'],
                    (string) $row['nama'],
                    (string) $row['kategori'],
                    (int) $row['harga'],
                    (int) $row['jumlah']
                );
            }
        }
    }

    // LOGIKA 1: Validasi input item sebelum dimasukkan ke keranjang
    public function tambahItem(string $kode, string $nama, string $kategori, int $harga, int $jumlah): array
    {
        if (trim($nama) === '') {
            return ['status' => false, 'pesan' => 'Nama barang wajib diisi.'];
        }
        if ($harga <= 0) {
            return ['status' => false, 'pesan' => 'Harga barang harus lebih dari Rp 0.'];
        }
        if ($jumlah <= 0) {
            return ['status' => false, 'pesan' => 'Jumlah (qty) barang minimal 1.'];
        }

        // Perulangan foreach untuk cek apakah barang sudah ada di keranjang
        foreach ($this->daftarBarang as $item) {
            if ($item->getKode() === strtoupper(trim($kode)) && $item->getHarga() === $harga) {
                $item->setJumlah($item->getJumlah() + $jumlah);
                return ['status' => true, 'pesan' => 'Jumlah barang berhasil ditambahkan.'];
            }
        }

        $this->daftarBarang[] = new ItemBelanja($kode, $nama, $kategori, $harga, $jumlah);
        return ['status' => true, 'pesan' => 'Barang berhasil ditambahkan ke keranjang.'];
    }

    public function hitungSubtotal(): int
    {
        $subtotal = 0;
        // Perulangan foreach untuk menjumlahkan subtotal tiap item
        foreach ($this->daftarBarang as $item) {
            $subtotal += $item->getSubtotal();
        }
        return $subtotal;
    }

    // LOGIKA 2 (switch-case): Diskon berdasarkan tipe member
    public function hitungDiskonMember(): int
    {
        $subtotal = $this->hitungSubtotal();
        switch ($this->tipeMember) {
            case 'platinum':
                $persen = 0.15; // 15%
                break;
            case 'gold':
                $persen = 0.10; // 10%
                break;
            case 'silver':
                $persen = 0.05; // 5%
                break;
            case 'non-member':
            default:
                $persen = 0.0;
                break;
        }

        return (int) round($subtotal * $persen);
    }

    // LOGIKA 3 (switch-case & if): Promo potongan berdasarkan kategori barang
    public function hitungPotonganKategori(): int
    {
        $potongan = 0;
        foreach ($this->daftarBarang as $item) {
            switch ($item->getKategori()) {
                case 'sembako':
                    // Potongan Rp 2.000 per item jika beli minimal 2
                    if ($item->getJumlah() >= 2) {
                        $potongan += $item->getJumlah() * 2000;
                    }
                    break;
                case 'minuman':
                    // Potongan Rp 1.500 per item jika subtotal item >= Rp 20.000
                    if ($item->getSubtotal() >= 20000) {
                        $potongan += $item->getJumlah() * 1500;
                    }
                    break;
                case 'snack':
                case 'kebersihan':
                default:
                    // Tidak ada potongan khusus kategori
                    break;
            }
        }
        return $potongan;
    }

    public function hitungDasarPengenaanPajak(): int
    {
        $dpp = $this->hitungSubtotal() - $this->hitungDiskonMember() - $this->hitungPotonganKategori();
        return max(0, $dpp);
    }

    public function hitungPajak(): int
    {
        // LOGIKA 4 (if): PPN 11% dikenakan jika DPP >= Rp 50.000
        $dpp = $this->hitungDasarPengenaanPajak();
        if ($dpp >= 50000) {
            return (int) round($dpp * $this->tarifPpn);
        }
        return 0;
    }

    public function hitungTotalBayar(): int
    {
        return $this->hitungDasarPengenaanPajak() + $this->hitungPajak();
    }

    // LOGIKA 5 (if): Validasi pembayaran tunai & hitung kembalian
    public function prosesPembayaran(int $uangBayar): array
    {
        $total = $this->hitungTotalBayar();
        if (empty($this->daftarBarang)) {
            return ['status' => false, 'pesan' => 'Keranjang masih kosong.', 'kembalian' => 0];
        }
        if ($uangBayar < $total) {
            $kurang = $total - $uangBayar;
            return [
                'status' => false,
                'pesan' => 'Uang pembayaran kurang sebesar Rp ' . number_format($kurang, 0, ',', '.'),
                'kembalian' => 0
            ];
        }

        return [
            'status' => true,
            'pesan' => 'Transaksi berhasil diproses.',
            'kembalian' => $uangBayar - $total
        ];
    }
}
// Commit ke-4: penanda perubahan kode OOP
// Commit ke-5: penanda perubahan kode OOP