<?php
// Variabel opsional: $judul (judul halaman), $menu (menu aktif), $subjudul
$judul    = $judul ?? 'Admin';
$menu     = $menu ?? '';
$subjudul = $subjudul ?? '';

$daftar_menu = [
    'dashboard'  => ['dashboard.php',  'Dashboard'],
    'kandidat'   => ['kandidat.php',   'Kandidat'],
    'pemilih'    => ['pemilih.php',    'Pemilih'],
    'pengaturan' => ['pengaturan.php', 'Pengaturan'],
    'hasil'      => ['hasil.php',      'Quick count'],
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
    <div class="logo"><?= ikon('coblos', 28) ?><span>E-Voting<small>Panel admin</small></span></div>
    <nav class="menu">
        <?php foreach ($daftar_menu as $kunci => [$tautan, $nama]): ?>
            <a href="<?= $tautan ?>" class="<?= $menu === $kunci ? 'aktif' : '' ?>"><?= ikon($kunci) ?><?= e($nama) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="bawah">
        <div class="pengguna">Masuk sebagai<b><?= e($_SESSION['admin_username']) ?></b></div>
        <nav class="menu"><a href="../logout.php"><?= ikon('keluar') ?>Keluar</a></nav>
    </div>
</aside>

<div class="utama">
    <header class="topbar">
        <label for="navtoggle" aria-label="Buka menu"><?= ikon('menu', 24) ?></label>
        <strong><?= e($judul) ?></strong>
    </header>
    <main class="konten">
        <div class="judul-halaman">
            <h1><?= e($judul) ?></h1>
            <?php if ($subjudul): ?><p><?= e($subjudul) ?></p><?php endif; ?>
        </div>
