<?php

/**
 * A local HTTP server standing in for the Superset API.
 *
 * Runs PHP's built-in web server with fake-superset-router.php, which records
 * every request and answers with the response set for its method and path.
 */
class CRM_Superset_Test_FakeSuperset {

  public const ACCESS_TOKEN = 'fake-access-token';

  public const GUEST_TOKEN = 'fake-guest-token';

  public const CSRF_TOKEN = 'fake-csrf-token';

  public const SESSION_COOKIE = 'session=fake-session';

  /**
   * @var resource
   */
  private $process;

  private string $dir;

  private int $port;

  public function __construct() {
    $this->dir = sys_get_temp_dir() . '/superset-fake-api-' . bin2hex(random_bytes(6));
    mkdir($this->dir);
    $this->port = self::findFreePort();
    $command = [
      PHP_BINARY, '-S', "127.0.0.1:{$this->port}", __DIR__ . '/fake-superset-router.php',
    ];
    $command = implode(' ', array_map('escapeshellarg', $command));
    $env = ['SUPERSET_FAKE_API_DIR' => $this->dir] + getenv();
    $this->process = proc_open('exec ' . $command, [
      0 => ['file', '/dev/null', 'r'],
      1 => ['file', $this->dir . '/server.log', 'a'],
      2 => ['file', $this->dir . '/server.log', 'a'],
    ], $pipes, NULL, $env);
    // Also stop the server if PHPUnit exits without tearDownAfterClass().
    register_shutdown_function([$this, 'stop']);
    try {
      $this->waitUntilReady();
    }
    catch (RuntimeException $e) {
      $log = (string) @file_get_contents($this->dir . '/server.log');
      $this->stop();
      throw new RuntimeException($e->getMessage() . ': ' . $log);
    }
    $this->reset();
  }

  /**
   * The server's base URL, without a trailing slash (like a Superset URL setting).
   */
  public function getUrl(): string {
    return "http://127.0.0.1:{$this->port}";
  }

  /**
   * Clear recorded requests and answer login, CSRF and guest token requests successfully.
   */
  public function reset(): void {
    @unlink($this->dir . '/requests.jsonl');
    @unlink($this->dir . '/routes.json');
    $this->respond('POST', '/api/v1/security/login', 200, ['access_token' => self::ACCESS_TOKEN]);
    $this->respond('GET', '/api/v1/security/csrf_token/', 200, ['result' => self::CSRF_TOKEN], [
      'Set-Cookie' => self::SESSION_COOKIE . '; Path=/; HttpOnly',
    ]);
    $this->respond('POST', '/api/v1/security/guest_token/', 200, ['token' => self::GUEST_TOKEN]);
  }

  /**
   * Set the response for requests with this method and path.
   *
   * Requests to other routes get a 404.
   *
   * @param string $method
   * @param string $path
   *   Path without query string, e.g. /api/v1/security/login
   * @param int $status
   *   HTTP status
   * @param array|string $body
   *   Arrays are sent as JSON.
   * @param array $headers
   *   Additional response headers, name => value.
   */
  public function respond(string $method, string $path, int $status, $body, array $headers = []): void {
    $this->updateRoute($method, $path, function (array $route) use ($status, $body, $headers) {
      return ['once' => [], 'response' => self::response($status, $body, $headers)];
    });
  }

  /**
   * Answer the next request with this method and path once with this response.
   *
   * Responses set this way are used in order, before the one set by respond().
   *
   * @param string $method
   * @param string $path
   * @param int $status
   * @param array|string $body
   * @param array $headers
   */
  public function respondOnce(string $method, string $path, int $status, $body, array $headers = []): void {
    $this->updateRoute($method, $path, function (array $route) use ($status, $body, $headers) {
      $route['once'][] = self::response($status, $body, $headers);
      return $route;
    });
  }

  private function updateRoute(string $method, string $path, callable $update): void {
    $file = $this->dir . '/routes.json';
    $routes = file_exists($file) ? json_decode(file_get_contents($file), TRUE) : [];
    $routes["$method $path"] = $update($routes["$method $path"] ?? ['once' => [], 'response' => NULL]);
    file_put_contents($file, json_encode($routes));
  }

  private static function response(int $status, $body, array $headers): array {
    return [
      'status' => $status,
      'headers' => $headers + ['Content-Type' => 'application/json; charset=utf-8'],
      'body' => is_array($body) ? json_encode($body) : $body,
    ];
  }

  /**
   * Requests received since the last reset().
   *
   * @return array[]
   *   Each with keys method, uri, headers (lowercase names) and body.
   */
  public function getRequests(): array {
    $file = $this->dir . '/requests.jsonl';
    if (!file_exists($file)) {
      return [];
    }
    $lines = array_filter(explode("\n", file_get_contents($file)));
    return array_map(function ($line) {
      return json_decode($line, TRUE);
    }, array_values($lines));
  }

  public function stop(): void {
    if (is_resource($this->process)) {
      proc_terminate($this->process);
      proc_close($this->process);
    }
    if (is_dir($this->dir)) {
      foreach (glob($this->dir . '/*') as $file) {
        unlink($file);
      }
      rmdir($this->dir);
    }
  }

  private static function findFreePort(): int {
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $name = stream_socket_get_name($socket, FALSE);
    fclose($socket);
    return (int) substr($name, strrpos($name, ':') + 1);
  }

  private function waitUntilReady(): void {
    for ($i = 0; $i < 50; $i++) {
      if (!proc_get_status($this->process)['running']) {
        throw new RuntimeException('Fake Superset API exited');
      }
      $connection = @fsockopen('127.0.0.1', $this->port);
      if ($connection) {
        fclose($connection);
        return;
      }
      usleep(100000);
    }
    throw new RuntimeException('Fake Superset API did not start');
  }

}
