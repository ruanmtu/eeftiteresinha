<?php
/**
 * Núcleo do sistema: configuração, banco, sessão, segurança e utilidades.
 */
declare(strict_types=1);

date_default_timezone_set('America/Fortaleza');
mb_internal_encoding('UTF-8');

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Arquivo app/config.php não encontrado. Copie app/config.example.php para app/config.php e preencha os dados do banco.');
}
require $configFile;
require_once __DIR__ . '/disciplinas.php';

// ---------------------------------------------------------------------------
// Sessão
// ---------------------------------------------------------------------------
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('declaracoes_sid');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// expira após 8 horas sem uso
if (isset($_SESSION['ultimo_uso']) && time() - $_SESSION['ultimo_uso'] > 8 * 3600) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['ultimo_uso'] = time();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// ---------------------------------------------------------------------------
// Banco de dados
// ---------------------------------------------------------------------------
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = defined('DB_DSN') ? DB_DSN
            : 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, defined('DB_USER') ? DB_USER : null, defined('DB_PASS') ? DB_PASS : null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        if (str_starts_with($dsn, 'sqlite')) {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function agora(): string
{
    return date('Y-m-d H:i:s');
}

function config_get(string $chave, string $padrao = ''): string
{
    $v = q('SELECT valor FROM configuracoes WHERE chave = ?', [$chave])->fetchColumn();
    return $v === false ? $padrao : (string)$v;
}

function config_set(string $chave, string $valor): void
{
    q('DELETE FROM configuracoes WHERE chave = ?', [$chave]);
    q('INSERT INTO configuracoes (chave, valor) VALUES (?, ?)', [$chave, $valor]);
}

// ---------------------------------------------------------------------------
// Segurança
// ---------------------------------------------------------------------------
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function exigir_post_valido(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    $enviado = $_POST['_csrf'] ?? '';
    if (!is_string($enviado) || !hash_equals(csrf_token(), $enviado)) {
        http_response_code(400);
        exit('Token de segurança inválido. Volte, recarregue a página e tente novamente.');
    }
}
exigir_post_valido();

function existe_usuario(): bool
{
    return (bool)q('SELECT 1 FROM usuarios LIMIT 1')->fetchColumn();
}

function exigir_login(): void
{
    if (empty($_SESSION['usuario_id'])) {
        if (!existe_usuario()) {
            redirecionar('configurar.php');
        }
        redirecionar('login.php');
    }
}

function senha_valida(string $s): bool
{
    return mb_strlen($s) >= 8;
}

const MAX_TENTATIVAS = 5;
const JANELA_BLOQUEIO = 900; // 15 min

function ip_cliente(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '?', 0, 45);
}

function ip_bloqueado(): bool
{
    $limite = date('Y-m-d H:i:s', time() - JANELA_BLOQUEIO);
    q('DELETE FROM login_tentativas WHERE momento < ?', [$limite]);
    $n = (int)q('SELECT COUNT(*) FROM login_tentativas WHERE ip = ?', [ip_cliente()])->fetchColumn();
    return $n >= MAX_TENTATIVAS;
}

function registrar_falha_login(): void
{
    q('INSERT INTO login_tentativas (ip, momento) VALUES (?, ?)', [ip_cliente(), agora()]);
}

// ---------------------------------------------------------------------------
// Utilidades
// ---------------------------------------------------------------------------
function redirecionar(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $msg, string $tipo = 'ok'): void
{
    $_SESSION['flash'][] = [$tipo, $msg];
}

function pegar_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function casas_decimais(): int
{
    return max(0, min(2, (int)config_get('casas_decimais', '1')));
}

function formatar_nota(?float $v): string
{
    if ($v === null) {
        return '';
    }
    return number_format(round($v, casas_decimais()), casas_decimais(), ',', '');
}

function converter_nota($v): ?float
{
    if (is_bool($v) || $v === null) {
        return null;
    }
    if (is_int($v) || is_float($v)) {
        return (float)$v;
    }
    $t = str_replace(',', '.', trim((string)$v));
    return is_numeric($t) ? (float)$t : null;
}

const MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho',
               'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

function data_extenso(DateTimeInterface $d): string
{
    return $d->format('j') . ' de ' . MESES[(int)$d->format('n') - 1] . ' de ' . $d->format('Y');
}

/** Garante que exista ao menos um modelo (carrega o modelo padrão do repositório). */
function garantir_modelo_padrao(): void
{
    if (q('SELECT 1 FROM modelos LIMIT 1')->fetchColumn()) {
        return;
    }
    $arq = __DIR__ . '/../modelos/modelo_padrao.docx';
    if (!is_file($arq)) {
        return;
    }
    $st = db()->prepare('INSERT INTO modelos (nome, arquivo, padrao, criado_em) VALUES (?, ?, 1, ?)');
    $st->bindValue(1, 'Declaração 9º ano - EEFTI Teresinha Cavalcante Dantas');
    $st->bindValue(2, file_get_contents($arq), PDO::PARAM_LOB);
    $st->bindValue(3, agora());
    $st->execute();
}

function modelo_padrao_id(): ?int
{
    $id = q('SELECT id FROM modelos ORDER BY padrao DESC, id ASC LIMIT 1')->fetchColumn();
    return $id === false ? null : (int)$id;
}
