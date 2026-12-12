<?php
$perfis = ["recepcionista"];
include "seguranca.php";

$erro = "";
$registro = ["id" => "", "nome" => "", "cpf" => "", "cns" => "", "data_nascimento" => "", "sexo" => "", "telefone" => "", "endereco" => "", "naturalidade" => "", "estado_civil_id" => "", "escolaridade" => "", "responsavel" => "", "email" => "", "nome_mae" => ""];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $registro = [
        "id" => $_POST["id"],
        "nome" => trim($_POST["nome"]),
        "cpf" => trim($_POST["cpf"]),
        "cns" => trim($_POST["cns"]),
        "data_nascimento" => $_POST["data_nascimento"],
        "sexo" => $_POST["sexo"],
        "telefone" => trim($_POST["telefone"]),
        "endereco" => trim($_POST["endereco"]),
        "naturalidade" => trim($_POST["naturalidade"] ?? ""),
        "estado_civil_id" => $_POST["estado_civil_id"],
        "escolaridade" => trim($_POST["escolaridade"]),
        "responsavel" => trim($_POST["responsavel"]),
        "email" => trim($_POST["email"] ?? ""),
        "nome_mae" => trim($_POST["nome_mae"] ?? "")
    ];

    if ($registro["nome_mae"] == "" || !filter_var($registro["email"], FILTER_VALIDATE_EMAIL) || $registro["nome"] == "" || $registro["data_nascimento"] == "" || $registro["sexo"] == "" || $registro["telefone"] == "" || $registro["endereco"] == "" || $registro["naturalidade"] == "" || $registro["estado_civil_id"] == "") {
        $erro = "Preencha todos os campos obrigatórios.";
    } else if (!preg_match("/^[0-9]{11}$/", $registro["cpf"])) {
        $erro = "O CPF deve ter 11 números, sem pontos e traços.";
    } else if (!preg_match("/^[0-9]{15}$/", $registro["cns"])) {
        $erro = "O cartão do SUS (CNS) deve ter 15 números.";
    } else {
        try {
            if ($registro["id"] == "") {
                $comando = $pdo->prepare("INSERT INTO pacientes (nome, cpf, cns, data_nascimento, sexo, telefone, endereco, naturalidade, estado_civil_id, escolaridade, responsavel, email, nome_mae) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $comando->execute([$registro["nome"], $registro["cpf"], $registro["cns"], $registro["data_nascimento"], $registro["sexo"], $registro["telefone"], $registro["endereco"], $registro["naturalidade"], $registro["estado_civil_id"], $registro["escolaridade"], $registro["responsavel"], $registro["email"], $registro["nome_mae"]]);
            } else {
                $comando = $pdo->prepare("UPDATE pacientes SET nome = ?, cpf = ?, cns = ?, data_nascimento = ?, sexo = ?, telefone = ?, endereco = ?, cidade_id = IF(BINARY naturalidade = BINARY ?, cidade_id, NULL), naturalidade = ?, estado_civil_id = ?, escolaridade = ?, responsavel = ?, email = ?, nome_mae = ? WHERE id = ?");
                $comando->execute([$registro["nome"], $registro["cpf"], $registro["cns"], $registro["data_nascimento"], $registro["sexo"], $registro["telefone"], $registro["endereco"], $registro["naturalidade"], $registro["naturalidade"], $registro["estado_civil_id"], $registro["escolaridade"], $registro["responsavel"], $registro["email"], $registro["nome_mae"], $registro["id"]]);
            }
            header("Location: pacientes.php");
            exit;
        } catch (Exception $e) {
            $erro = "Não foi possível salvar. Esse CPF ou CNS já está cadastrado?";
        }
    }
} else if (isset($_GET["editar"])) {
    $busca = $pdo->prepare("SELECT * FROM pacientes WHERE id = ?");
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

$estados_civis = $pdo->query("SELECT * FROM estados_civis ORDER BY nome")->fetchAll();

$busca_lista = $pdo->prepare("SELECT id, nome, cpf, telefone FROM pacientes WHERE nome LIKE ? OR cpf LIKE ? ORDER BY nome");
$busca_lista->execute(["%" . $pesquisa . "%", "%" . $pesquisa . "%"]);
$lista = $busca_lista->fetchAll();

include "topo.php";
?>
<h2>Pacientes</h2>

<?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
<?php } ?>


<form method="post">
    <input type="hidden" name="id" value="<?= h($registro["id"]) ?>">

    <label>Nome</label>
    <input type="text" name="nome" maxlength="100" value="<?= h($registro["nome"]) ?>">

    <label>CPF (somente números)</label>
    <input type="text" name="cpf" maxlength="11" value="<?= h($registro["cpf"]) ?>">

    <label>Cartão do SUS - CNS (15 números)</label>
    <input type="text" name="cns" maxlength="15" value="<?= h($registro["cns"]) ?>">

    <label>Data de nascimento</label>
    <input type="date" name="data_nascimento" value="<?= h($registro["data_nascimento"]) ?>">

    <label>Gênero</label>
    <select name="sexo">
        <option value="">Selecione</option>
        <option value="Feminino" <?php if ($registro["sexo"] == "Feminino") echo "selected"; ?>>Feminino</option>
        <option value="Masculino" <?php if ($registro["sexo"] == "Masculino") echo "selected"; ?>>Masculino</option>
        <option value="Outro" <?php if ($registro["sexo"] == "Outro") echo "selected"; ?>>Outro</option>
    </select>

    <label>Telefone</label>
    <input type="text" name="telefone" maxlength="20" value="<?= h($registro["telefone"]) ?>">

    <label>Endereço</label>
    <input type="text" name="endereco" maxlength="200" value="<?= h($registro["endereco"]) ?>">

    <label for="naturalidade">Naturalidade (cidade de nascimento)</label>
    <input id="naturalidade" name="naturalidade" type="text" maxlength="120" placeholder="Ex.: Fortaleza" required value="<?= h($registro["naturalidade"]) ?>">

    <label>Estado civil</label>
    <select name="estado_civil_id">
        <option value="">Selecione</option>
        <?php foreach ($estados_civis as $estado_civil) { ?>
            <option value="<?= $estado_civil["id"] ?>" <?php if ($registro["estado_civil_id"] == $estado_civil["id"]) echo "selected"; ?>><?= h($estado_civil["nome"]) ?></option>
        <?php } ?>
    </select>

    <label>E-mail</label>
    <input type="email" name="email" maxlength="100" required value="<?= h($registro["email"]) ?>">

    <label>Nome da mãe</label>
    <input type="text" name="nome_mae" maxlength="100" required value="<?= h($registro["nome_mae"]) ?>">

    <label>Escolaridade (opcional)</label>
    <input type="text" name="escolaridade" maxlength="60" value="<?= h($registro["escolaridade"]) ?>">

    <label>Responsável (opcional)</label>
    <input type="text" name="responsavel" maxlength="100" value="<?= h($registro["responsavel"]) ?>">

    <button type="submit">Salvar</button>
</form>

<h3>Lista</h3>
<form method="get" class="busca">
    <input type="text" name="pesquisa" placeholder="Pesquisar por nome ou CPF" value="<?= h($pesquisa) ?>">
    <button type="submit">Pesquisar</button>
</form>

<table>
    <tr>
        <th>Nome</th>
        <th>CPF</th>
        <th>Telefone</th>
        <th></th>
        <th></th>
    </tr>
    <?php foreach ($lista as $linha) { ?>
        <tr>
            <td><?= h($linha["nome"]) ?></td>
            <td><?= h($linha["cpf"]) ?></td>
            <td><?= h($linha["telefone"]) ?></td>
            <td><a href="pacientes.php?editar=<?= $linha["id"] ?>">Editar</a></td>
            <td>
                <form method="post" action="atendimentos.php" onsubmit="return confirm('Abrir atendimento para este paciente?')">
                    <input type="hidden" name="paciente_id" value="<?= $linha["id"] ?>">
                    <button type="submit">Abrir atendimento</button>
                </form>
            </td>
        </tr>
    <?php } ?>
</table>
<?php include "rodape.php"; ?>
