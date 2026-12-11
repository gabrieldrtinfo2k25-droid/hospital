<?php
$perfis = ["enfermeiro", "medico"];
include "seguranca.php";

$pesquisa = "";
if (isset($_GET["pesquisa"])) {
    $pesquisa = trim($_GET["pesquisa"]);
}

$paciente = false;
$atendimentos = [];
if (isset($_GET["paciente"])) {
    $busca = $pdo->prepare("SELECT id, nome, cpf FROM pacientes WHERE id = ?");
    $busca->execute([$_GET["paciente"]]);
    $paciente = $busca->fetch();

    if ($paciente) {
        $busca = $pdo->prepare("SELECT a.id, a.aberto_em, c.cid, c.diagnostico, r.nome AS risco FROM atendimentos a LEFT JOIN consultas c ON c.atendimento_id = a.id LEFT JOIN triagens t ON t.atendimento_id = a.id LEFT JOIN riscos r ON r.id = t.risco_id WHERE a.paciente_id = ? AND a.status = 'finalizado' ORDER BY a.aberto_em DESC");
        $busca->execute([$paciente["id"]]);
        $atendimentos = $busca->fetchAll();
    }
}

$busca = $pdo->prepare("SELECT id, nome, cpf FROM pacientes WHERE nome LIKE ? OR cpf LIKE ? ORDER BY nome LIMIT 50");
$busca->execute(["%" . $pesquisa . "%", "%" . $pesquisa . "%"]);
$pacientes = $busca->fetchAll();

include "topo.php";
?>
<h2>Histórico de atendimentos</h2>

<form method="get" class="busca">
    <input type="text" name="pesquisa" placeholder="Pesquisar paciente por nome ou CPF" value="<?= h($pesquisa) ?>">
    <button type="submit">Pesquisar</button>
</form>

<?php if ($paciente) { ?>
    <h3>Atendimentos de <?= h($paciente["nome"]) ?> (CPF <?= h($paciente["cpf"]) ?>)</h3>
    <?php if (count($atendimentos) == 0) { ?>
        <p>Este paciente ainda não tem atendimentos finalizados.</p>
    <?php } else { ?>
        <table>
            <tr>
                <th>Data</th>
                <th>Risco</th>
                <th>CID</th>
                <th>Diagnóstico</th>
                <th></th>
            </tr>
            <?php foreach ($atendimentos as $linha) { ?>
                <tr>
                    <td><?= date("d/m/Y H:i", strtotime($linha["aberto_em"])) ?></td>
                    <td><?= h($linha["risco"]) ?></td>
                    <td><?= h($linha["cid"]) ?></td>
                    <td><?= h($linha["diagnostico"]) ?></td>
                    <td>
                        <a href="resumo.php?atendimento=<?= $linha["id"] ?>">Ver resumo</a>
                        <?php if ($_SESSION["perfil"] == "medico") { ?>
                            | <a href="consulta.php?atendimento=<?= $linha["id"] ?>">Alterar consulta</a>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
<?php } ?>

<h3>Pacientes</h3>
<table>
    <tr>
        <th>Nome</th>
        <th>CPF</th>
        <th></th>
    </tr>
    <?php foreach ($pacientes as $linha) { ?>
        <tr>
            <td><?= h($linha["nome"]) ?></td>
            <td><?= h($linha["cpf"]) ?></td>
            <td><a href="historico.php?paciente=<?= $linha["id"] ?>&pesquisa=<?= urlencode($pesquisa) ?>">Ver atendimentos</a></td>
        </tr>
    <?php } ?>
</table>
<?php include "rodape.php"; ?>
