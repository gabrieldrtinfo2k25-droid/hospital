<?php
$perfis = ["admin"];
include "seguranca.php";

$erro = "";
$registro = ["id" => "", "nome" => "", "estado_id" => ""];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $registro = ["id" => $_POST["id"], "nome" => trim($_POST["nome"]), "estado_id" => $_POST["estado_id"]];

    if ($registro["nome"] == "" || $registro["estado_id"] == "") {
        $erro = "Informe o nome da cidade e o estado.";
    } else {
        try {
            if ($registro["id"] == "") {
                $comando = $pdo->prepare("INSERT INTO cidades (nome, estado_id) VALUES (?, ?)");
                $comando->execute([$registro["nome"], $registro["estado_id"]]);
            } else {
                $comando = $pdo->prepare("UPDATE cidades SET nome = ?, estado_id = ? WHERE id = ?");
                $comando->execute([$registro["nome"], $registro["estado_id"], $registro["id"]]);
            }
            header("Location: cidades.php");
            exit;
        } catch (Exception $e) {
            $erro = "Não foi possível salvar. Essa cidade já existe nesse estado?";
        }
    }
} else if (isset($_GET["editar"])) {
    $busca = $pdo->prepare("SELECT * FROM cidades WHERE id = ?");
    $busca->execute([$_GET["editar"]]);
    $encontrado = $busca->fetch();
    if ($encontrado) {
        $registro = $encontrado;
    }
}

$estados = $pdo->query("SELECT * FROM estados ORDER BY nome")->fetchAll();
$pesquisa = trim($_GET["pesquisa"] ?? "");
$busca = $pdo->prepare("SELECT c.id, c.nome, e.nome AS estado, e.uf FROM cidades c INNER JOIN estados e ON e.id = c.estado_id WHERE c.nome LIKE ? ORDER BY c.nome");
$busca->execute(["%" . $pesquisa . "%"]);
$lista = $busca->fetchAll();

include "topo.php";
?>
<h2>Cidades</h2>

<?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
<?php } ?>

<?php if (count($estados) == 0) { ?>
    <p class="erro">Cadastre pelo menos um estado antes de cadastrar cidades.</p>
<?php } ?>

<form method="post">
    <input type="hidden" name="id" value="<?= h($registro["id"]) ?>">

    <label>Nome da cidade</label>
    <input type="text" name="nome" maxlength="80" value="<?= h($registro["nome"]) ?>">

    <label>Estado</label>
    <select name="estado_id">
        <option value="">Selecione</option>
        <?php foreach ($estados as $estado) { ?>
            <option value="<?= $estado["id"] ?>" <?php if ($registro["estado_id"] == $estado["id"]) echo "selected"; ?>><?= h($estado["nome"]) ?></option>
        <?php } ?>
    </select>

    <button type="submit">Salvar</button>
</form>

<form method="get" class="busca">
    <label>Pesquisar por nome</label>
    <input name="pesquisa" value="<?= h($pesquisa) ?>">
    <button>Pesquisar</button>
</form>

<table>
    <tr>
        <th>Cidade</th>
        <th>Estado</th>
        <th></th>
    </tr>
    <?php foreach ($lista as $linha) { ?>
        <tr>
            <td><?= h($linha["nome"]) ?></td>
            <td><?= h($linha["estado"]) ?> (<?= h($linha["uf"]) ?>)</td>
            <td><a href="cidades.php?editar=<?= $linha["id"] ?>">Editar</a></td>
        </tr>
    <?php } ?>
</table>
<?php include "rodape.php"; ?>
