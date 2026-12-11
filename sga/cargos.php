<?php
$perfis = ["admin"];
include "seguranca.php";

$erro = "";
$registro = ["id" => "", "nome" => "", "perfil" => "recepcionista"];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $registro = ["id" => $_POST["id"], "nome" => trim($_POST["nome"]), "perfil" => $_POST["perfil"]];

    if ($registro["nome"] == "") {
        $erro = "Informe o nome do cargo.";
    } else {
        try {
            if ($registro["id"] == "") {
                $comando = $pdo->prepare("INSERT INTO cargos (nome, perfil) VALUES (?, ?)");
                $comando->execute([$registro["nome"], $registro["perfil"]]);
            } else {
                $comando = $pdo->prepare("UPDATE cargos SET nome = ?, perfil = ? WHERE id = ?");
                $comando->execute([$registro["nome"], $registro["perfil"], $registro["id"]]);
            }
            header("Location: cargos.php");
            exit;
        } catch (Exception $e) {
            $erro = "Não foi possível salvar. Esse cargo já existe?";
        }
    }
} else if (isset($_GET["editar"])) {
    $busca = $pdo->prepare("SELECT * FROM cargos WHERE id = ?");
    $busca->execute([$_GET["editar"]]);
    $encontrado = $busca->fetch();
    if ($encontrado) {
        $registro = $encontrado;
    }
}

$pesquisa = trim($_GET["pesquisa"] ?? "");
$busca = $pdo->prepare("SELECT * FROM cargos WHERE nome LIKE ? ORDER BY nome");
$busca->execute(["%" . $pesquisa . "%"]);
$lista = $busca->fetchAll();
$tipos = ["admin" => "Administrador", "recepcionista" => "Recepcionista", "enfermeiro" => "Enfermeiro", "medico" => "Médico"];

include "topo.php";
?>
<h2>Cargos</h2>

<?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
<?php } ?>

<form method="post">
    <input type="hidden" name="id" value="<?= h($registro["id"]) ?>">

    <label>Nome do cargo</label>
    <input type="text" name="nome" maxlength="60" value="<?= h($registro["nome"]) ?>">

    <label>Perfil de acesso</label>
    <select name="perfil">
        <?php foreach ($tipos as $valor => $texto) { ?>
            <option value="<?= $valor ?>" <?php if ($registro["perfil"] == $valor) echo "selected"; ?>><?= $texto ?></option>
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
        <th>Cargo</th>
        <th>Perfil</th>
        <th></th>
    </tr>
    <?php foreach ($lista as $linha) { ?>
        <tr>
            <td><?= h($linha["nome"]) ?></td>
            <td><?= h($tipos[$linha["perfil"]]) ?></td>
            <td><a href="cargos.php?editar=<?= $linha["id"] ?>">Editar</a></td>
        </tr>
    <?php } ?>
</table>
<?php include "rodape.php"; ?>
