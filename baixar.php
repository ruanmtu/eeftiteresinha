<?php
require __DIR__ . '/app/carregar.php';
exigir_login();
garantir_modelo_padrao();

$data = DateTime::createFromFormat('!Y-m-d', (string)($_GET['data'] ?? '')) ?: new DateTime('today');

if (!empty($_GET['aluno'])) {
    $alunos = q('SELECT * FROM alunos WHERE id = ?', [(int)$_GET['aluno']])->fetchAll();
    $turmaId = $alunos ? (int)$alunos[0]['turma_id'] : 0;
} else {
    $turmaId = (int)($_GET['turma'] ?? 0);
    $alunos = q('SELECT * FROM alunos WHERE turma_id = ? ORDER BY nome', [$turmaId])->fetchAll();
}
$turma = q('SELECT * FROM turmas WHERE id = ?', [$turmaId])->fetch();
if (!$turma || !$alunos) {
    http_response_code(404);
    exit('Nada para gerar.');
}
$modeloId = (int)($turma['modelo_id'] ?? 0) ?: modelo_padrao_id();
$st = db()->prepare('SELECT arquivo FROM modelos WHERE id = ?');
$st->execute([$modeloId]);
$modelo = $st->fetchColumn();
if (is_resource($modelo)) {
    $modelo = stream_get_contents($modelo);
}
if (!$modelo) {
    http_response_code(500);
    exit('Modelo de declaração não encontrado. Envie um em Modelos.');
}

function enviar(string $conteudo, string $nome, string $tipo): never
{
    header('Content-Type: ' . $tipo);
    header('Content-Disposition: attachment; filename="' . $nome . '"');
    header('Content-Length: ' . strlen($conteudo));
    header('Cache-Control: private, no-store');
    echo $conteudo;
    exit;
}

$docxMime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

if (!empty($_GET['zip']) && count($alunos) > 1) {
    $tmp = tempnam(sys_get_temp_dir(), 'zip');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE);
    $usados = [];
    foreach ($alunos as $a) {
        $base = nome_arquivo($a['nome']);
        $n = $base; $i = 2;
        while (isset($usados[$n])) { $n = $base . '_' . $i++; }
        $usados[$n] = true;
        $zip->addFromString($n . '.docx', docx_gerar($modelo, [campos_declaracao($a, $turma, $data)]));
    }
    $zip->close();
    $c = file_get_contents($tmp);
    unlink($tmp);
    enviar($c, 'declaracoes_' . nome_arquivo($turma['turma']) . '.zip', 'application/zip');
}

$lista = array_map(fn($a) => campos_declaracao($a, $turma, $data), $alunos);
$nome = count($alunos) === 1
    ? 'declaracao_' . nome_arquivo($alunos[0]['nome']) . '.docx'
    : 'declaracoes_' . nome_arquivo($turma['turma']) . '.docx';
enviar(docx_gerar($modelo, $lista), $nome, $docxMime);
