<?php

use Civi\API\Exception\UnauthorizedException;
use Civi\Api4\SupersetDashboard;
use CRM_Superset_Test_FakeSuperset as FakeSuperset;

/**
 * SupersetDashboard.guestToken: the token exchange with Superset.
 *
 * @group headless
 */
class CRM_Superset_GuestTokenTest extends CRM_Superset_Test_SupersetTestCase {

  private static FakeSuperset $superset;

  public static function setUpBeforeClass(): void {
    parent::setUpBeforeClass();
    self::$superset = new FakeSuperset();
  }

  public static function tearDownAfterClass(): void {
    self::$superset->stop();
    parent::tearDownAfterClass();
  }

  public function setUp(): void {
    parent::setUp();
    self::$superset->reset();
    Civi::settings()->set('superset_base_url', self::$superset->getUrl());
    Civi::settings()->revert('superset_api_url');
    Civi::settings()->set('superset_username', 'civicrm-service');
    Civi::settings()->set('superset_password', Civi::service('crypto.token')->encrypt('service-password', 'CRED'));
  }

  public function testRequestsTokenForOneDashboard(): void {
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->createDashboard('Also events', ['access CiviEvent']);
    $contactId = $this->logInAs(['access superset dashboards', 'access CiviEvent']);

    $result = SupersetDashboard::guestToken()->setId($dashboard['id'])->execute();

    $this->assertSame([['guest_token' => FakeSuperset::GUEST_TOKEN]], $result->getArrayCopy());
    $requests = self::$superset->getRequests();
    $this->assertSame(
      ['POST /api/v1/security/login', 'GET /api/v1/security/csrf_token/', 'POST /api/v1/security/guest_token/'],
      self::routes($requests)
    );
    [$login, $csrf, $guestToken] = $requests;

    $this->assertSame('application/json', $login['headers']['content-type']);
    $this->assertSame([
      'username' => 'civicrm-service',
      'password' => 'service-password',
      'provider' => 'db',
      'refresh' => FALSE,
    ], json_decode($login['body'], TRUE));

    $this->assertSame('Bearer ' . FakeSuperset::ACCESS_TOKEN, $csrf['headers']['authorization']);

    $this->assertSame('Bearer ' . FakeSuperset::ACCESS_TOKEN, $guestToken['headers']['authorization']);
    $this->assertSame(FakeSuperset::CSRF_TOKEN, $guestToken['headers']['x-csrftoken']);
    $this->assertSame(FakeSuperset::SESSION_COOKIE, $guestToken['headers']['cookie']);
    $this->assertSame(self::$superset->getUrl() . '/', $guestToken['headers']['referer']);
    $this->assertSame('application/json', $guestToken['headers']['content-type']);
    $this->assertSame([
      'user' => [
        'username' => "civicrm_$contactId",
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
      ],
      'resources' => [
        ['type' => 'dashboard', 'id' => $dashboard['embed_id']],
      ],
      'rls' => [],
    ], json_decode($guestToken['body'], TRUE));
  }

  public static function apiUrlCases(): array {
    return [
      'API URL set' => [TRUE],
      'API URL empty' => [FALSE],
    ];
  }

  /**
   * The server-side requests go to the API URL, or to the base URL without one.
   *
   * @dataProvider apiUrlCases
   */
  public function testRequestUrl(bool $apiUrlSet): void {
    // Nothing listens on port 9: a request there fails.
    Civi::settings()->set('superset_base_url', $apiUrlSet ? 'http://127.0.0.1:9' : self::$superset->getUrl());
    Civi::settings()->set('superset_api_url', $apiUrlSet ? self::$superset->getUrl() . '/' : '');
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);

    SupersetDashboard::guestToken()->setId($dashboard['id'])->execute();

    $this->assertCount(3, self::$superset->getRequests());
  }

  public function testReusesAccessToken(): void {
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);

    SupersetDashboard::guestToken()->setId($dashboard['id'])->execute();
    SupersetDashboard::guestToken()->setId($dashboard['id'])->execute();

    $this->assertSame([
      'POST /api/v1/security/login',
      'GET /api/v1/security/csrf_token/',
      'POST /api/v1/security/guest_token/',
      'GET /api/v1/security/csrf_token/',
      'POST /api/v1/security/guest_token/',
    ], self::routes(self::$superset->getRequests()));
  }

  public function testCachesAccessTokenEncrypted(): void {
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);

    SupersetDashboard::guestToken()->setId($dashboard['id'])->execute();

    // The cache key of SupersetClient::getAccessToken().
    $cached = Civi::cache('long')->get('superset_access_token_' . md5(self::$superset->getUrl() . "\ncivicrm-service"));
    $this->assertIsString($cached);
    $this->assertStringNotContainsString(FakeSuperset::ACCESS_TOKEN, $cached);
    $this->assertSame(FakeSuperset::ACCESS_TOKEN, Civi::service('crypto.token')->decrypt($cached));
  }

  public function testLogsInAgainWhenCachedTokenCannotBeDecrypted(): void {
    $keyId = Civi::service('crypto.registry')->findKey('CRED')['id'];
    $stale = str_replace($keyId, 'missing-key', Civi::service('crypto.token')->encrypt('stale-access-token', 'CRED'));
    // The cache key of SupersetClient::getAccessToken().
    Civi::cache('long')->set('superset_access_token_' . md5(self::$superset->getUrl() . "\ncivicrm-service"), $stale);
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);

    $result = SupersetDashboard::guestToken()->setId($dashboard['id'])->execute();

    $this->assertSame(FakeSuperset::GUEST_TOKEN, $result->single()['guest_token']);
    $this->assertSame('POST /api/v1/security/login', self::routes(self::$superset->getRequests())[0]);
  }

  public function testUndecryptablePasswordThrows(): void {
    $keyId = Civi::service('crypto.registry')->findKey('CRED')['id'];
    $token = Civi::service('crypto.token')->encrypt('service-password', 'CRED');
    Civi::settings()->set('superset_password', str_replace($keyId, 'missing-key', $token));
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);

    $this->expectException(CRM_Core_Exception::class);
    $this->expectExceptionMessage('The Superset password cannot be decrypted.');
    SupersetDashboard::guestToken()->setId($dashboard['id'])->execute();
  }

  public function testLogsInAgainWhenAccessTokenIsRejected(): void {
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);
    SupersetDashboard::guestToken()->setId($dashboard['id'])->execute();
    self::$superset->reset();
    self::$superset->respond('POST', '/api/v1/security/login', 200, ['access_token' => 'new-access-token']);
    self::$superset->respondOnce('POST', '/api/v1/security/guest_token/', 401, ['msg' => 'Token has expired']);

    $result = SupersetDashboard::guestToken()->setId($dashboard['id'])->execute();

    $this->assertSame(FakeSuperset::GUEST_TOKEN, $result->single()['guest_token']);
    $requests = self::$superset->getRequests();
    $this->assertSame([
      'GET /api/v1/security/csrf_token/',
      'POST /api/v1/security/guest_token/',
      'POST /api/v1/security/login',
      'GET /api/v1/security/csrf_token/',
      'POST /api/v1/security/guest_token/',
    ], self::routes($requests));
    $this->assertSame('Bearer new-access-token', $requests[4]['headers']['authorization']);
  }

  public static function failureCases(): array {
    return [
      'login rejected' => ['POST', '/api/v1/security/login', 401, 'security/login (HTTP 401)'],
      'no CSRF token' => ['GET', '/api/v1/security/csrf_token/', 403, 'security/csrf_token/ (HTTP 403)'],
      'unknown embed ID' => ['POST', '/api/v1/security/guest_token/', 400, 'security/guest_token/ (HTTP 400)'],
      'access token rejected after a new login' => ['POST', '/api/v1/security/guest_token/', 401, 'security/guest_token/ (HTTP 401)'],
      'invalid response' => ['POST', '/api/v1/security/guest_token/', 200, 'security/guest_token/ (HTTP 200)'],
    ];
  }

  /**
   * @dataProvider failureCases
   */
  public function testFailedRequestThrows(string $method, string $path, int $status, string $message): void {
    self::$superset->respond($method, $path, $status, ['message' => 'Something went wrong']);
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);

    $this->expectException(CRM_Core_Exception::class);
    $this->expectExceptionMessage("Superset rejected the request $message.");
    SupersetDashboard::guestToken()->setId($dashboard['id'])->execute();
  }

  public function testMissingUrlThrows(): void {
    Civi::settings()->revert('superset_base_url');
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);

    $this->expectException(CRM_Core_Exception::class);
    $this->expectExceptionMessage('The Superset URL is not configured.');
    SupersetDashboard::guestToken()->setId($dashboard['id'])->execute();
  }

  public function testUnreachableSupersetThrows(): void {
    Civi::settings()->set('superset_base_url', 'http://127.0.0.1:9');
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);

    $this->expectException(CRM_Core_Exception::class);
    $this->expectExceptionMessage('Could not connect to Superset.');
    SupersetDashboard::guestToken()->setId($dashboard['id'])->execute();
  }

  public static function deniedCases(): array {
    return [
      'without access permission' => [['access CiviEvent'], TRUE],
      'without the dashboard permission' => [['access superset dashboards', 'access CiviMail'], TRUE],
      'unknown dashboard' => [['administer superset'], FALSE],
    ];
  }

  /**
   * @dataProvider deniedCases
   */
  public function testDeniesUsersWhoMayNotViewTheDashboard(array $permissions, bool $dashboardExists): void {
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs($permissions);

    $denied = FALSE;
    try {
      SupersetDashboard::guestToken()->setId($dashboardExists ? $dashboard['id'] : $dashboard['id'] + 1)->execute();
    }
    catch (UnauthorizedException $e) {
      $denied = TRUE;
    }

    $this->assertTrue($denied);
    $this->assertSame([], self::$superset->getRequests());
  }

  /**
   * @return string[]
   *   "<method> <uri>" of each request.
   */
  private static function routes(array $requests): array {
    return array_map(fn($request) => $request['method'] . ' ' . $request['uri'], $requests);
  }

}
