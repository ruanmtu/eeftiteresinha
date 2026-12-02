<?php
/**
 * Leitura do JSON e montagem dos campos de cada declaração.
 */
declare(strict_types=1);

const CHAVES_NOME      = ['nome', 'aluno', 'nome_aluno', 'nome_do_aluno', 'estudante'];
const CHAVES_MATRICULA = ['matricula', 'matricula_sige', 'sige', 'ra', 'registro', 'codigo'];
const CHAVES_MEDIAS    = ['medias', 'notas', 'disciplinas', 'componentes', 'medias_finais'];

/**
 * Aceita, por exemplo:
 * {"turma":"9º Ano A","alunos":[{"nome":"...","matricula":"...","medias":{"Língua Portuguesa":8.5,...}}]}
 * ou uma lista direta de alunos, ou alunos com as disciplinas soltas no próprio objeto.
 * @return array{0: array, 1: array, 2: array}  [gerais, alunos, avisos]
 */
function ler_json(string $texto): array
{
    $texto = preg_replace('/^\xEF\xBB\xBF/', '', trim($texto));
    // tolera o JSON vindo dentro de ```json ... ``` (copiado direto da IA)
    if (preg_match('/```(?:json)?\s*(.*?)```/s', $texto, $m)) {
        $texto = $m[1];
    }
    try {
        $dados = json_decode($texto, true, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        throw new InvalidArgumentException('JSON inválido: ' . $e->getMessage() . '. Confira se copiou o texto completo.');
    }

    $gerais = [];
    $lista = null;
    if (is_array($dados) && array_is_list($dados)) {
        $lista = $dados;
    } elseif (is_array($dados)) {
        foreach ($dados as $k => $v) {
            if (is_array($v) && array_is_list($v) && $lista === null) {
                $lista = $v;
            } elseif (!is_array($v)) {
                $gerais[slug((string)$k)] = $v;
            }
        }
    }
    if (!$lista) {
        throw new InvalidArgumentException('Não encontrei a lista de alunos no JSON (ex.: "alunos": [ ... ]).');
    }

    $alunos = [];
    $avisos = [];
    foreach ($lista as $i => $item) {
        $n = $i + 1;
        if (!is_array($item)) {
            $avisos[] = "Item $n ignorado: não é um objeto.";
            continue;
        }
        $nome = '';
        $matricula = '';
        $medias = [];
        $extras = [];
        foreach ($item as $k => $v) {
            $s = slug((string)$k);
            if (in_array($s, CHAVES_NOME, true)) {
                $nome = trim((string)$v);
            } elseif (in_array($s, CHAVES_MATRICULA, true)) {
                $matricula = trim((string)$v);
            } elseif (in_array($s, CHAVES_MEDIAS, true) && is_array($v)) {
                foreach ($v as $disc => $valor) {
                    // aceita {"Matemática": 8} ou [{"disciplina":"Matemática","media":8}]
                    if (is_array($valor)) {
                        $disc = $valor['disciplina'] ?? $valor['nome'] ?? $valor['componente'] ?? '';
                        $valor = $valor['media'] ?? $valor['média'] ?? $valor['nota'] ?? $valor['valor'] ?? null;
                    }
                    $nota = converter_nota($valor);
                    if ($disc === '' || $nota === null) {
                        $avisos[] = ($nome ?: "Item $n") . ": média inválida em \"$disc\".";
                        continue;
                    }
                    $medias[chave_disciplina((string)$disc)] = $nota;
                }
            } elseif (!is_array($v)) {
                $chave = chave_disciplina((string)$k);
                if (isset(DISCIPLINAS[$chave]) && converter_nota($v) !== null) {
                    $medias[$chave] = converter_nota($v); // disciplina solta no objeto do aluno
                } else {
                    $extras[$s] = $v;
                }
            }
        }
        if ($nome === '') {
            $avisos[] = "Item $n ignorado: sem nome do aluno.";
            continue;
        }
        if (!$medias) {
            $avisos[] = "$nome: ignorado(a), nenhuma média encontrada.";
            continue;
        }
        $faltando = array_diff(array_keys(DISCIPLINAS), array_keys($medias));
        if ($faltando) {
            $avisos[] = "$nome: sem média em " . implode(', ', array_map(fn($k) => DISCIPLINAS[$k], $faltando)) . '.';
        }
        $desconhecidas = array_diff(array_keys($medias), array_keys(DISCIPLINAS));
        if ($desconhecidas) {
            $avisos[] = "$nome: disciplina(s) fora do modelo: " . implode(', ', $desconhecidas) . ' (foram guardadas, mas não aparecem na tabela).';
        }
        foreach ($medias as $k => $v) {
            if ($v < 0 || $v > 10) {
                $avisos[] = "$nome: média de " . (DISCIPLINAS[$k] ?? $k) . " fora de 0 a 10 ($v). Confira.";
            }
        }
        $alunos[] = compact('nome', 'matricula', 'medias', 'extras');
    }
    if (!$alunos) {
        throw new InvalidArgumentException('Nenhum aluno válido encontrado no JSON.');
    }
    return [$gerais, $alunos, $avisos];
}

function medias_do_aluno(int $alunoId): array
{
    $r = [];
    foreach (q('SELECT disciplina, valor FROM medias WHERE aluno_id = ?', [$alunoId]) as $row) {
        $r[$row['disciplina']] = (float)$row['valor'];
    }
    return $r;
}

function salvar_medias(int $alunoId, array $medias): void
{
    q('DELETE FROM medias WHERE aluno_id = ?', [$alunoId]);
    foreach ($medias as $disc => $valor) {
        q('INSERT INTO medias (aluno_id, disciplina, valor) VALUES (?, ?, ?)', [$alunoId, $disc, round($valor, 2)]);
    }
}

/** Todos os valores que podem ser usados como {{campo}} no modelo. */
function campos_declaracao(array $aluno, array $turma, DateTimeInterface $data): array
{
    $campos = [];
    $json = json_decode($turma['json_original'] ?? '', true);
    if (is_array($json)) {
        foreach ($json as $k => $v) {
            if (!is_array($v)) {
                $campos[slug((string)$k)] = (string)$v;
            }
        }
    }
    foreach (json_decode($aluno['extras_json'] ?: '{}', true) ?: [] as $k => $v) {
        $campos[slug((string)$k)] = is_scalar($v) ? (string)$v : '';
    }
    $medias = medias_do_aluno((int)$aluno['id']);
    foreach (DISCIPLINAS as $k => $_) {
        $campos[$k] = isset($medias[$k]) ? formatar_nota($medias[$k]) : '—';
    }
    foreach ($medias as $k => $v) {
        $campos[$k] = formatar_nota($v);
    }
    $campos['media_geral'] = $medias ? formatar_nota(array_sum($medias) / count($medias)) : '—';
    $campos['nome'] = $aluno['nome'];
    $campos['matricula'] = $aluno['matricula'] !== '' ? $aluno['matricula'] : '__________';
    $campos['turma'] = $turma['turma'];
    $campos['escola'] = $turma['escola'];
    $campos['ano_letivo'] = $turma['ano_letivo'];
    $campos['data'] = $data->format('d/m/Y');
    $campos['data_extenso'] = data_extenso($data);
    return $campos;
}

function iniciais(string $nome): string
{
    $p = array_values(array_filter(preg_split('/\s+/', trim($nome)) ?: [], fn($x) => mb_strlen($x) > 2));
    if (!$p) {
        return mb_strtoupper(mb_substr($nome, 0, 1));
    }
    return mb_strtoupper(mb_substr($p[0], 0, 1) . (count($p) > 1 ? mb_substr(end($p), 0, 1) : ''));
}

function abrev_disciplina(string $nome): string
{
    return ['Língua Portuguesa' => 'Port.', 'Educação Física' => 'Ed. Fís.', 'Língua Inglesa' => 'Inglês',
            'Matemática' => 'Mat.', 'Ciências' => 'Ciên.', 'História' => 'Hist.', 'Geografia' => 'Geo.',
            'Ensino Religioso' => 'E. Rel.'][$nome] ?? $nome;
}

/** Turma, alunos e data pedidos na URL (?turma=ID ou ?aluno=ID, &data=AAAA-MM-DD). */
function carregar_pedido(): array
{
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
    return [$turma, $alunos, $data];
}
