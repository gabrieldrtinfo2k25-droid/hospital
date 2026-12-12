<?php
$perfis = ["enfermeiro"];
include "seguranca.php";

$erro = "";
$campos = ["temperatura", "pressao", "frequencia_cardiaca", "frequencia_respiratoria", "glicemia", "peso", "altura", "alergias", "comorbidades", "observacoes", "risco_id"];

$atendimento_id = $_POST["atendimento_id"] ?? $_GET["atendimento"] ?? "";

$atendimento = false;
$triagem = false;
if ($atendimento_id != "") {
    $busca = $pdo->prepare("SELECT a.id, a.status, p.nome, p.cpf FROM atendimentos a INNER JOIN pacientes p ON p.id = a.paciente_id WHERE a.id = ? AND a.status != 'finalizado'");
    $busca->execute([$atendimento_id]);
    $atendimento = $busca->fetch();

    $busca = $pdo->prepare("SELECT * FROM triagens WHERE atendimento_id = ?");
    $busca->execute([$atendimento_id]);
    $triagem = $busca->fetch();
}

$form = [];
foreach ($campos as $campo) {
    $form[$campo] = "";
}
if ($triagem) {
    $form = $triagem;
}

if ($atendimento && $_SERVER["REQUEST_METHOD"] == "POST") {
    foreach ($campos as $campo) {
        $form[$campo] = trim($_POST[$campo]);
    }

    $faltou = in_array("", array_intersect_key($form, array_flip($campos)), true);

    $numericos = ["temperatura", "frequencia_cardiaca", "frequencia_respiratoria", "glicemia", "peso", "altura"];
    $numeros_ok = true;
    foreach ($numericos as $campo) {
        $form[$campo] = str_replace(",", ".", $form[$campo]);
        if (!is_numeric($form[$campo]) || $form[$campo] <= 0) {
            $numeros_ok = false;
        }
    }

    if ($faltou) {
        $erro = "Preencha todos os campos. Use Nenhuma ou Sem observações quando for o caso.";
    } else if (!$numeros_ok) {
        $erro = "Confira os valores numéricos. Eles devem ser maiores que zero.";
    } else if ($form["altura"] > 3) {
        $erro = "Informe a altura em metros, por exemplo 1,70.";
    } else if (!preg_match("/^[0-9]{2,3}\/[0-9]{2,3}$/", $form["pressao"])) {
        $erro = "Informe a pressão no formato 120/80.";
    } else {
        $imc = round($form["peso"] / ($form["altura"] * $form["altura"]), 2);

        try {
            $pdo->beginTransaction();
            if ($triagem) {
                $comando = $pdo->prepare("UPDATE triagens SET enfermeiro_id = ?, temperatura = ?, pressao = ?, frequencia_cardiaca = ?, frequencia_respiratoria = ?, glicemia = ?, peso = ?, altura = ?, imc = ?, alergias = ?, comorbidades = ?, observacoes = ?, risco_id = ? WHERE atendimento_id = ?");
                $comando->execute([$_SESSION["usuario_id"], $form["temperatura"], $form["pressao"], $form["frequencia_cardiaca"], $form["frequencia_respiratoria"], $form["glicemia"], $form["peso"], $form["altura"], $imc, $form["alergias"], $form["comorbidades"], $form["observacoes"], $form["risco_id"], $atendimento_id]);
            } else {
                $comando = $pdo->prepare("INSERT INTO triagens (atendimento_id, enfermeiro_id, temperatura, pressao, frequencia_cardiaca, frequencia_respiratoria, glicemia, peso, altura, imc, alergias, comorbidades, observacoes, risco_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $comando->execute([$atendimento_id, $_SESSION["usuario_id"], $form["temperatura"], $form["pressao"], $form["frequencia_cardiaca"], $form["frequencia_respiratoria"], $form["glicemia"], $form["peso"], $form["altura"], $imc, $form["alergias"], $form["comorbidades"], $form["observacoes"], $form["risco_id"]]);
            }

            $comando = $pdo->prepare("UPDATE atendimentos SET status = 'aguardando_consulta' WHERE id = ?");
            $comando->execute([$atendimento_id]);

            $pdo->commit();
            header("Location: triagem.php?salvo=1");
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $erro = "Não foi possível salvar a triagem. Confira os valores informados.";
        }
    }
}

$riscos = $pdo->query("SELECT * FROM riscos ORDER BY prioridade")->fetchAll();
$fila = $pdo->query("SELECT a.id, a.status, a.aberto_em, p.nome, p.cpf FROM atendimentos a INNER JOIN pacientes p ON p.id = a.paciente_id WHERE a.status != 'finalizado' ORDER BY a.aberto_em")->fetchAll();

include "topo.php";
?>
<h2>Triagem</h2>

<?php if (isset($_GET["salvo"])) { ?>
    <p class="ok">Triagem salva. O paciente aguarda a consulta.</p>
<?php } ?>
<?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
<?php } ?>

<?php if ($atendimento) { ?>
    <h3>Paciente: <?= h($atendimento["nome"]) ?> (CPF <?= h($atendimento["cpf"]) ?>)</h3>

    <form method="post">
        <input type="hidden" name="atendimento_id" value="<?= h($atendimento["id"]) ?>">

        <label>Temperatura (°C)</label>
        <input type="text" name="temperatura" value="<?= h($form["temperatura"]) ?>">

        <label>Pressão arterial (exemplo: 120/80)</label>
        <input type="text" name="pressao" maxlength="10" value="<?= h($form["pressao"]) ?>">

        <label>Frequência cardíaca (bpm)</label>
        <input type="text" name="frequencia_cardiaca" value="<?= h($form["frequencia_cardiaca"]) ?>">

        <label>Frequência respiratória (irpm)</label>
        <input type="text" name="frequencia_respiratoria" value="<?= h($form["frequencia_respiratoria"]) ?>">

        <label>Glicemia (mg/dL)</label>
        <input type="text" name="glicemia" value="<?= h($form["glicemia"]) ?>">

        <label>Peso (kg)</label>
        <input type="text" name="peso" value="<?= h($form["peso"]) ?>">

        <label>Altura (metros, exemplo: 1,70)</label>
        <input type="text" name="altura" value="<?= h($form["altura"]) ?>">

        <label>Alergias</label>
        <textarea name="alergias" rows="2"><?= h($form["alergias"]) ?></textarea>

        <label>Comorbidades</label>
        <textarea name="comorbidades" rows="2"><?= h($form["comorbidades"]) ?></textarea>

        <label>Observações</label>
        <textarea name="observacoes" rows="3"><?= h($form["observacoes"]) ?></textarea>

        <label>Grau de risco</label>
        <select name="risco_id">
            <option value="">Selecione</option>
            <?php foreach ($riscos as $risco) { ?>
                <option value="<?= $risco["id"] ?>" <?php if ($form["risco_id"] == $risco["id"]) echo "selected"; ?>><?= h($risco["nome"]) ?></option>
            <?php } ?>
        </select>

        <p>O IMC é calculado automaticamente ao salvar.</p>
        <button type="submit">Salvar triagem</button>
    </form>
<?php } else { ?>
    <h3>Fila de atendimentos</h3>
    <table>
        <tr>
            <th>Paciente</th>
            <th>CPF</th>
            <th>Aberto em</th>
            <th>Situação</th>
            <th></th>
        </tr>
        <?php foreach ($fila as $linha) { ?>
            <tr>
                <td><?= h($linha["nome"]) ?></td>
                <td><?= h($linha["cpf"]) ?></td>
                <td><?= date("d/m/Y H:i", strtotime($linha["aberto_em"])) ?></td>
                <td><?= h(str_replace("_", " ", $linha["status"])) ?></td>
                <td>
                    <a href="triagem.php?atendimento=<?= $linha["id"] ?>">
                        <?php if ($linha["status"] == "aguardando_triagem") { echo "Fazer triagem"; } else { echo "Alterar triagem"; } ?>
                    </a>
                </td>
            </tr>
        <?php } ?>
    </table>
<?php } ?>
<?php include "rodape.php"; ?>
