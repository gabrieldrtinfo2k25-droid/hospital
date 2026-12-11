<?php
session_start();
include "conexao.php";

function h($texto)
{
    return htmlspecialchars((string)$texto);
}

$arquivo = basename($_SERVER["PHP_SELF"]);
$paginas_livres = ["login.php", "primeiro_admin.php"];

if (!in_array($arquivo, $paginas_livres)) {
    if (!isset($_SESSION["usuario_id"])) {
        header("Location: login.php");
        exit;
    }

    if (time() - $_SESSION["ultimo_acesso"] >= 300) {
        session_destroy();
        header("Location: login.php?expirou=1");
        exit;
    }
    $_SESSION["ultimo_acesso"] = time();

    $busca_usuario = $pdo->prepare("SELECT f.status, c.perfil FROM funcionarios f INNER JOIN cargos c ON c.id = f.cargo_id WHERE f.id = ?");
    $busca_usuario->execute([$_SESSION["usuario_id"]]);
    $usuario = $busca_usuario->fetch();

    if (!$usuario || $usuario["status"] != "ativo") {
        session_destroy();
        header("Location: login.php?inativo=1");
        exit;
    }
    $_SESSION["perfil"] = $usuario["perfil"];

    if (isset($perfis) && !in_array($_SESSION["perfil"], $perfis)) {
        http_response_code(403);
        echo "Acesso negado.";
        exit;
    }
}
