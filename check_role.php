<?php
session_start();

if (!isset($_SESSION["role"])) {
    header("Location: ../auth/login.php");
    exit;
}

function hanya_admin() {
    if ($_SESSION["role"] !== "admin") {
        header("Location: ../auth/login.php");
        exit;
    }
}

function hanya_mitra() {
    if ($_SESSION["role"] !== "mitra") {
        header("Location: ../auth/login.php");
        exit;
    }
}

function hanya_user() {
    if ($_SESSION["role"] !== "user") {
        header("Location: ../auth/login.php");
        exit;
    }
}
