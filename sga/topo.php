<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hospital Ninguém Morre</title>
    <link rel="stylesheet" href="estilo.css">
</head>
<body>
<?php
$logado = isset($_SESSION["usuario_id"]);

if ($logado) {
    $nomes_perfis = ["admin" => "Administrador", "recepcionista" => "Recepção", "enfermeiro" => "Enfermagem", "medico" => "Médico"];
    $menu = ["index.php" => "Início"];

    if ($_SESSION["perfil"] == "admin") {
        $menu["funcionarios.php"] = "Funcionários";
        $menu["cargos.php"] = "Cargos";
        $menu["riscos.php"] = "Graus de risco";
        $menu["estados_civis.php"] = "Estados civis";
        $menu["estados.php"] = "Estados";
        $menu["cidades.php"] = "Cidades";
    }
    if ($_SESSION["perfil"] == "recepcionista") {
        $menu["pacientes.php"] = "Pacientes";
        $menu["atendimentos.php"] = "Atendimentos";
    }
    if ($_SESSION["perfil"] == "enfermeiro") {
        $menu["triagem.php"] = "Triagem";
        $menu["historico.php"] = "Histórico";
    }
    if ($_SESSION["perfil"] == "medico") {
        $menu["consulta.php"] = "Consultas";
        $menu["historico.php"] = "Histórico";
    }
}
?>
<?php if ($logado) { ?>
<div class="layout">
    <div class="lateral"><div class="marca">Horus</div>
        <h1>Hospital Ninguém Morre</h1>
        <p class="usuario">
            <?= h($_SESSION["nome"]) ?><br>
            <small><?= h($nomes_perfis[$_SESSION["perfil"]]) ?></small>
        </p>
        <?php foreach ($menu as $arq => $texto) { ?>
            <a href="<?= $arq ?>" class="<?php if ($arquivo == $arq) echo "ativo"; ?>"><?= $texto ?></a>
        <?php } ?>
        <a href="sair.php" class="sair">Sair</a>
    </div>
<?php } else { ?>
<div class="topo-simples"><span class="marca">Horus</span> Hospital Ninguém Morre</div>
<?php } ?>
<div class="conteudo">
