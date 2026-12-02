<?php
/**
 * Preenchimento do modelo .docx (marcadores {{campo}}) usando apenas ZipArchive.
 */
declare(strict_types=1);

const DOCX_QUEBRA_PAGINA = '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';

/** O Word às vezes "quebra" {{campo}} em vários pedaços de XML; isto junta de novo. */
function docx_normalizar_marcadores(string $xml): string
{
    return preg_replace_callback(
        '/\{(?:<[^>]+>)*\{(?:<[^>]+>|[^{}<])*?\}(?:<[^>]+>)*\}/u',
        fn($m) => strip_tags($m[0]),
        $xml
    );
}

function docx_trocar(string $xml, array $campos): string
{
    return preg_replace_callback('/\{\{\s*([\p{L}\w]+)\s*\}\}/u', function ($m) use ($campos) {
        $k = mb_strtolower($m[1]);
        if (!array_key_exists($k, $campos)) {
            return $m[0]; // deixa visível para o usuário perceber o campo sem valor
        }
        return htmlspecialchars((string)$campos[$k], ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }, $xml);
}

/** Lista os marcadores encontrados em um modelo (para conferência na tela de modelos). */
function docx_marcadores(string $conteudo): array
{
    $xml = docx_ler_parte($conteudo, 'word/document.xml');
    preg_match_all('/\{\{\s*([\p{L}\w]+)\s*\}\}/u', docx_normalizar_marcadores($xml), $m);
    return array_values(array_unique(array_map('mb_strtolower', $m[1])));
}

function docx_ler_parte(string $conteudo, string $parte): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'dcx');
    file_put_contents($tmp, $conteudo);
    $zip = new ZipArchive();
    if ($zip->open($tmp) !== true) {
        unlink($tmp);
        throw new RuntimeException('Arquivo .docx inválido.');
    }
    $xml = $zip->getFromName($parte);
    $zip->close();
    unlink($tmp);
    if ($xml === false) {
        throw new RuntimeException('Arquivo .docx inválido (sem ' . $parte . ').');
    }
    return $xml;
}

/**
 * Gera um .docx com uma declaração por aluno (uma por página).
 * @param string $modelo  bytes do .docx modelo
 * @param array  $lista   lista de arrays de campos (um por aluno)
 * @return string bytes do .docx gerado
 */
function docx_gerar(string $modelo, array $lista): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'dcx');
    file_put_contents($tmp, $modelo);
    $zip = new ZipArchive();
    if ($zip->open($tmp) !== true) {
        throw new RuntimeException('Não foi possível abrir o modelo .docx.');
    }

    // Corpo do documento: repete o conteúdo para cada aluno
    $xml = docx_normalizar_marcadores($zip->getFromName('word/document.xml'));
    if (!preg_match('/^(.*<w:body>)(.*?)(<w:sectPr\b(?:(?!<w:sectPr\b).)*<\/w:body>.*)$/s', $xml, $p)) {
        throw new RuntimeException('Estrutura do modelo .docx não reconhecida.');
    }
    [$_, $inicio, $miolo, $fim] = $p;

    $partes = [];
    $idDesenho = 1000;
    foreach (array_values($lista) as $i => $campos) {
        $bloco = docx_trocar($miolo, $campos);
        // ids de imagens precisam ser únicos no documento
        $bloco = preg_replace_callback('/(<wp:docPr\b[^>]*\bid=")\d+(")/', function ($m) use (&$idDesenho) {
            return $m[1] . (++$idDesenho) . $m[2];
        }, $bloco);
        if ($i > 0) {
            $bloco = docx_quebra_antes($bloco);
        }
        $partes[] = $bloco;
    }
    $zip->addFromString('word/document.xml', $inicio . implode('', $partes) . $fim);

    // Cabeçalhos e rodapés: só os campos gerais (do primeiro aluno)
    $primeiro = $lista[array_key_first($lista)] ?? [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $nome = $zip->getNameIndex($i);
        if (preg_match('#^word/(header|footer)\d*\.xml$#', $nome)) {
            $conteudo = docx_normalizar_marcadores($zip->getFromName($nome));
            $zip->addFromString($nome, docx_trocar($conteudo, $primeiro));
        }
    }
    $zip->close();
    $saida = file_get_contents($tmp);
    unlink($tmp);
    return $saida;
}

/** Faz o primeiro parágrafo do bloco começar em nova página (sem gerar página em branco). */
function docx_quebra_antes(string $bloco): string
{
    if (!preg_match('/<w:p\b[^>]*?(?<!\/)>/', $bloco, $m, PREG_OFFSET_CAPTURE)) {
        return DOCX_QUEBRA_PAGINA . $bloco;
    }
    $pos = $m[0][1] + strlen($m[0][0]);
    $resto = substr($bloco, $pos);
    if (preg_match('/^<w:pPr>(<w:pStyle\b[^>]*\/>)?/', $resto, $pp)) {
        $ins = $pos + strlen($pp[0]);
        return substr($bloco, 0, $ins) . '<w:pageBreakBefore/>' . substr($bloco, $ins);
    }
    return substr($bloco, 0, $pos) . '<w:pPr><w:pageBreakBefore/></w:pPr>' . $resto;
}

function nome_arquivo(string $s): string
{
    $s = slug($s);
    return $s !== '' ? substr($s, 0, 80) : 'declaracao';
}
