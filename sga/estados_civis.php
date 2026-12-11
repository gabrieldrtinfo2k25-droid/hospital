<?php
$perfis = ["admin"];
include "seguranca.php";

$erro = "";
$registro = ["id" => "", "nome" => ""];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $registro = ["id" => $_POST["id"], "nome" => trim($_POST["nome"])];

    if ($registro["nome"] == "") {
        $erro = "Informe o nome.";
    } else {
        try {
            if ($registro["id"] == "") {
                $comando = $pdo->prepare("INSERT INTO estados_civis (nome) VALUES (?)");
                $comando->execute([$registro["nome"]]);
            } else {
                $comando = $pdo->prepare("UPDATE estados_civis SET nome = ? WHERE id = ?");
                $comando->execute([$registro["nome"], $registro["id"]]);
            }
            header("Location: estados_civis.php");
            exit;
        } catch (Exception $e) {
            $erro = "Não foi possível salvar. Esse estado civil já existe?";
        }
    }
} else if (isset($_GET["editar"])) {
    $busca = $pdo->prepare("SELECT * FROM estados_civis WHERE id = ?");
    $busca->execute([$_GET["editar"]]);
    $encontrado = $busca->fetch();
    if ($encontrado) {
        $registro = $encontrado;
    }
}

$pesquisa = trim($_GET["pesquisa"] ?? "");
$busca = $pdo->prepare("SELECT * FROM estados_civis WHERE nome LIKE ? ORDER BY nome");
$busca->execute(["%" . $pesquisa . "%"]);
$lista = $busca->fetchAll();

include "topo.php";
?>
<h2>Estados civis</h2>

<?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
<?php } ?>

<form method="post">
    <input type="hidden" name="id" value="<?= h($registro["id"]) ?>">

    <label>Nome</label>
    <input type="text" name="nome" maxlength="40" value="<?= h($registro["nome"]) ?>">

    <button type="submit">Salvar</button>
</form>

<form method="get" class="busca">
    <label>Pesquisar por nome</label>
    <input name="pesquisa" value="<?= h($pesquisa) ?>">
    <button>Pesquisar</button>
</form>

<table>
    <tr>
        <th>Estado civil</th>
        <th></th>
    </tr>
    <?php foreach ($lista as $linha) { ?>
        <tr>
            <td><?= h($linha["nome"]) ?></td>
            <td><a href="estados_civis.php?editar=<?= $linha["id"] ?>">Editar</a></td>
        </tr>
    <?php } ?>
</table>
<?php include "rodape.php"; ?>
