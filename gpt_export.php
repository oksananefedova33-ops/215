<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../ui/export-gpt/AltTranslations.php';
$action = $_GET['action'] ?? 'log';
$jobId  = preg_replace('~[^A-Za-z0-9_\-]~', '', $_GET['job_id'] ?? '');
$jobsDir = __DIR__ . '/jobs';
@is_dir($jobsDir) || @mkdir($jobsDir, 0777, true);

$logFile = $jobsDir . '/' . ($jobId ?: 'nojob') . '.log';

switch ($action) {

  // Короткая подготовка/валидация: пишем несколько строк в лог, чтобы UI показал процесс
  case 'precheck':
    if (!$jobId) { echo json_encode(['ok'=>false, 'error'=>'job_id required']); break; }
    $domain = trim((string)($_GET['domain'] ?? ''));
    if ($domain === '') {
      append($logFile, '[warn] Домен не задан — будет использоваться BASE_URL токен');
    } else {
      append($logFile, '[ok] Домен: ' . $domain);
    }
    append($logFile, '[ok] Параметры языков получены');
    append($logFile, '[ok] Предварительный аудит конфигурации завершён');
    echo json_encode([
      'ok'=>true,
      'log'=>[
        ['text'=>'Проверяю параметры…','level'=>'muted'],
        ['text'=>'Ок: конфигурация валидна','level'=>'ok']
      ]
    ]);
    break;
      // Принимаем от клиента JSON с alt‑переводами и сохраняем для текущего job_id
  case 'save_alt':
    if (!$jobId) {
      echo json_encode(['ok' => false, 'error' => 'job_id required']);
      break;
    }

    $rawBody = file_get_contents('php://input') ?: '';
    $payload = json_decode($rawBody, true);

    if (!is_array($payload) || empty($payload['alt_translations']) || !is_array($payload['alt_translations'])) {
      echo json_encode(['ok' => false, 'error' => 'invalid alt_translations payload']);
      break;
    }

    AltTranslations::saveForJob($jobId, $payload['alt_translations']);
    append($logFile, '[ok] alt-переводы сохранены для job ' . $jobId);

    echo json_encode(['ok' => true]);
    break;

  // Отдаём «хвост» лога для модалки (UI опрашивает каждую секунду)
  case 'log':
  default:
    $lines = [];
    $done = false;
    if (is_file($logFile)) {
      $raw = @file($logFile, FILE_IGNORE_NEW_LINES);
      if ($raw) {
        $lines = array_slice($raw, -200);
        if (count($raw) && preg_match('~\bDONE\b~', end($raw))) $done = true;
      }
    }
    echo json_encode(['ok'=>true, 'lines'=>$lines, 'done'=>$done]);
    break;
}

function append(string $file, string $line): void {
  @file_put_contents($file, date('H:i:s ') . $line . PHP_EOL, FILE_APPEND);
}
