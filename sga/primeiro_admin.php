<?php
include "seguranca.php";

$total = $pdo->query("SELECT COUNT(*) FROM funcionarios")->fetchColumn();
if ($total > 0) {
    header("Location: login.php");
    exit;
}

$primeiro = true;
require "funcionarios.php";
