<?php
include "seguranca.php";

$total = $pdo->query("SELECT COUNT(*) FROM funcionarios")->fetchColumn();
if ($total == 0) {
    header("Location: primeiro_admin.php");
    exit;
}

$erro = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $login = trim($_POST["login"]);
    $senha = $_POST["senha"];

    $busca = $pdo->prepare("SELECT * FROM funcionarios WHERE login = ?");
    $busca->execute([$login]);
    $funcionario = $busca->fetch();

    if ($funcionario && password_verify($senha, $funcionario["senha"]) && $funcionario["status"] == "ativo") {
        session_regenerate_id(true);
        $_SESSION["usuario_id"] = $funcionario["id"];
        $_SESSION["nome"] = $funcionario["nome"];
        $_SESSION["ultimo_acesso"] = time();
        header("Location: index.php");
        exit;
    }
    $erro = "Login ou senha incorretos, ou funcionário inativo.";
}

include "topo.php";
?>
<h2>Entrar no sistema</h2>

<?php if (isset($_GET["expirou"])) { ?>
    <p class="erro">Sessão encerrada após 5 minutos sem uso. Entre novamente.</p>
<?php } ?>
<?php if (isset($_GET["inativo"])) { ?>
    <p class="erro">Seu acesso foi desativado.</p>
<?php } ?>
<?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
<?php } ?>

<form method="post">
    <label>Login</label>
    <input type="text" name="login" maxlength="32">

    <label>Senha</label>
    <input type="password" name="senha" maxlength="32">

    <button type="submit">Entrar</button>
</form>
<?php include "rodape.php"; ?>
