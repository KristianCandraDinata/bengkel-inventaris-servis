<?php
// Simpan pesan sekali tampil lalu alihkan ke halaman lain
function flash_redirect(string $url, string $pesan, string $tipe = 'success'): void
{
    $_SESSION['flash'] = $pesan;
    $_SESSION['flash_tipe'] = $tipe;
    header('Location: ' . $url);
    exit;
}

// Hitung ulang total biaya servis dari rincian layanan dan suku cadang
function hitung_ulang_total(PDO $pdo, int $servisId): void
{
    $stmt = $pdo->prepare(
        'UPDATE servis SET total_biaya =
            (SELECT COALESCE(SUM(biaya), 0) FROM detail_servis_layanan WHERE servis_id = ?)
          + (SELECT COALESCE(SUM(jumlah * harga_satuan), 0) FROM detail_servis_suku_cadang WHERE servis_id = ?)
         WHERE id = ?'
    );
    $stmt->execute([$servisId, $servisId, $servisId]);
}