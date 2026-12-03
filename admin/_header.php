<?php
// Variabel opsional: $judul (judul halaman), $menu (menu aktif), $subjudul, $sapa (sapaan khusus dashboard)
require_once __DIR__ . '/../assets/ui.php';

$judul    = $judul ?? 'Admin';
$menu     = $menu ?? '';
$subjudul = $subjudul ?? '';
$sapa     = $sapa ?? '';

$daftar_menu = [
    'dashboard'  => ['dashboard.php',  'Dashboard'],
    'pemilih'    => ['pemilih.php',    'Kelola Pemilih'],
    'kandidat'   => ['kandidat.php',   'Kelola Kandidat'],
    'hasil'      => ['hasil.php',      'Hasil Pemilihan'],
    'pengaturan' => ['pengaturan.php', 'Pengaturan'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> - E-Voting</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<input type="checkbox" id="navtoggle" aria-label="Buka menu">
<label for="navtoggle" class="overlay"></label>

<aside class="sidebar">
    <a href="dashboard.php" class="merek">
        <?= ui_lambang('../', 46) ?>
        <span class="merek-teks"><b>EVOTING OSIS</b><small>SMK PGRI 2 Ponorogo</small></span>
    </a>
    <nav class="menu" aria-label="Menu utama">
        <?php foreach ($daftar_menu as $kunci => [$tautan, $nama]): ?>
            <a href="<?= $tautan ?>" class="<?= $menu === $kunci ? 'aktif' : '' ?>"<?= $menu === $kunci ? ' aria-current="page"' : '' ?>><?= ikon($kunci) ?><?= e($nama) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="bawah">
        <div class="kartu-admin">
            <span class="avatar"><?= e(ui_inisial($_SESSION['admin_username'] ?? '')) ?></span>
            <span class="kartu-admin-teks"><b><?= e($_SESSION['admin_username'] ?? '') ?></b><small><?= e($_SESSION['admin_role'] ?? 'admin') ?></small></span>
        </div>
        <nav class="menu keluar"><a href="../logout.php"><?= ikon('keluar') ?>Keluar</a></nav>
    </div>
</aside>

<div class="utama">
    <header class="topbar">
        <label for="navtoggle" aria-label="Buka menu"><?= ikon('menu', 24) ?></label>
        <strong><?= e($judul) ?></strong>
    </header>
    <main class="konten">
        <div class="hero-halaman">
            <?= ui_gedung('../') ?>
            <div class="judul-halaman">
                <h1><?= e($sapa !== '' ? $sapa : $judul) ?></h1>
                <?php if ($subjudul): ?><p><?= e($subjudul) ?></p><?php endif; ?>
            </div>
        </div>
