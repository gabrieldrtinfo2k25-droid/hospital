<?php
$perfis = ["enfermeiro", "medico"];
include "seguranca.php";

$id = "";
if (isset($_GET["atendimento"])) {
    $id = $_GET["atendimento"];
}

$busca = $pdo->prepare("SELECT a.id, a.aberto_em, a.status, p.nome, p.cpf, p.cns, p.data_nascimento, p.sexo, p.telefone, p.endereco, p.responsavel, ec.nome AS estado_civil FROM atendimentos a INNER JOIN pacientes p ON p.id = a.paciente_id INNER JOIN estados_civis ec ON ec.id = p.estado_civil_id WHERE a.id = ?");
$busca->execute([$id]);
$atendimento = $busca->fetch();

$triagem = false;
$consulta = false;
if ($atendimento) {
    $busca = $pdo->prepare("SELECT t.*, r.nome AS risco, f.nome AS enfermeiro FROM triagens t INNER JOIN riscos r ON r.id = t.risco_id INNER JOIN funcionarios f ON f.id = t.enfermeiro_id WHERE t.atendimento_id = ?");
    $busca->execute([$id]);
    $triagem = $busca->fetch();

    $busca = $pdo->prepare("SELECT c.*, f.nome AS medico, f.conselho FROM consultas c INNER JOIN funcionarios f ON f.id = c.medico_id WHERE c.atendimento_id = ?");
    $busca->execute([$id]);
    $consulta = $busca->fetch();
}

if (!$consulta || !$triagem) {
    http_response_code(404);
    exit("Resumo disponível após a conclusão do atendimento.");
}

require_once "pdf.php";
$linhas = [
    "Hospital Ninguém Morre",
    "Resumo do atendimento " . $atendimento["id"], "",
    "Paciente: " . $atendimento["nome"], "CPF: " . $atendimento["cpf"],
    "Abertura: " . date("d/m/Y H:i", strtotime($atendimento["aberto_em"])), "",
    "TRIAGEM", "Enfermeiro(a): " . $triagem["enfermeiro"]
];
$campos = [
    "risco" => "Grau de risco", "temperatura" => "Temperatura (°C)", "pressao" => "Pressão (mmHg)",
    "frequencia_cardiaca" => "Frequência cardíaca (bpm)", "frequencia_respiratoria" => "Frequência respiratória (irpm)",
    "glicemia" => "Glicemia (mg/dL)", "peso" => "Peso (kg)", "altura" => "Altura (m)", "imc" => "IMC",
    "alergias" => "Alergias", "comorbidades" => "Comorbidades", "observacoes" => "Observações"
];
foreach ($campos as $campo => $rotulo) {
    $linhas[] = "$rotulo: " . $triagem[$campo];
}
$linhas[] = "";
$linhas[] = "CONSULTA";
$linhas[] = "Médico(a): " . $consulta["medico"] . " - " . $consulta["conselho"];
$campos = ["queixa_principal" => "Queixa principal", "anamnese" => "Relato da anamnese", "cid" => "CID", "diagnostico" => "Diagnóstico", "relato_diagnostico" => "Relato do diagnóstico", "medicamento" => "Medicamento"];
foreach ($campos as $campo => $rotulo) {
    $linhas[] = "$rotulo: " . $consulta[$campo];
}
$linhas[] = "Finalizado em: " . date("d/m/Y H:i", strtotime($consulta["data_final"]));
emitirPdf($linhas, $id);
