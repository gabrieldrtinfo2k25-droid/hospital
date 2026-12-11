<?php
$perfis = ["admin"];
include "seguranca.php";

$erro = "";
$registro = ["id" => "", "nome" => "", "uf" => ""];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $registro = ["id" => $_POST["id"], "nome" => trim($_POST["nome"]), "uf" => strtoupper(trim($_POST["uf"]))];

    if ($registro["nome"] == "" || strlen($registro["uf"]) != 2) {
        $erro = "Informe o nome e a sigla (UF) com 2 letras.";
    } else {
        try {
            if ($registro["id"] == "") {
                $comando = $pdo->prepare("INSERT INTO estados (nome, uf) VALUES (?, ?)");
                $comando->execute([$registro["nome"], $registro["uf"]]);
            } else {
                $comando = $pdo->prepare("UPDATE estados SET nome = ?, uf = ? WHERE id = ?");
                $comando->execute([$registro["nome"], $registro["uf"], $registro["id"]]);
            }
            header("Location: estados.php");
            exit;
        } catch (Exception $e) {
            $erro = "Não foi possível salvar. Esse estado já existe?";
        }
    }
} else if (isset($_GET["editar"])) {
    $busca = $pdo->prepare("SELECT * FROM estados WHERE id = ?");
    $busca->execute([$_GET["editar"]]);
    $encontrado = $busca->fetch();
    if ($encontrado) {
        $registro = $encontrado;
    }
}

$pesquisa = trim($_GET["pesquisa"] ?? "");
$busca = $pdo->prepare("SELECT * FROM estados WHERE nome LIKE ? ORDER BY nome");
$busca->execute(["%" . $pesquisa . "%"]);
$lista = $busca->fetchAll();

include "topo.php";
?>
<h2>Estados</h2>

<?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
<?php } ?>

<form method="post">
    <input type="hidden" name="id" value="<?= h($registro["id"]) ?>">

    <label>Nome</label>
    <input type="text" name="nome" maxlength="60" value="<?= h($registro["nome"]) ?>">

    <label>UF</label>
    <input type="text" name="uf" maxlength="2" value="<?= h($registro["uf"]) ?>">

    <button type="submit">Salvar</button>
</form>

<form method="get" class="busca">
    <label>Pesquisar por nome</label>
    <input name="pesquisa" value="<?= h($pesquisa) ?>">
    <button>Pesquisar</button>
</form>

<table>
    <tr>
        <th>Estado</th>
        <th>UF</th>
        <th></th>
    </tr>
    <?php foreach ($lista as $linha) { ?>
        <tr>
            <td><?= h($linha["nome"]) ?></td>
            <td><?= h($linha["uf"]) ?></td>
            <td><a href="estados.php?editar=<?= $linha["id"] ?>">Editar</a></td>
        </tr>
    <?php } ?>
</table>
<?php include "rodape.php"; ?>
