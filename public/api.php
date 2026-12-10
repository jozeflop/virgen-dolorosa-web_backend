<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// Config dentro de la misma carpeta (p.ej. /api/config/config.php en cPanel)
// o en la estructura del proyecto (config/config.php junto a public/)
$config = __DIR__ . '/config/config.php';
if (!is_file($config)) { $config = dirname(__DIR__) . '/config/config.php'; }
if (is_file($config)) require $config;
$dbHost = getenv('DB_HOST') ?: ($dbHost ?? '127.0.0.1');
$dbName = getenv('DB_NAME') ?: ($dbName ?? 'virgen_dolorosa');
$dbUser = getenv('DB_USER') ?: ($dbUser ?? 'root');
$dbPass = getenv('DB_PASS') ?: ($dbPass ?? '');
$resource = $_GET['resource'] ?? 'health';
if ($resource === 'contact') { require_once __DIR__ . '/contact.php'; handle_contact_request(); }
$allowed = ['banners'=>'banner','news'=>'news','events'=>'event','gallery'=>'gallery','pages'=>'page','documents'=>'document'];
try {
  $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  if ($resource === 'health') respond(['ok'=>true,'service'=>'virgen-dolorosa-api']);
  if (!isset($allowed[$resource])) respond(['error'=>'Recurso no encontrado'], 404);
  $stmt = $pdo->prepare('SELECT id,title,slug,excerpt,body,image_url,file_url,event_date,sort_order FROM site_content WHERE resource = ? AND is_published = 1 ORDER BY sort_order ASC, COALESCE(event_date, created_at) DESC');
  $stmt->execute([$allowed[$resource]]);
  respond(['data'=>$stmt->fetchAll()]);
} catch (Throwable $error) { respond(['error'=>'No se pudo consultar el contenido','detail'=>getenv('APP_DEBUG') ? $error->getMessage() : null], 500); }
function respond(array $payload, int $status=200): never { http_response_code($status); echo json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
