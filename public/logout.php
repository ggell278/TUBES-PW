<?php
// MEMULAI SESSION

session_start();


// MENGHAPUS SELURUH DATA SESSION

$_SESSION = [];


// MENGHAPUS SESSION

session_destroy();


// MENGARAHKAN PENGGUNA KE HALAMAN LOGIN

header("Location: login.html");
exit;

?>