<?php

use Civi\Api4\System;
use Civi\Test\FormTrait;

/**
 * The settings page and the encrypted password.
 *
 * @group headless
 */
class CRM_Superset_SettingsTest extends CRM_Superset_Test_SupersetTestCase {

  use FormTrait;

  private const PATH = 'civicrm/admin/setting/superset';

  public function testFormStoresPasswordEncrypted(): void {
    $this->logInAs(['administer superset']);

    $this->submitForm([
      'superset_base_url' => 'https://superset.example.org',
      'superset_api_url' => 'http://superset:8088',
      'superset_username' => 'civicrm-service',
      'superset_password' => 'secret',
    ]);

    $settings = Civi::settings();
    $this->assertSame('https://superset.example.org', $settings->get('superset_base_url'));
    $this->assertSame('http://superset:8088', $settings->get('superset_api_url'));
    $this->assertSame('civicrm-service', $settings->get('superset_username'));
    $this->assertStringNotContainsString('secret', $settings->get('superset_password'));
    $this->assertSame('secret', Civi::service('crypto.token')->decrypt($settings->get('superset_password'), 'CRED'));
  }

  public function testEmptyPasswordKeepsStoredPassword(): void {
    $this->logInAs(['administer superset']);
    Civi::settings()->set('superset_password', 'stored-value');

    $this->submitForm([
      'superset_base_url' => 'https://superset.example.org',
      'superset_api_url' => '',
      'superset_username' => 'civicrm-service',
      'superset_password' => '',
    ]);

    $this->assertSame('stored-value', Civi::settings()->get('superset_password'));
  }

  public function testPageDoesNotShowPassword(): void {
    $this->logInAs(['administer superset']);
    Civi::settings()->set('superset_username', 'civicrm-service');
    Civi::settings()->set('superset_password', Civi::service('crypto.token')->encrypt('secret', 'CRED'));
    $stored = Civi::settings()->get('superset_password');

    $html = $this->renderPage(self::PATH, ['reset' => 1]);

    $this->assertStringContainsString('civicrm-service', $html);
    $this->assertStringContainsString('<input name="superset_password" type="password" value=""', $html);
    $this->assertStringNotContainsString('secret', $html);
    $this->assertStringNotContainsString($stored, $html);
  }

  public function testPageRequiresAdministerPermission(): void {
    $this->logInAs(['access superset dashboards', 'access CiviCRM']);

    $this->expectException(CRM_Core_Exception::class);
    $this->renderPage(self::PATH, ['reset' => 1]);
  }

  public function testKeyRotationEncryptsPlainPassword(): void {
    Civi::settings()->set('superset_password', 'plain-secret');

    System::rotateKey(FALSE)->setTag('CRED')->execute();

    $stored = Civi::settings()->get('superset_password');
    $this->assertNotSame('plain-secret', $stored);
    $this->assertSame('plain-secret', Civi::service('crypto.token')->decrypt($stored, 'CRED'));
  }

  private function submitForm(array $values): void {
    $this->getTestForm(CRM_Superset_Form_Settings::class, $values, ['q' => self::PATH])
      ->processForm();
  }

}
