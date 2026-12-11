<?php
$perfis = ["medico"];
include "seguranca.php";

$erro = "";
$campos = ["queixa_principal", "anamnese", "cid", "diagnostico", "relato_diagnostico", "medicamento"];

$atendimento_id = $_POST["atendimento_id"] ?? $_GET["atendimento"] ?? "";

$atendimento = false;
$triagem = false;
$consulta_salva = false;
if ($atendimento_id != "") {
    $busca = $pdo->prepare("SELECT a.id, a.status, a.paciente_id, p.nome, p.cpf FROM atendimentos a INNER JOIN pacientes p ON p.id = a.paciente_id WHERE a.id = ? AND a.status != 'aguardando_triagem'");
    $busca->execute([$atendimento_id]);
    $atendimento = $busca->fetch();

    $busca = $pdo->prepare("SELECT t.*, r.nome AS risco FROM triagens t INNER JOIN riscos r ON r.id = t.risco_id WHERE t.atendimento_id = ?");
    $busca->execute([$atendimento_id]);
    $triagem = $busca->fetch();

    $busca = $pdo->prepare("SELECT * FROM consultas WHERE atendimento_id = ?");
    $busca->execute([$atendimento_id]);
    $consulta_salva = $busca->fetch();
}

$form = [];
foreach ($campos as $campo) {
    $form[$campo] = "";
}
if ($consulta_salva) {
    $form = $consulta_salva;
}

if ($atendimento && $triagem && $_SERVER["REQUEST_METHOD"] == "POST") {
    foreach ($campos as $campo) {
        $form[$campo] = trim($_POST[$campo]);
    }

    $faltou = in_array("", array_intersect_key($form, array_flip($campos)), true);

    if ($faltou) {
        $erro = "Preencha todos os campos. Em medicamento, escreva Não indicado quando for o caso.";
    } else {
        try {
            $pdo->beginTransaction();
            if ($consulta_salva) {
                $comando = $pdo->prepare("UPDATE consultas SET medico_id = ?, queixa_principal = ?, anamnese = ?, cid = ?, diagnostico = ?, relato_diagnostico = ?, medicamento = ?, data_final = NOW() WHERE atendimento_id = ?");
                $comando->execute([$_SESSION["usuario_id"], $form["queixa_principal"], $form["anamnese"], $form["cid"], $form["diagnostico"], $form["relato_diagnostico"], $form["medicamento"], $atendimento_id]);
            } else {
                $comando = $pdo->prepare("INSERT INTO consultas (atendimento_id, medico_id, queixa_principal, anamnese, cid, diagnostico, relato_diagnostico, medicamento, data_final) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                $comando->execute([$atendimento_id, $_SESSION["usuario_id"], $form["queixa_principal"], $form["anamnese"], $form["cid"], $form["diagnostico"], $form["relato_diagnostico"], $form["medicamento"]]);
            }

            $comando = $pdo->prepare("UPDATE atendimentos SET status = 'finalizado' WHERE id = ?");
            $comando->execute([$atendimento_id]);

            $pdo->commit();
            header("Location: resumo.php?atendimento=" . $atendimento_id);
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $erro = "Não foi possível salvar a consulta. Confira os dados.";
        }
    }
}

$fila = $pdo->query("SELECT a.id, a.aberto_em, p.nome, p.cpf, r.nome AS risco FROM atendimentos a INNER JOIN pacientes p ON p.id = a.paciente_id INNER JOIN triagens t ON t.atendimento_id = a.id INNER JOIN riscos r ON r.id = t.risco_id WHERE a.status = 'aguardando_consulta' ORDER BY r.prioridade, a.aberto_em")->fetchAll();

include "topo.php";
?>
<h2>Consulta médica</h2>

<?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
<?php } ?>

<?php if ($atendimento && $triagem) { ?>
    <h3>Paciente: <?= h($atendimento["nome"]) ?> (CPF <?= h($atendimento["cpf"]) ?>)</h3>
    <p><a href="historico.php?paciente=<?= $atendimento["paciente_id"] ?>" target="_blank">Ver histórico do paciente</a></p>

    <h3>Triagem</h3>
    <table>
        <tr><th>Risco</th><td><?= h($triagem["risco"]) ?></td></tr>
        <tr><th>Temperatura</th><td><?= h($triagem["temperatura"]) ?> °C</td></tr>
        <tr><th>Pressão</th><td><?= h($triagem["pressao"]) ?></td></tr>
        <tr><th>Freq. cardíaca</th><td><?= h($triagem["frequencia_cardiaca"]) ?> bpm</td></tr>
        <tr><th>Freq. respiratória</th><td><?= h($triagem["frequencia_respiratoria"]) ?> irpm</td></tr>
        <tr><th>Glicemia</th><td><?= h($triagem["glicemia"]) ?> mg/dL</td></tr>
        <tr><th>Peso / Altura</th><td><?= h($triagem["peso"]) ?> kg / <?= h($triagem["altura"]) ?> m</td></tr>
        <tr><th>IMC</th><td><?= h($triagem["imc"]) ?></td></tr>
        <tr><th>Alergias</th><td><?= h($triagem["alergias"]) ?></td></tr>
        <tr><th>Comorbidades</th><td><?= h($triagem["comorbidades"]) ?></td></tr>
        <tr><th>Observações</th><td><?= h($triagem["observacoes"]) ?></td></tr>
    </table>

    <h3>Dados da consulta</h3>
    <form method="post">
        <input type="hidden" name="atendimento_id" value="<?= h($atendimento["id"]) ?>">

        <label>Queixa principal</label>
        <textarea name="queixa_principal" rows="2"><?= h($form["queixa_principal"]) ?></textarea>

        <label>Relato da anamnese</label>
        <textarea name="anamnese" rows="4"><?= h($form["anamnese"]) ?></textarea>

        <label>CID</label>
        <input type="text" name="cid" maxlength="10" value="<?= h($form["cid"]) ?>">

        <label>Diagnóstico</label>
        <textarea name="diagnostico" rows="2"><?= h($form["diagnostico"]) ?></textarea>

        <label>Relato do diagnóstico</label>
        <textarea name="relato_diagnostico" rows="4"><?= h($form["relato_diagnostico"]) ?></textarea>

        <label>Medicamento para tratamento</label>
        <textarea name="medicamento" rows="2"><?= h($form["medicamento"]) ?></textarea>

        <p>A data e o horário finais são registrados automaticamente ao salvar.</p>
        <button type="submit">Salvar e finalizar atendimento</button>
    </form>
<?php } else { ?>
    <h3>Fila (do mais urgente para o menos urgente)</h3>
    <table>
        <tr>
            <th>Paciente</th>
            <th>CPF</th>
            <th>Risco</th>
            <th>Aberto em</th>
            <th></th>
        </tr>
        <?php foreach ($fila as $linha) { ?>
            <tr>
                <td><?= h($linha["nome"]) ?></td>
                <td><?= h($linha["cpf"]) ?></td>
                <td><?= h($linha["risco"]) ?></td>
                <td><?= date("d/m/Y H:i", strtotime($linha["aberto_em"])) ?></td>
                <td><a href="consulta.php?atendimento=<?= $linha["id"] ?>">Atender</a></td>
            </tr>
        <?php } ?>
    </table>
<?php } ?>
<?php include "rodape.php"; ?>
