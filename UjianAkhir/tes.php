<?php
interface InfoPelanggan {
    public function getInfo();
}

class User {
    protected $nama, $noHP;
    public function __construct($nama, $noHP) {
       $this->nama = $nama; $this->noHP = $noHP; 
       }
    public function getNama() 
    { 
      return $this->nama;
     }
    public function getStatus() { 
      return "User: " . $this->nama; 
      }
}

class Pelanggan extends User implements InfoPelanggan {
    public $poin = 0;
    public function getStatus() { 
      return "Pelanggan: " . $this->nama . " | Poin: " . $this->poin; 
      }
    public function tambahPoint($total) {
       $this->poin += floor($total / 10000);
        }
    public function getInfo() { 
      return "Nama: " . $this->nama . ", No HP: " . $this->noHP . ", Poin: " . $this->poin; 
      }
}

class Layanan {
    public $jenis, $tarif;
    public static $daftar = ["GoRide Reguler"=>2500,"GoRide Prioritas"=>3000,"GoCar"=>4500,"GoCar XL"=>6000,"GoFood"=>2000];
    public function __construct($jenis) {
       $this->jenis = $jenis; $this->tarif = self::$daftar[$jenis];
        }
}

class Voucher {
    public $kodeVoucher, $diskonPersen;
    public static $daftar = ["HEMAT10"=>10,"HEMAT20"=>20,"HEMAT30"=>30];
    public function __construct($k) { 
      $this->kodeVoucher = $k; $this->diskonPersen = self::$daftar[$k];
       }
    public function hitungDiskon($s) { 
      return $s * $this->diskonPersen / 100;
       }
}

class Pembayaran {
    protected $metode;
    public function __construct($m) { $this->metode = $m; }
    public function getMethodBank() { return $this->metode; }
    public function getBiayaAdmin() { return 0; }
}
class Ewallet extends Pembayaran { public function __construct()
 { parent::__construct("E-Wallet"); } public function getBiayaAdmin() { return 1000; } }
class Transfer extends Pembayaran { public function __construct() 
{ parent::__construct("Transfer"); } public function getBiayaAdmin() { return 2500; } }
class Cash extends Pembayaran { public function __construct()
 { parent::__construct("Cash"); } public function getBiayaAdmin() { return 0; } }

class Transaksi {
    public $pelanggan, $layanan, $pembayaran, $voucher, $jarakTempuh;
    private static $totalTransaksi = 0;
    public function __construct($p, $l, $b, $v, $j)
     {
       $this->pelanggan = $p; 
       $this->layanan = $l;
        $this->pembayaran = $b;
         $this->voucher = $v;
          $this->jarakTempuh = $j; 
       }
    public function hitungSubtotal()
     { return $this->jarakTempuh * $this->layanan->tarif; }
    public function hitungDiskon() 
    { 
      $s = $this->hitungSubtotal(); $m = $s > 50000 ? $s * 5 / 100 : 0;
       $v = $this->voucher ? $this->voucher->hitungDiskon($s) : 0; return $m + $v; 
    }
    public function hitungBiayaAdmin()
     {
       return $this->pembayaran->getBiayaAdmin(); 
     }
    public function hitungTotal()
         {
       return $this->hitungSubtotal() - $this->hitungDiskon() + $this->hitungBiayaAdmin(); 
     }
    public function proses()
     { 
      self::$totalTransaksi++; $t = $this->hitungTotal(); 
      $this->pelanggan->tambahPoint($t); return $t; 
     }
    public static function getTotalTransaksi() 
    { 
      return self::$totalTransaksi;
       }
}

$error = [];
$hasil = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama"] ?? "");
    $noHP = trim($_POST["noHP"] ?? "");
    $jarak = floatval($_POST["jarak"] ?? 0);
    $kodeVoucher = trim($_POST["voucher"] ?? "");
    $layananPilih = $_POST["layanan"] ?? "";
    $pembayaranPilih = $_POST["pembayaran"] ?? "";

    if (!$nama) $error[] = "Nama tidak boleh kosong";
    if (strlen($noHP) < 10) $error[] = "Nomor HP minimal 10 digit";
    if ($jarak <= 0) $error[] = "Jarak harus lebih dari 0";
    if (!isset(Layanan::$daftar[$layananPilih])) $error[] = "Layanan tidak tersedia";
    if ($kodeVoucher && !isset(Voucher::$daftar[$kodeVoucher])) $error[] = "Voucher tidak sesuai daftar";

    if (!$error) {
        $pelanggan = new Pelanggan($nama, $noHP);
        $layanan = new Layanan($layananPilih);
        $pembayaran = match ($pembayaranPilih) {
            "Ewallet" => new Ewallet(),
            "TransferBank" => new Transfer(),
            default => new Cash()
        };
        $voucher = $kodeVoucher ? new Voucher($kodeVoucher) : null;
        $transaksi = new Transaksi($pelanggan, $layanan, $pembayaran, $voucher, $jarak);
        $hasil = ["pelanggan"=>$pelanggan, 
        "transaksi"=>$transaksi, 
        "subtotal"=>$transaksi->hitungSubtotal(),
         "diskon"=>$transaksi->hitungDiskon(), 
         "biayaAdmin"=>$transaksi->hitungBiayaAdmin(),
          "total"=>$transaksi->proses(),
           "totalTransaksi"=>Transaksi::getTotalTransaksi()];
    }
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Ojek Online</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
  <div class="logo">
<h2>Ojek Online</h2>
</div>

<?php if ($_SERVER["REQUEST_METHOD"] !== "POST"): ?>
  <form method="POST">
    <p>Nama Lengkap:<br><input type="text" name="nama" required class="name" ></p>
    <p>No. HP (min 10 digit):<br><input type="text" name="noHP" required></p>
    <p>Layanan:<br>
      <select name="layanan">
        <option value="GoRide Reguler">GoRide Reguler (Rp2.500/km)</option>
        <option value="GoRide Prioritas">GoRide Prioritas (Rp3.000/km)</option>
        <option value="GoCar">GoCar (Rp4.500/km)</option>
        <option value="GoCar XL">GoCar XL (Rp6.000/km)</option>
        <option value="GoFood">GoFood (Rp2.000/km)</option>
      </select>
    </p>
    <p>Jarak (km):<br><input type="number" name="jarak" min="1" step="0.1" required></p>
    <p>Voucher:<br><input type="text" name="voucher" placeholder="Kosongkan jika tidak ada"></p>
    <small>Voucher tersedia: HEMAT10 (10%), HEMAT20 (20%), HEMAT30 (30%)</small>
    <p>Pembayaran:<br>
      <input type="radio" name="pembayaran" value="Ewallet" checked> E-Wallet (Rp1.000)<br>
      <input type="radio" name="pembayaran" value="TransferBank"> Transfer (Rp2.500)<br>
      <input type="radio" name="pembayaran" value="Cash"> Cash (gratis)
    </p>
    <p><button type="submit">Pesan</button></p>
  </form>

<?php elseif ($error): ?>
  <div class="error-box"><b>Error:</b><br><?= implode("<br>", array_map("htmlspecialchars", $error)) ?></div>
  <a href="Index.php" class="btn">Kembali</a>

<?php else: ?>
  <h3>Data Pelanggan</h3>
  <p>Nama: <?= htmlspecialchars($hasil["pelanggan"]->getNama()) ?></p>
  <p>Status: <?= htmlspecialchars($hasil["pelanggan"]->getStatus()) ?></p>
  <p>Info: <?= htmlspecialchars($hasil["pelanggan"]->getInfo()) ?></p>

  <h3>Detail Transaksi</h3>
  <p>Layanan: <?= htmlspecialchars($hasil["transaksi"]->layanan->jenis) ?> (Rp<?= number_format($hasil["transaksi"]->layanan->tarif,0,',','.') ?>/km)</p>
  <p>Jarak: <?= $hasil["transaksi"]->jarakTempuh ?> km</p>
  <p>Voucher: <?= $hasil["transaksi"]->voucher ? htmlspecialchars($hasil["transaksi"]->voucher->kodeVoucher)." (".$hasil["transaksi"]->voucher->diskonPersen."%)" : "Tidak ada" ?></p>
  <p>Pembayaran: <?= htmlspecialchars($hasil["transaksi"]->pembayaran->getMethodBank()) ?></p>

  <table class="result-table">
    <tr><td>Subtotal</td><td>Rp<?= number_format($hasil["subtotal"],0,',','.') ?></td></tr>
    <tr><td>Diskon</td><td>-Rp<?= number_format($hasil["diskon"],0,',','.') ?></td></tr>
    <tr><td>Biaya Admin</td><td>+Rp<?= number_format($hasil["biayaAdmin"],0,',','.') ?></td></tr>
    <tr class="total-row"><td>Total</td><td>Rp<?= number_format($hasil["total"],0,',','.') ?></td></tr>
  </table>

  <p>Poin: <?= floor($hasil["total"] / 10000) ?> (total: <?= $hasil["pelanggan"]->poin ?>)</p>
  <p>Total Transaksi: <?= $hasil["totalTransaksi"] ?></p>
  <a href="Index.php" class="btn">Pesan Lagi</a>
<?php endif; ?>
</div>
</body>
</html>