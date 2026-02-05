<?php
// Configuração MySQL (Hostinger) + PDO seguro
// Ajuste estes valores no seu servidor.

declare(strict_types=1);

// Ative temporariamente para diagnosticar erro 500 na hospedagem.
// Em produção, mantenha false.
const APP_DEBUG = false;

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    ini_set('display_errors', '0');
}

date_default_timezone_set('America/Sao_Paulo');

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Cookie de sessão com parâmetros seguros (HTTPS recomendado em produção)
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Página amigável para erros fatais (especialmente útil em hospedagem compartilhada)
function render_fatal_error(string $title, string $message, ?Throwable $exception = null): void
{
    http_response_code(500);
    $details = '';
    if (APP_DEBUG && $exception) {
        $details = "\n\n" . $exception->getMessage() . "\n\n" . $exception->getTraceAsString();
    }

    ?><!doctype html>
    <html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
        <link rel="stylesheet" href="/assets/css/style.css">
    </head>
    <body>
        <main class="container page">
            <div class="card">
                <h1 class="h1" style="margin:0 0 6px"><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
                <p class="sub" style="margin:0 0 12px"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <div class="alert alert--warn">
                    <div><strong>Checklist rápido (Hostinger):</strong></div>
                    <div class="sub">1) Confirme usuário/senha/host do MySQL em <strong>includes/config.php</strong></div>
                    <div class="sub">2) Confirme o nome do banco em <strong>DB_NAME</strong> (na Hostinger geralmente não é “musy”)</div>
                    <div class="sub">3) Importe o SQL em <strong>database/database.sql</strong> no banco correto</div>
                    <div class="sub">4) Veja o “Error Log” do PHP no hPanel (ou habilite <strong>APP_DEBUG=true</strong> temporariamente)</div>
                </div>
                <?php if (APP_DEBUG && $details): ?>
                    <div class="card" style="margin-top:12px">
                        <div class="card__title">Detalhes (debug)</div>
                        <pre style="white-space:pre-wrap;margin:0;color:var(--text)"><?= htmlspecialchars($details, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></pre>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </body>
    </html>
    <?php
    exit;
}

set_exception_handler(function (Throwable $e): void {
    // Em produção, não exponha detalhes sensíveis.
    if ($e instanceof PDOException) {
        $raw = $e->getMessage();

        $title = 'Erro no banco de dados';
        $msg = 'Ocorreu um erro ao acessar o MySQL.';

        // Classificações comuns (Hostinger)
        if (stripos($raw, 'SQLSTATE[42S02]') !== false || stripos($raw, 'Base table or view not found') !== false) {
            $title = 'Tabelas não encontradas';
            $msg = 'O banco conectou, mas as tabelas não existem. Importe o arquivo database/database.sql no banco correto (phpMyAdmin).';
        } elseif (stripos($raw, 'Unknown database') !== false) {
            $title = 'Banco não encontrado';
            $msg = 'O DB_NAME está apontando para um banco que não existe. Na Hostinger, use o nome exato criado no hPanel.';
        } elseif (stripos($raw, 'Access denied') !== false) {
            $title = 'Acesso negado ao MySQL';
            $msg = 'DB_USER/DB_PASS não conferem ou não têm permissão nesse banco. Confira no hPanel o usuário e a senha do MySQL.';
        } elseif (stripos($raw, 'could not find driver') !== false) {
            $title = 'Driver MySQL ausente';
            $msg = 'O PHP não está com o driver PDO MySQL habilitado. Ative a extensão pdo_mysql no painel (ou peça ao suporte).';
        } elseif (stripos($raw, 'Connection refused') !== false || stripos($raw, 'No such file or directory') !== false) {
            $title = 'Falha ao conectar no host MySQL';
            $msg = 'O DB_HOST pode estar incorreto. Use o host informado no hPanel (muitas vezes é localhost).';
        }

        render_fatal_error($title, $msg, $e);
    }

    $msg = APP_DEBUG
        ? 'Erro interno detectado. Veja os detalhes abaixo.'
        : 'Erro interno no servidor. Tente novamente em instantes.';
    render_fatal_error('Erro no servidor', $msg, $e);
});

register_shutdown_function(function (): void {
    $err = error_get_last();
    if (!$err) {
        return;
    }
    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
    if (!in_array($err['type'] ?? 0, $fatalTypes, true)) {
        return;
    }

    $msg = APP_DEBUG
        ? ('Erro fatal: ' . ($err['message'] ?? ''))
        : 'Erro interno no servidor. Tente novamente em instantes.';
    render_fatal_error('Erro fatal', $msg, null);
});

// ---- DB credentials ----
const DB_HOST = 'localhost';
const DB_NAME = 'u266668298_musy';
const DB_USER = 'u266668298_musy';
const DB_PASS = '3832151955Sits$';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (Throwable $e) {
        // Mostra uma página mais clara em hospedagem compartilhada.
        render_fatal_error(
            'Falha na conexão com o banco',
            'Não foi possível conectar ao MySQL. Ajuste DB_HOST/DB_NAME/DB_USER/DB_PASS e confirme que o banco foi criado/importado.',
            $e
        );
    }

    return $pdo;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// CSRF (para formulários)
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function require_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Falha de validação (CSRF).');
    }
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
