<?php
$perfis = ["admin"];
require_once "seguranca.php";
$primeiro = $primeiro ?? false;

$erro = "";
$registro = ["id" => "", "nome" => "", "cpf" => "", "data_nascimento" => "", "telefone" => "", "email" => "", "sobrenome" => "", "genero" => "", "cns" => "", "data_cadastro" => "", "cargo_id" => "", "conselho" => "", "status" => "ativo"];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $registro = [
        "id" => $_POST["id"],
        "nome" => trim($_POST["nome"]),
        "cpf" => trim($_POST["cpf"]),
        "data_nascimento" => $_POST["data_nascimento"],
        "telefone" => trim($_POST["telefone"]),
        "email" => trim($_POST["email"]),
        "sobrenome" => trim($_POST["sobrenome"] ?? ""),
        "genero" => trim($_POST["genero"] ?? ""),
        "cns" => trim($_POST["cns"] ?? ""),
        "data_cadastro" => trim($_POST["data_cadastro"] ?? ""),
        "cargo_id" => ($_POST["cargo_id"] ?? ""),
        "conselho" => trim($_POST["conselho"]),
        "status" => ($_POST["status"] ?? "ativo")
    ];
    $senha = $_POST["senha"];
    if ($primeiro) {
        $registro["id"] = "";
        $registro["cargo_id"] = $pdo->query("SELECT id FROM cargos WHERE perfil = 'admin' ORDER BY id LIMIT 1")->fetchColumn();
        $registro["status"] = "ativo";
    }

    if ($registro["nome"] == "" || $registro["data_nascimento"] == "" || $registro["telefone"] == "" || $registro["email"] == "" || $registro["sobrenome"] == "" || $registro["genero"] == "" || $registro["cns"] == "" || $registro["data_cadastro"] == "" || $registro["cargo_id"] == "" || $registro["conselho"] == "") {
        $erro = "Preencha todos os campos. Em conselho, escreva Não se aplica quando não houver.";
    } else if (!preg_match("/^[0-9]{15}$/", $registro["cns"]) || !filter_var($registro["email"], FILTER_VALIDATE_EMAIL) || strlen($senha) > 32) {
        $erro = "Confira o CNS, o e-mail e o limite de 32 caracteres da senha.";
    } else if (!preg_match("/^[0-9]{11}$/", $registro["cpf"])) {
        $erro = "O CPF deve ter 11 números, sem pontos e traços.";
    } else if ($registro["id"] == "" && strlen($senha) < 8) {
        $erro = "A senha deve ter pelo menos 8 caracteres.";
    } else if ($registro["id"] != "" && $senha != "" && strlen($senha) < 8) {
        $erro = "A nova senha deve ter pelo menos 8 caracteres.";
    } else if ($registro["id"] == ($_SESSION["usuario_id"] ?? 0) && $registro["status"] != "ativo") {
        $erro = "Você não pode desativar o seu próprio acesso.";
    } else {
        try {
            if ($registro["id"] == "") {
                $hash = password_hash($senha, PASSWORD_DEFAULT);
                $comando = $pdo->prepare("INSERT INTO funcionarios (nome, cpf, data_nascimento, telefone, email, sobrenome, genero, cns, data_cadastro, cargo_id, conselho, login, senha, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $comando->execute([$registro["nome"], $registro["cpf"], $registro["data_nascimento"], $registro["telefone"], $registro["email"], $registro["sobrenome"], $registro["genero"], $registro["cns"], $registro["data_cadastro"], $registro["cargo_id"], $registro["conselho"], $primeiro ? "admin" : $registro["cpf"], $hash, $registro["status"]]);
            } else if ($senha != "") {
                $hash = password_hash($senha, PASSWORD_DEFAULT);
                $comando = $pdo->prepare("UPDATE funcionarios SET nome = ?, cpf = ?, data_nascimento = ?, telefone = ?, email = ?, sobrenome = ?, genero = ?, cns = ?, data_cadastro = ?, cargo_id = ?, conselho = ?, status = ?, senha = ? WHERE id = ?");
                $comando->execute([$registro["nome"], $registro["cpf"], $registro["data_nascimento"], $registro["telefone"], $registro["email"], $registro["sobrenome"], $registro["genero"], $registro["cns"], $registro["data_cadastro"], $registro["cargo_id"], $registro["conselho"], $registro["status"], $hash, $registro["id"]]);
            } else {
                $comando = $pdo->prepare("UPDATE funcionarios SET nome = ?, cpf = ?, data_nascimento = ?, telefone = ?, email = ?, sobrenome = ?, genero = ?, cns = ?, data_cadastro = ?, cargo_id = ?, conselho = ?, status = ? WHERE id = ?");
                $comando->execute([$registro["nome"], $registro["cpf"], $registro["data_nascimento"], $registro["telefone"], $registro["email"], $registro["sobrenome"], $registro["genero"], $registro["cns"], $registro["data_cadastro"], $registro["cargo_id"], $registro["conselho"], $registro["status"], $registro["id"]]);
            }
            header("Location: " . ($primeiro ? "login.php" : "funcionarios.php"));
            exit;
        } catch (Exception $e) {
            $erro = "Não foi possível salvar. Esse CPF já está cadastrado?";
        }
    }
} else if (!$primeiro && isset($_GET["editar"])) {
    $busca = $pdo->prepare("SELECT * FROM funcionarios WHERE id = ?");
    $busca->execute([$_GET["editar"]]);
    $encontrado = $busca->fetch();
    if ($encontrado) {
        $registro = $encontrado;
    }
}

$pesquisa = "";
if (isset($_GET["pesquisa"])) {
    $pesquisa = trim($_GET["pesquisa"]);
}

$cargos = $pdo->query("SELECT * FROM cargos ORDER BY nome")->fetchAll();

$busca_lista = $pdo->prepare("SELECT f.id, f.nome, f.cpf, f.status, c.nome AS cargo FROM funcionarios f INNER JOIN cargos c ON c.id = f.cargo_id WHERE f.nome LIKE ? OR f.cpf LIKE ? ORDER BY f.nome");
$busca_lista->execute(["%" . $pesquisa . "%", "%" . $pesquisa . "%"]);
$lista = $busca_lista->fetchAll();

include "topo.php";
?>
<h2><?= $primeiro ? "Criar o administrador" : "Funcionários" ?></h2>
<?php if ($primeiro) { ?><p>O primeiro acesso usa o login <strong>admin</strong>.</p><?php } ?>

<?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
<?php } ?>

<form method="post">
    <input type="hidden" name="id" value="<?= h($registro["id"]) ?>">

    <label>Nome</label>
    <input type="text" name="nome" maxlength="100" value="<?= h($registro["nome"]) ?>">

    <label>CPF (somente números)</label>
    <input type="text" name="cpf" maxlength="11" value="<?= h($registro["cpf"]) ?>">

    <label>Data de nascimento</label>
    <input type="date" name="data_nascimento" value="<?= h($registro["data_nascimento"]) ?>">

    <label>Telefone</label>
    <input type="text" name="telefone" maxlength="20" value="<?= h($registro["telefone"]) ?>">

    <label>E-mail</label>
    <input type="text" name="email" maxlength="100" value="<?= h($registro["email"]) ?>">

    <label>Sobrenome</label>
    <input type="text" name="sobrenome" maxlength="100" required value="<?= h($registro["sobrenome"]) ?>">

    <label>Gênero</label>
    <input type="text" name="genero" maxlength="20" required value="<?= h($registro["genero"]) ?>">

    <label>CNS (15 números)</label>
    <input type="text" name="cns" maxlength="15" required value="<?= h($registro["cns"]) ?>">

    <label>Data de cadastro</label>
    <input type="date" name="data_cadastro" maxlength="100" required value="<?= h($registro["data_cadastro"]) ?>">

    <label>Cargo</label>
    <select name="cargo_id">
        <option value="">Selecione</option>
        <?php foreach ($cargos as $cargo) { if ($primeiro && $cargo["perfil"] != "admin") continue; ?>
            <option value="<?= $cargo["id"] ?>" <?php if ($registro["cargo_id"] == $cargo["id"]) echo "selected"; ?>><?= h($cargo["nome"]) ?></option>
        <?php } ?>
    </select>

    <label>Conselho profissional (ou Não se aplica)</label>
    <input type="text" name="conselho" maxlength="40" value="<?= h($registro["conselho"]) ?>">

    <label>Status</label>
    <select name="status">
        <option value="ativo" <?php if ($registro["status"] == "ativo") echo "selected"; ?>>Ativo</option>
        <?php if (!$primeiro) { ?><option value="inativo" <?php if ($registro["status"] == "inativo") echo "selected"; ?>>Inativo</option><?php } ?>
    </select>

    <label>Senha (ao editar, deixe vazio para manter a atual)</label>
    <input type="password" name="senha" maxlength="32">

    <button type="submit">Salvar</button>
</form>

<?php if (!$primeiro) { ?>
<h3>Lista</h3>
<form method="get" class="busca">
    <input type="text" name="pesquisa" placeholder="Pesquisar por nome ou CPF" value="<?= h($pesquisa) ?>">
    <button type="submit">Pesquisar</button>
</form>

<table>
    <tr>
        <th>Nome</th>
        <th>CPF</th>
        <th>Cargo</th>
        <th>Status</th>
        <th></th>
    </tr>
    <?php foreach ($lista as $linha) { ?>
        <tr>
            <td><?= h($linha["nome"]) ?></td>
            <td><?= h($linha["cpf"]) ?></td>
            <td><?= h($linha["cargo"]) ?></td>
            <td><?= h($linha["status"]) ?></td>
            <td><a href="funcionarios.php?editar=<?= $linha["id"] ?>">Editar</a></td>
        </tr>
    <?php } ?>
</table>
<?php } ?>
<?php include "rodape.php"; ?>
