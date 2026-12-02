<?php
/**
 * Disciplinas da declaração. A chave é o marcador usado no modelo .docx: {{lingua_portuguesa}} etc.
 */
const DISCIPLINAS = [
    'lingua_portuguesa' => 'Língua Portuguesa',
    'arte'              => 'Arte',
    'educacao_fisica'   => 'Educação Física',
    'lingua_inglesa'    => 'Língua Inglesa',
    'matematica'        => 'Matemática',
    'ciencias'          => 'Ciências',
    'historia'          => 'História',
    'geografia'         => 'Geografia',
    'ensino_religioso'  => 'Ensino Religioso',
];

/** Nomes alternativos que a IA (ou o boletim) pode usar. */
const APELIDOS_DISCIPLINAS = [
    'portugues' => 'lingua_portuguesa', 'lp' => 'lingua_portuguesa', 'lingua_portugues' => 'lingua_portuguesa',
    'artes' => 'arte',
    'ed_fisica' => 'educacao_fisica', 'edfisica' => 'educacao_fisica', 'educ_fisica' => 'educacao_fisica',
    'ingles' => 'lingua_inglesa', 'lingua_estrangeira' => 'lingua_inglesa', 'lingua_estrangeira_ingles' => 'lingua_inglesa',
    'lingua_estrangeira_moderna_ingles' => 'lingua_inglesa',
    'mat' => 'matematica',
    'ciencia' => 'ciencias', 'ciencias_naturais' => 'ciencias',
    'hist' => 'historia',
    'geo' => 'geografia',
    'religiao' => 'ensino_religioso', 'ens_religioso' => 'ensino_religioso',
];

function slug(string $s): string
{
    $s = mb_strtolower(trim($s));
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    if ($t === false || $t === '') {
        $t = strtr($s, ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','ê'=>'e','è'=>'e','í'=>'i','ì'=>'i',
                        'ó'=>'o','ô'=>'o','õ'=>'o','ò'=>'o','ú'=>'u','ù'=>'u','ü'=>'u','ç'=>'c','º'=>'o','ª'=>'a']);
    }
    $t = preg_replace('/[^a-z0-9]+/', '_', $t);
    return trim($t, '_');
}

function chave_disciplina(string $nome): string
{
    $s = slug($nome);
    return APELIDOS_DISCIPLINAS[$s] ?? $s;
}
