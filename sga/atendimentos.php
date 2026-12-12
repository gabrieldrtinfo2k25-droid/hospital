<?php
$perfis = ["recepcionista"];
include "seguranca.php";

$erro = "";
$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $paciente_id = $_POST["paciente_id"];

    $abertos = $pdo->prepare("SELECT COUNT(*) FROM atendimentos WHERE paciente_id = ? AND status != 'finalizado'");
    $abertos->execute([$paciente_id]);

    if ($abertos->fetchColumn() > 0) {
        $erro = "Este paciente já tem um atendimento aberto.";
    } else {
        $comando = $pdo->prepare("INSERT INTO atendimentos (paciente_id, recepcionista_id, status, aberto_em) VALUES (?, ?, 'aguardando_triagem', NOW())");
        $comando->execute([$paciente_id, $_SESSION["usuario_id"]]);
        $mensagem = "Atendimento aberto. O paciente entrou na fila de triagem.";
    }
}

$lista = $pdo->query("SELECT a.id, a.status, a.aberto_em, p.nome, p.cpf FROM atendimentos a INNER JOIN pacientes p ON p.id = a.paciente_id WHERE a.status != 'finalizado' ORDER BY a.aberto_em")->fetchAll();

include "topo.php";
?>
<h2>Atendimentos em andamento</h2>

<?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
<?php } ?>
<?php if ($mensagem != "") { ?>
    <p class="ok"><?= h($mensagem) ?></p>
<?php } ?>

<p>Para abrir um novo atendimento, use o botão na lista de <a href="pacientes.php">pacientes</a>.</p>

<table>
    <tr>
        <th>Paciente</th>
        <th>CPF</th>
        <th>Aberto em</th>
        <th>Situação</th>
    </tr>
    <?php foreach ($lista as $linha) { ?>
        <tr>
            <td><?= h($linha["nome"]) ?></td>
            <td><?= h($linha["cpf"]) ?></td>
            <td><?= date("d/m/Y H:i", strtotime($linha["aberto_em"])) ?></td>
            <td><?= h(str_replace("_", " ", $linha["status"])) ?></td>
        </tr>
    <?php } ?>
</table>
<?php include "rodape.php"; ?>
