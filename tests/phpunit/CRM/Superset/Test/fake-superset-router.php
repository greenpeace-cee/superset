<?php

/**
 * Router script for CRM_Superset_Test_FakeSuperset (PHP built-in web server).
 */

$dir = getenv('SUPERSET_FAKE_API_DIR');
file_put_contents($dir . '/requests.jsonl', json_encode([
  'method' => $_SERVER['REQUEST_METHOD'],
  'uri' => $_SERVER['REQUEST_URI'],
  'headers' => array_change_key_case(getallheaders(), CASE_LOWER),
  'body' => file_get_contents('php://input'),
]) . "\n", FILE_APPEND);

$routes = json_decode(file_get_contents($dir . '/routes.json'), TRUE);
$key = $_SERVER['REQUEST_METHOD'] . ' ' . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$response = NULL;
if (isset($routes[$key])) {
  $response = array_shift($routes[$key]['once']) ?? $routes[$key]['response'];
  file_put_contents($dir . '/routes.json', json_encode($routes));
}
$response = $response ?? [
  'status' => 404,
  'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
  'body' => json_encode(['message' => 'Not found']),
];
http_response_code($response['status']);
foreach ($response['headers'] as $name => $value) {
  header("$name: $value");
}
echo $response['body'];
