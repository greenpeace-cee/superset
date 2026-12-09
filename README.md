# superset

[![Run unit tests](https://github.com/greenpeace-cee/superset/actions/workflows/unit-tests.yml/badge.svg)](https://github.com/greenpeace-cee/superset/actions/workflows/unit-tests.yml)

Embed [Apache Superset](https://superset.apache.org/) dashboards in CiviCRM.

The extension is licensed under [AGPL-3.0](LICENSE.txt). `composer install` downloads Superset's embedded SDK
(Apache License 2.0) into `packages/superset-embedded-sdk`.

## Requirements

* PHP 8.5+
* CiviCRM 6.21+
* Superset 6.1 (the embedded SDK version is set in `composer.json`: 0.3.0)
* [Composer](https://getcomposer.org/), to download the embedded SDK

## Installation (CLI, Git)

Sysadmins and developers may clone the [Git](https://en.wikipedia.org/wiki/Git) repo for this extension and
install it with the command-line tool [cv](https://github.com/civicrm/cv).

```bash
git clone https://github.com/greenpeace-cee/superset.git
composer install --working-dir=superset --no-dev
cv en superset
```

Run `composer install --no-dev` again after updates that change `composer.json`.

## Configuration

In Superset:

1. Enable embedding: `FEATURE_FLAGS = {"EMBEDDED_SUPERSET": True}`, a strong `GUEST_TOKEN_JWT_SECRET`, and a guest
   role (`GUEST_ROLE_NAME`) that may read the dashboards' datasets.
2. Allow CiviCRM to frame Superset: add `"frame-ancestors": ["https://<civicrm host>"]` to the content security
   policy in `TALISMAN_CONFIG`.
3. Create a user for CiviCRM with a role that has `can grant guest token` and `can read` on `SecurityRestApi`.
4. For each dashboard: choose *Embed dashboard* in its menu, add the CiviCRM URL (with `https://`) to the allowed
   domains, and copy the embed ID.

In CiviCRM:

1. Enter the Superset URL and the user under Administer > System Settings > Superset Settings
   (`civicrm/admin/setting/superset`). The password is stored encrypted if `CIVICRM_CRED_KEYS` is set.
   If the CiviCRM server reaches Superset under another URL than browsers do, set the API URL as well.
2. Add dashboards under Reports > Superset Dashboards (`civicrm/superset/dashboards`) with their embed ID and the
   permissions that may view them.

Permissions:

* "Superset: access dashboards" (`access superset dashboards`): see the dashboard list and open the dashboards that
  list one of the user's permissions.
* "Superset: view all dashboards" (`view all superset dashboards`): open every dashboard, whatever permissions it
  lists.
* "Superset: administer" (`administer superset`): manage dashboards and settings, and open every dashboard.

Each dashboard also has a virtual permission `@superset:<id>` (users who may view it), for example for a menu item
that links to `civicrm/superset/dashboard?id=<id>`.

## Entities and APIs

* `SupersetDashboard` (table `civicrm_superset_dashboard`): title, embed ID and permissions. Managed through API4;
  `get` returns the dashboards the user may view.
* API4 action `SupersetDashboard.guestToken` (parameter `id`): a Superset guest token for the logged-in user to view
  one dashboard.

## Development

Run the tests in a buildkit/civibuild environment, after `composer install`:

```bash
CIVICRM_UF=UnitTests phpunit9
```
