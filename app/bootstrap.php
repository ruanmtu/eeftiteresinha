<?php
/**
 * Núcleo do sistema: configuração, banco, sessão, segurança e utilidades.
 */
declare(strict_types=1);

date_default_timezone_set('America/Fortaleza');
mb_internal_encoding('UTF-8');

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('Este sistema precisa de PHP 8.1 ou mais novo (o servidor está com ' . PHP_VERSION
        . '). No hPanel: Avançado → Configuração do PHP → escolha 8.2 ou 8.3.');
}

/** Mostra a causa do erro em vez de uma tela 500 genérica. */
function pagina_de_erro(string $titulo, string $detalhe): never
{
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>Erro</title>'
       . '<div style="font:16px system-ui;max-width:720px;margin:10vh auto;padding:24px;border:1px solid #f2c2bd;background:#fdecea;border-radius:10px">'
       . '<h2 style="margin-top:0;color:#b3261e">' . htmlspecialchars($titulo) . '</h2>'
       . '<p>' . $detalhe . '</p></div>';
    exit;
}

set_exception_handler(function (Throwable $e) {
    error_log((string)$e);
    $msg = $e->getMessage();
    if ($e instanceof PDOException) {
        if (str_contains($msg, '42S02') || stripos($msg, "doesn't exist") !== false || stripos($msg, 'no such table') !== false) {
            pagina_de_erro('As tabelas do banco ainda não foram criadas',
                'Abra o phpMyAdmin do banco configurado em <code>app/config.php</code>, vá na aba <b>SQL</b>, cole o conteúdo do arquivo <code>database.sql</code> e clique em Executar.');
        }
        if (str_contains($msg, '1045') || stripos($msg, 'Access denied') !== false) {
            pagina_de_erro('Usuário ou senha do banco incorretos',
                'Confira <code>DB_USER</code> e <code>DB_PASS</code> em <code>app/config.php</code> (hPanel → Bancos de dados). Se esqueceu a senha do banco, troque-a no hPanel e atualize o arquivo.');
        }
        if (str_contains($msg, '1049') || stripos($msg, 'Unknown database') !== false) {
            pagina_de_erro('Banco de dados não encontrado',
                'O nome em <code>DB_NAME</code> (<code>app/config.php</code>) não existe. Copie o nome exato do hPanel → Bancos de dados (ex.: u128975241_declaracoes).');
        }
        if (str_contains($msg, '2002') || stripos($msg, 'Connection refused') !== false || stripos($msg, 'getaddrinfo') !== false) {
            pagina_de_erro('Não foi possível conectar ao servidor do banco',
                'Confira <code>DB_HOST</code> em <code>app/config.php</code>. Na Hostinger normalmente é <code>localhost</code>.');
        }
        pagina_de_erro('Erro no banco de dados', htmlspecialchars($msg));
    }
    pagina_de_erro('Erro no sistema', htmlspecialchars($msg) . '<br><small>' . htmlspecialchars(basename($e->getFile())) . ':' . $e->getLine() . '</small>');
});

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Arquivo app/config.php não encontrado. Copie app/config.example.php para app/config.php e preencha os dados do banco.');
}
require $configFile;
require_once __DIR__ . '/disciplinas.php';

if (defined('DB_PASS') && DB_PASS === 'troque-esta-senha') {
    pagina_de_erro('Configure o banco de dados',
        'O arquivo <code>app/config.php</code> ainda está com os valores de exemplo. Edite-o no Gerenciador de arquivos e coloque '
        . 'o host, nome do banco, usuário e senha do MySQL (hPanel → Bancos de dados).');
}
if (!class_exists('ZipArchive')) {
    pagina_de_erro('Extensão "zip" do PHP desativada',
        'No hPanel: Avançado → Configuração do PHP → Extensões PHP → marque <b>zip</b> e salve.');
}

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
