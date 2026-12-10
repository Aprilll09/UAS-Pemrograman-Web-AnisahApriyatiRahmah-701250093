<?php
session_start();
require_once 'KasirMinimarket.php';

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}
if (!isset($_SESSION['nama_kasir'])) {
    $_SESSION['nama_kasir'] = 'Kasir Utama';
}
if (!isset($_SESSION['tipe_member'])) {
    $_SESSION['tipe_member'] = 'non-member';
}

$kasir = new KasirMinimarket($_SESSION['nama_kasir'], $_SESSION['tipe_member']);
$kasir->muatBarang($_SESSION['keranjang']);

$alert = null;
$struk = null;

// Katalog cepat untuk memudahkan demo presentasi
$katalogCepat = [
    ['kode' => 'BRG01', 'nama' => 'Beras Ramos 5kg', 'kategori' => 'sembako', 'harga' => 68000],
    ['kode' => 'BRG02', 'nama' => 'Minyak Goreng 2L', 'kategori' => 'sembako', 'harga' => 36000],
    ['kode' => 'BRG03', 'nama' => 'Air Mineral Karton', 'kategori' => 'minuman', 'harga' => 32000],
    ['kode' => 'BRG04', 'nama' => 'Keripik Kentang', 'kategori' => 'snack', 'harga' => 12000],
    ['kode' => 'BRG05', 'nama' => 'Sabun Cuci Piring', 'kategori' => 'kebersihan', 'harga' => 15000],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'update_info') {
        $kasir->setNamaKasir($_POST['nama_kasir'] ?? 'Kasir Utama');
        $kasir->setTipeMember($_POST['tipe_member'] ?? 'non-member');
        $_SESSION['nama_kasir'] = $kasir->getNamaKasir();
        $_SESSION['tipe_member'] = $kasir->getTipeMember();
        $alert = ['type' => 'info', 'text' => 'Informasi kasir dan tipe member diperbarui.'];
    } elseif ($aksi === 'tambah_item') {
        $kode = $_POST['kode'] ?? '';
        $nama = $_POST['nama'] ?? '';
        $kategori = $_POST['kategori'] ?? 'sembako';
        $harga = (int) ($_POST['harga'] ?? 0);
        $jumlah = (int) ($_POST['jumlah'] ?? 0);

        $hasil = $kasir->tambahItem($kode, $nama, $kategori, $harga, $jumlah);
        if ($hasil['status']) {
            $_SESSION['keranjang'] = array_map(fn(ItemBelanja $item) => [
                'kode' => $item->getKode(),
                'nama' => $item->getNama(),
                'kategori' => $item->getKategori(),
                'harga' => $item->getHarga(),
                'jumlah' => $item->getJumlah(),
            ], $kasir->getDaftarBarang());
            $alert = ['type' => 'success', 'text' => $hasil['pesan']];
        } else {
            $alert = ['type' => 'danger', 'text' => $hasil['pesan']];
        }
    } elseif ($aksi === 'bayar') {
        $uangBayar = (int) ($_POST['uang_bayar'] ?? 0);
        $cekBayar = $kasir->prosesPembayaran($uangBayar);

        if ($cekBayar['status']) {
            $struk = [
                'waktu' => date('d-m-Y H:i:s'),
                'kasir' => $kasir->getNamaKasir(),
                'member' => strtoupper($kasir->getTipeMember()),
                'items' => $_SESSION['keranjang'],
                'subtotal' => $kasir->hitungSubtotal(),
                'diskon_member' => $kasir->hitungDiskonMember(),
                'potongan_kategori' => $kasir->hitungPotonganKategori(),
                'pajak' => $kasir->hitungPajak(),
                'total' => $kasir->hitungTotalBayar(),
                'uang_bayar' => $uangBayar,
                'kembalian' => $cekBayar['kembalian'],
            ];
            $_SESSION['keranjang'] = [];
            $kasir->muatBarang([]);
            $alert = ['type' => 'success', 'text' => $cekBayar['pesan']];
        } else {
            $alert = ['type' => 'warning', 'text' => $cekBayar['pesan']];
        }
    } elseif ($aksi === 'reset') {
        $_SESSION['keranjang'] = [];
        $kasir->muatBarang([]);
        $alert = ['type' => 'secondary', 'text' => 'Keranjang belanja telah dikosongkan.'];
    }
}

function rupiah(int $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Kasir Minimarket - UAS Pemrograman Web 2</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary mb-4">
    <div class="container">
        <span class="navbar-brand mb-0 h1">Sistem Kasir Minimarket (OOP PHP)</span>
        <span class="text-white small">Kasir: <strong><?= htmlspecialchars($kasir->getNamaKasir()) ?></strong> | Member: <span class="badge bg-warning text-dark"><?= strtoupper(htmlspecialchars($kasir->getTipeMember())) ?></span></span>
    </div>
</nav>

<div class="container pb-5">
    <?php if ($alert !== null): ?>
        <div class="alert alert-<?= htmlspecialchars($alert['type']) ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($alert['text']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Kolom Kiri: Pengaturan Kasir & Input Barang -->
        <div class="col-lg-5">
            <div class="card shadow-sm mb-4">
                <div class="card-header fw-bold">Pengaturan Kasir & Member</div>
                <div class="card-body">
                    <form method="POST" class="row g-2">
                        <input type="hidden" name="aksi" value="update_info">
                        <div class="col-md-6">
                            <label class="form-label small">Nama Kasir</label>
                            <input type="text" name="nama_kasir" class="form-control form-control-sm" value="<?= htmlspecialchars($kasir->getNamaKasir()) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Tipe Member</label>
                            <select name="tipe_member" class="form-select form-select-sm">
                                <?php foreach (['non-member', 'silver', 'gold', 'platinum'] as $m): ?>
                                    <option value="<?= $m ?>" <?= $kasir->getTipeMember() === $m ? 'selected' : '' ?>><?= strtoupper($m) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 mt-2">
                            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Simpan Pengaturan</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header fw-bold">Input Barang Belanja</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label small text-muted">Klik barang cepat untuk mengisi form:</label>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach ($katalogCepat as $k): ?>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="isiBarang('<?= $k['kode'] ?>', '<?= $k['nama'] ?>', '<?= $k['kategori'] ?>', <?= $k['harga'] ?>)">
                                    <?= htmlspecialchars($k['nama']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <form method="POST" class="row g-2">
                        <input type="hidden" name="aksi" value="tambah_item">
                        <div class="col-md-4">
                            <label class="form-label small">Kode</label>
                            <input type="text" id="kode" name="kode" class="form-control form-control-sm" placeholder="BRG01" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small">Nama Barang</label>
                            <input type="text" id="nama" name="nama" class="form-control form-control-sm" placeholder="Contoh: Gula Pasir 1kg" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Kategori</label>
                            <select id="kategori" name="kategori" class="form-select form-select-sm">
                                <option value="sembako">Sembako</option>
                                <option value="minuman">Minuman</option>
                                <option value="snack">Snack</option>
                                <option value="kebersihan">Kebersihan</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Harga</label>
                            <input type="number" id="harga" name="harga" class="form-control form-control-sm" min="1" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Qty</label>
                            <input type="number" id="jumlah" name="jumlah" class="form-control form-control-sm" value="1" min="1" required>
                        </div>
                        <div class="col-12 mt-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100">+ Tambah ke Keranjang</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Keranjang & Pembayaran -->
        <div class="col-lg-7">
            <div class="card shadow-sm mb-4">
                <div class="card-header d-flex justify-content-between align-items-center fw-bold">
                    <span>Daftar Belanja</span>
                    <form method="POST" class="m-0">
                        <input type="hidden" name="aksi" value="reset">
                        <button type="submit" class="btn btn-outline-danger btn-sm">Kosongkan</button>
                    </form>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Barang</th>
                                    <th>Kategori</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $items = $kasir->getDaftarBarang(); ?>
                                <?php if (empty($items)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Belum ada barang di keranjang.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($items as $item): ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($item->getNama()) ?></strong><br>
                                                <small class="text-muted"><?= htmlspecialchars($item->getKode()) ?></small>
                                            </td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars($item->getKategori()) ?></span></td>
                                            <td class="text-end"><?= rupiah($item->getHarga()) ?></td>
                                            <td class="text-center"><?= $item->getJumlah() ?></td>
                                            <td class="text-end fw-semibold"><?= rupiah($item->getSubtotal()) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white">
                    <div class="row justify-content-end">
                        <div class="col-md-7">
                            <div class="d-flex justify-content-between small mb-1">
                                <span>Subtotal</span>
                                <span><?= rupiah($kasir->hitungSubtotal()) ?></span>
                            </div>
                            <div class="d-flex justify-content-between small text-success mb-1">
                                <span>Diskon Member (<?= strtoupper(htmlspecialchars($kasir->getTipeMember())) ?>)</span>
                                <span>- <?= rupiah($kasir->hitungDiskonMember()) ?></span>
                            </div>
                            <div class="d-flex justify-content-between small text-success mb-1">
                                <span>Potongan Kategori</span>
                                <span>- <?= rupiah($kasir->hitungPotonganKategori()) ?></span>
                            </div>
                            <div class="d-flex justify-content-between small mb-2">
                                <span>PPN 11% (DPP &ge; Rp 50.000)</span>
                                <span><?= rupiah($kasir->hitungPajak()) ?></span>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between fw-bold fs-5">
                                <span>Total Bayar</span>
                                <span class="text-primary"><?= rupiah($kasir->hitungTotalBayar()) ?></span>
                            </div>

                            <form method="POST" class="mt-3">
                                <input type="hidden" name="aksi" value="bayar">
                                <label class="form-label small fw-bold">Uang Tunai Diterima (Rp)</label>
                                <div class="input-group">
                                    <input type="number" name="uang_bayar" class="form-control" min="0" placeholder="Masukkan nominal bayar" required>
                                    <button type="submit" class="btn btn-success fw-bold">Proses Bayar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($struk !== null): ?>
                <div class="card border-success shadow-sm">
                    <div class="card-header bg-success text-white fw-bold">Struk Transaksi Berhasil</div>
                    <div class="card-body small">
                        <p class="mb-1"><strong>Waktu:</strong> <?= htmlspecialchars($struk['waktu']) ?> | <strong>Kasir:</strong> <?= htmlspecialchars($struk['kasir']) ?> | <strong>Member:</strong> <?= htmlspecialchars($struk['member']) ?></p>
                        <hr>
                        <?php
                        // Perulangan for untuk mencetak daftar barang pada struk
                        $totalItemStruk = count($struk['items']);
                        for ($i = 0; $i < $totalItemStruk; $i++):
                            $row = $struk['items'][$i];
                            $subRow = (int) $row['harga'] * (int) $row['jumlah'];
                        ?>
                            <div class="d-flex justify-content-between">
                                <span><?= ($i + 1) ?>. <?= htmlspecialchars($row['nama']) ?> (x<?= (int) $row['jumlah'] ?>)</span>
                                <span><?= rupiah($subRow) ?></span>
                            </div>
                        <?php endfor; ?>
                        <hr>
                        <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= rupiah($struk['subtotal']) ?></span></div>
                        <div class="d-flex justify-content-between"><span>Diskon Member</span><span>- <?= rupiah($struk['diskon_member']) ?></span></div>
                        <div class="d-flex justify-content-between"><span>Potongan Kategori</span><span>- <?= rupiah($struk['potongan_kategori']) ?></span></div>
                        <div class="d-flex justify-content-between"><span>PPN 11%</span><span><?= rupiah($struk['pajak']) ?></span></div>
                        <div class="d-flex justify-content-between fw-bold fs-6 mt-1"><span>Total</span><span><?= rupiah($struk['total']) ?></span></div>
                        <div class="d-flex justify-content-between"><span>Tunai</span><span><?= rupiah($struk['uang_bayar']) ?></span></div>
                        <div class="d-flex justify-content-between text-success fw-bold"><span>Kembalian</span><span><?= rupiah($struk['kembalian']) ?></span></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function isiBarang(kode, nama, kategori, harga) {
    document.getElementById('kode').value = kode;
    document.getElementById('nama').value = nama;
    document.getElementById('kategori').value = kategori;
    document.getElementById('harga').value = harga;
    document.getElementById('jumlah').focus();
}
</script>
</body>
</html>