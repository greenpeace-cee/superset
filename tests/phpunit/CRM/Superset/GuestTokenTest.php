<?php

use Civi\API\Exception\UnauthorizedException;
use Civi\Api4\SupersetDashboard;

/**
 * SupersetDashboard.guestToken: the token exchange with Superset.
 *
 * @group headless
 */
class CRM_Superset_GuestTokenTest extends CRM_Superset_Test_SupersetTestCase {

  private static CRM_Superset_Test_FakeSuperset $superset;

  public static function setUpBeforeClass(): void {
    parent::setUpBeforeClass();
    self::$superset = new CRM_Superset_Test_FakeSuperset();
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
    Civi::settings()->set('superset_password', 'service-password');
  }

  public function testRequestsTokenForViewableDashboards(): void {
    $granted = $this->createDashboard('Granted', ['access CiviEvent']);
    $this->createDashboard('Not granted', ['access CiviMail']);
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);

    $result = SupersetDashboard::guestToken()->execute();

    $this->assertSame([['guest_token' => CRM_Superset_Test_FakeSuperset::GUEST_TOKEN]], $result->getArrayCopy());
    $requests = self::$superset->getRequests();
    $this->assertCount(2, $requests);
    [$login, $guestToken] = $requests;

    $this->assertSame('POST', $login['method']);
    $this->assertSame('/api/v1/security/login', $login['uri']);
    $this->assertSame('application/json', $login['headers']['content-type']);
    $this->assertSame([
      'password' => 'service-password',
      'provider' => 'db',
      'refresh' => FALSE,
      'username' => 'civicrm-service',
    ], json_decode($login['body'], TRUE));

    $this->assertSame('POST', $guestToken['method']);
    $this->assertSame('/api/v1/security/guest_token', $guestToken['uri']);
    $this->assertSame('application/json', $guestToken['headers']['content-type']);
    $this->assertSame('Bearer ' . CRM_Superset_Test_FakeSuperset::ACCESS_TOKEN, $guestToken['headers']['authorization']);
    $this->assertSame([
      'user' => [
        'username' => 'Ada Lovelace',
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
      ],
      'resources' => [
        ['id' => $granted['embed_id'], 'type' => 'dashboard'],
      ],
      'rls' => [],
    ], json_decode($guestToken['body'], TRUE));
  }

  public function testApiUrlTakesPrecedenceOverBaseUrl(): void {
    // Nothing listens on port 9: a request there fails.
    Civi::settings()->set('superset_base_url', 'http://127.0.0.1:9');
    Civi::settings()->set('superset_api_url', self::$superset->getUrl());
    $this->logInAs(['access superset dashboards']);

    SupersetDashboard::guestToken()->execute();

    $this->assertSame(
      ['/api/v1/security/login', '/api/v1/security/guest_token'],
      array_column(self::$superset->getRequests(), 'uri')
    );
  }

  public function testReusesAccessToken(): void {
    $this->logInAs(['access superset dashboards']);

    SupersetDashboard::guestToken()->execute();
    SupersetDashboard::guestToken()->execute();

    $this->assertSame(
      ['/api/v1/security/login', '/api/v1/security/guest_token', '/api/v1/security/guest_token'],
      array_column(self::$superset->getRequests(), 'uri')
    );
  }

  public function testRequiresAccessPermission(): void {
    $this->logInAs(['access CiviCRM']);

    $denied = FALSE;
    try {
      SupersetDashboard::guestToken()->execute();
    }
    catch (UnauthorizedException $e) {
      $denied = TRUE;
    }

    $this->assertTrue($denied);
    $this->assertSame([], self::$superset->getRequests());
  }

}
