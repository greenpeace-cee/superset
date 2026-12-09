<?php

namespace Civi\Api4\Action\SupersetDashboard;

use Civi\API\Exception\UnauthorizedException;
use Civi\Api4\Contact;
use Civi\Api4\Generic\AbstractAction;
use Civi\Api4\Generic\Result;
use Civi\Api4\SupersetDashboard;
use Civi\Superset\SupersetClient;
use CRM_Superset_ExtensionUtil as E;

/**
 * Get a Superset guest token for the logged-in user to view one dashboard.
 *
 * @method $this setId(int $id)
 * @method int getId()
 */
class GuestToken extends AbstractAction {

  /**
   * Dashboard ID.
   *
   * @var int
   * @required
   */
  protected $id;

  public function _run(Result $result) {
    $dashboard = SupersetDashboard::get(FALSE)
      ->addSelect('embed_id')
      ->addWhere('id', '=', $this->id)
      ->execute()
      ->first();
    if (!$dashboard || ($this->getCheckPermissions() && !\CRM_Superset_BAO_SupersetDashboard::checkViewAccess((int) $this->id))) {
      throw new UnauthorizedException(E::ts('You may not view this dashboard.'));
    }
    $contactId = \CRM_Core_Session::getLoggedInContactID();
    if (!$contactId) {
      throw new \CRM_Core_Exception(E::ts('Guest tokens are only issued to logged-in users.'));
    }
    $contact = Contact::get(FALSE)
      ->addSelect('first_name', 'last_name')
      ->addWhere('id', '=', $contactId)
      ->execute()
      ->single();
    $result[] = [
      'guest_token' => (new SupersetClient())->getGuestToken($dashboard['embed_id'], [
        'username' => 'civicrm_' . $contactId,
        'first_name' => (string) $contact['first_name'],
        'last_name' => (string) $contact['last_name'],
      ]),
    ];
  }

}
