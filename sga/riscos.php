<?php
$perfis = ["admin"];
include "seguranca.php";

$erro = "";
$registro = ["id" => "", "nome" => "", "prioridade" => ""];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $registro = ["id" => $_POST["id"], "nome" => trim($_POST["nome"]), "prioridade" => trim($_POST["prioridade"])];

    if ($registro["nome"] == "" || !is_numeric($registro["prioridade"])) {
        $erro = "Informe o nome e a prioridade (um número, sendo 1 a mais urgente).";
    } else {
        try {
            if ($registro["id"] == "") {
                $comando = $pdo->prepare("INSERT INTO riscos (nome, prioridade) VALUES (?, ?)");
                $comando->execute([$registro["nome"], $registro["prioridade"]]);
            } else {
                $comando = $pdo->prepare("UPDATE riscos SET nome = ?, prioridade = ? WHERE id = ?");
                $comando->execute([$registro["nome"], $registro["prioridade"], $registro["id"]]);
            }
            header("Location: riscos.php");
            exit;
        } catch (Exception $e) {
            $erro = "Não foi possível salvar. Esse risco já existe?";
        }
    }
} else if (isset($_GET["editar"])) {
    $busca = $pdo->prepare("SELECT * FROM riscos WHERE id = ?");
    $busca->execute([$_GET["editar"]]);
    $encontrado = $busca->fetch();
    if ($encontrado) {
        $registro = $encontrado;
    }
}

$pesquisa = trim($_GET["pesquisa"] ?? "");
$busca = $pdo->prepare("SELECT * FROM riscos WHERE nome LIKE ? ORDER BY prioridade");
$busca->execute(["%" . $pesquisa . "%"]);
$lista = $busca->fetchAll();

include "topo.php";
?>
<h2>Graus de risco</h2>

<?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
<?php } ?>

<form method="post">
    <input type="hidden" name="id" value="<?= h($registro["id"]) ?>">

    <label>Nome</label>
    <input type="text" name="nome" maxlength="40" value="<?= h($registro["nome"]) ?>">

    <label>Prioridade na fila (1 = atendido primeiro)</label>
    <input type="text" name="prioridade" maxlength="3" value="<?= h($registro["prioridade"]) ?>">

    <button type="submit">Salvar</button>
</form>

<form method="get" class="busca">
    <label>Pesquisar por nome</label>
    <input name="pesquisa" value="<?= h($pesquisa) ?>">
    <button>Pesquisar</button>
</form>

<table>
    <tr>
        <th>Risco</th>
        <th>Prioridade</th>
        <th></th>
    </tr>
    <?php foreach ($lista as $linha) { ?>
        <tr>
            <td><?= h($linha["nome"]) ?></td>
            <td><?= h($linha["prioridade"]) ?></td>
            <td><a href="riscos.php?editar=<?= $linha["id"] ?>">Editar</a></td>
        </tr>
    <?php } ?>
</table>
<?php include "rodape.php"; ?>
