<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../class/mysql.php';

const CALCULO_HORA_DB_HOST = 'localhost';
const CALCULO_HORA_DB_NAME = 'qaseduc_calculo_horario';
const CALCULO_HORA_DB_USER = 'qaseduc_sistema_personal';
const CALCULO_HORA_DB_PASS = 'Ingeniero86#';
const CALCULO_HORA_DB_CHARSET = 'utf8mb4';

$sessionColegioId = isset($_SESSION['id_colegio']) && (int)$_SESSION['id_colegio'] > 0
    ? (int)$_SESSION['id_colegio']
    : null;
$defaultColegioId = ($sessionColegioId !== null && $sessionColegioId !== 15)
    ? $sessionColegioId
    : null;

function calculoHoraDb(): MySQL
{
    static $db = null;
    if ($db === null) {
        $db = new MySQL('calculo_horario', '', '');
    }
    return $db;
}

function calculoHoraPdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . CALCULO_HORA_DB_HOST
            . ';dbname=' . CALCULO_HORA_DB_NAME
            . ';charset=' . CALCULO_HORA_DB_CHARSET;

        $pdo = new PDO($dsn, CALCULO_HORA_DB_USER, CALCULO_HORA_DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function calculoHoraDefaultColegioId(): ?int
{
    global $defaultColegioId;
    return $defaultColegioId === null ? null : (int)$defaultColegioId;
}

function calculoHoraIsSuperAdmin(): bool
{
    return isset($_SESSION['id_colegio']) && (int)$_SESSION['id_colegio'] === 15;
}

function calculoHoraMinutesFromHHMM(string $value): int
{
    $parts = explode(':', trim($value));
    if (count($parts) < 2) {
        return 0;
    }
    return ((int)$parts[0] * 60) + (int)$parts[1];
}

function calculoHoraHHMMFromMinutes(int $minutes): string
{
    $minutes = max(0, $minutes);
    return str_pad((string)floor($minutes / 60), 2, '0', STR_PAD_LEFT)
        . ':' . str_pad((string)($minutes % 60), 2, '0', STR_PAD_LEFT);
}

function calculoHoraJsonResponse(array $payload): never
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
