<?php

use Civi\Test\CiviEnvBuilder;
use Civi\Test\HeadlessInterface;
use PHPUnit\Framework\TestCase;

/**
 * Upgrade steps. They alter tables, so they can't run in a transaction.
 *
 * @group headless
 */
class CRM_Superset_UpgraderTest extends TestCase implements HeadlessInterface {

  private string $freshSchema;

  public function setUpHeadless(): CiviEnvBuilder {
    return \Civi\Test::headless()
      ->installMe(__DIR__)
      ->apply();
  }

  public function setUp(): void {
    parent::setUp();
    $this->freshSchema = self::showCreateTable();
  }

  public function tearDown(): void {
    CRM_Core_DAO::executeQuery("DELETE FROM civicrm_acl WHERE object_table = 'civicrm_superset_dashboard'");
    CRM_Core_DAO::executeQuery('DELETE FROM civicrm_superset_dashboard');
    if (self::showCreateTable() !== $this->freshSchema) {
      CRM_Core_DAO::executeQuery('DROP TABLE civicrm_superset_dashboard');
      CRM_Core_DAO::executeQuery($this->freshSchema);
    }
    parent::tearDown();
  }

  public function testUpgrade1000ReplacesAclRecordsByPermissions(): void {
    // The table as 1.0.0-alpha.2 created it.
    CRM_Core_DAO::executeQuery('ALTER TABLE civicrm_superset_dashboard DROP COLUMN permission');
    CRM_Core_DAO::executeQuery("ALTER TABLE civicrm_superset_dashboard MODIFY title varchar(255) DEFAULT NULL COMMENT 'Title of the dashboard as displayed to users'");
    CRM_Core_DAO::executeQuery("INSERT INTO civicrm_superset_dashboard (title, embed_id) VALUES (NULL, 'untitled-embed-id'), ('Titled', 'titled-embed-id')");
    $dashboardId = (int) CRM_Core_DAO::singleValueQuery("SELECT id FROM civicrm_superset_dashboard WHERE embed_id = 'titled-embed-id'");
    CRM_Core_DAO::executeQuery("
      INSERT INTO civicrm_acl (name, deny, entity_table, entity_id, operation, object_table, object_id, is_active)
      VALUES ('View Titled', 0, 'civicrm_contact', 1, 'View', 'civicrm_superset_dashboard', %1, 1)
    ", [1 => [$dashboardId, 'Integer']]);

    $this->assertTrue(CRM_Extension_System::singleton()->getMapper()->getUpgrader('superset')->upgrade_1000());

    $this->assertSame(self::sortedLines($this->freshSchema), self::sortedLines(self::showCreateTable()));
    $this->assertSame(
      ['untitled-embed-id' => 'untitled-embed-id', 'titled-embed-id' => 'Titled'],
      CRM_Core_DAO::executeQuery('SELECT embed_id, title FROM civicrm_superset_dashboard ORDER BY id')->fetchMap('embed_id', 'title')
    );
    $this->assertSame(0, (int) CRM_Core_DAO::singleValueQuery("SELECT COUNT(*) FROM civicrm_acl WHERE object_table = 'civicrm_superset_dashboard'"));
  }

  private static function showCreateTable(): string {
    $dao = CRM_Core_DAO::executeQuery('SHOW CREATE TABLE civicrm_superset_dashboard');
    $dao->fetch();
    return preg_replace('/ AUTO_INCREMENT=\d+/', '', $dao->Create_Table);
  }

  /**
   * Lines of a CREATE TABLE statement in sorted order (the column order differs
   * after ALTER TABLE).
   */
  private static function sortedLines(string $createTable): array {
    $lines = array_map(fn($line) => rtrim(trim($line), ','), explode("\n", $createTable));
    sort($lines);
    return $lines;
  }

}
