<?php

namespace Civi\Superset;

use CRM_Superset_ExtensionUtil as E;
use Civi\Crypto\Exception\CryptoException;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;

/**
 * Server-side requests to the Superset API.
 *
 * Logs in as the service user from the settings and requests guest tokens,
 * which let the browser embed dashboards.
 */
class SupersetClient {

  /**
   * Superset's access tokens are valid for 15 minutes.
   */
  private const ACCESS_TOKEN_TTL = 840;

  private string $apiUrl;

  private Client $http;

  public function __construct() {
    $settings = \Civi::settings();
    $this->apiUrl = rtrim((string) ($settings->get('superset_api_url') ?: $settings->get('superset_base_url')), '/');
    if ($this->apiUrl === '') {
      throw new \CRM_Core_Exception(E::ts('The Superset URL is not configured.'));
    }
    $this->http = new Client([
      'base_uri' => $this->apiUrl . '/api/v1/',
      // Superset ties the CSRF token to its session cookie.
      'cookies' => new CookieJar(),
      'http_errors' => FALSE,
      'timeout' => 30,
    ]);
  }

  /**
   * Request a guest token that lets the user view one embedded dashboard.
   *
   * @param string $embedId
   *   The dashboard's embed ID.
   * @param array $user
   *   Keys username, first_name, last_name.
   *
   * @return string
   * @throws \CRM_Core_Exception
   */
  public function getGuestToken(string $embedId, array $user): string {
    $body = [
      'user' => $user,
      'resources' => [['type' => 'dashboard', 'id' => $embedId]],
      'rls' => [],
    ];
    // A cached access token can become invalid early, e.g. after a Superset
    // restart: then log in again once.
    return $this->requestGuestToken($body, $this->getAccessToken(), TRUE)
      ?? $this->requestGuestToken($body, $this->getAccessToken(TRUE), FALSE);
  }

  /**
   * @return string|null
   *   NULL if Superset rejected the access token and $returnOnRejectedToken is set.
   */
  private function requestGuestToken(array $body, string $accessToken, bool $returnOnRejectedToken): ?string {
    $headers = ['Authorization' => "Bearer $accessToken"];
    $csrfResponse = $this->send('GET', 'security/csrf_token/', ['headers' => $headers]);
    if ($returnOnRejectedToken && $csrfResponse->getStatusCode() === 401) {
      return NULL;
    }
    $headers['X-CSRFToken'] = $this->readJson($csrfResponse, 'security/csrf_token/', 'result');
    // Superset checks that the referrer has the same origin on HTTPS.
    $headers['Referer'] = $this->apiUrl . '/';
    $response = $this->send('POST', 'security/guest_token/', ['headers' => $headers, 'json' => $body]);
    if ($returnOnRejectedToken && $response->getStatusCode() === 401) {
      return NULL;
    }
    return $this->readJson($response, 'security/guest_token/', 'token');
  }

  private function getAccessToken(bool $refresh = FALSE): string {
    $settings = \Civi::settings();
    $username = (string) $settings->get('superset_username');
    $cacheKey = 'superset_access_token_' . md5($this->apiUrl . "\n" . $username);
    $cache = \Civi::cache('long');
    // The token is a credential: like the password, it is cached encrypted if
    // CRED keys are set.
    $crypto = \Civi::service('crypto.token');
    $accessToken = NULL;
    $cached = $refresh ? NULL : $cache->get($cacheKey);
    if ($cached) {
      try {
        $accessToken = $crypto->decrypt($cached);
      }
      catch (CryptoException $e) {
        // Encrypted with a key that is gone: log in again.
      }
    }
    if (!$accessToken) {
      $response = $this->send('POST', 'security/login', [
        'json' => [
          'username' => $username,
          'password' => self::getPassword(),
          'provider' => 'db',
          'refresh' => FALSE,
        ],
      ]);
      $accessToken = $this->readJson($response, 'security/login', 'access_token');
      $cache->set($cacheKey, $crypto->encrypt($accessToken, 'CRED'), self::ACCESS_TOKEN_TTL);
    }
    return $accessToken;
  }

  /**
   * The password setting, decrypted. A plain-text value (e.g. set in
   * civicrm.settings.php) is used as it is.
   */
  private static function getPassword(): string {
    try {
      return \Civi::service('crypto.token')->decrypt((string) \Civi::settings()->get('superset_password'));
    }
    catch (CryptoException $e) {
      throw new \CRM_Core_Exception(E::ts('The Superset password cannot be decrypted. Check the encryption keys or enter the password again.'), 0, [], $e);
    }
  }

  private function send(string $method, string $path, array $options): ResponseInterface {
    try {
      return $this->http->request($method, $path, $options);
    }
    catch (GuzzleException $e) {
      \Civi::log()->error('Superset request {path} failed: {message}', ['path' => $path, 'message' => $e->getMessage()]);
      throw new \CRM_Core_Exception(E::ts('Could not connect to Superset.'), 0, [], $e);
    }
  }

  /**
   * Read one value from a successful JSON response.
   *
   * @throws \CRM_Core_Exception
   */
  private function readJson(ResponseInterface $response, string $path, string $key): string {
    $status = $response->getStatusCode();
    $body = (string) $response->getBody();
    $data = json_decode($body, TRUE);
    if ($status !== 200 || !is_string($data[$key] ?? NULL)) {
      \Civi::log()->error('Superset request {path} failed with HTTP {status}: {body}', [
        'path' => $path,
        'status' => $status,
        'body' => mb_substr($body, 0, 1000),
      ]);
      throw new \CRM_Core_Exception(E::ts('Superset rejected the request %1 (HTTP %2).', [1 => $path, 2 => $status]));
    }
    return $data[$key];
  }

}
