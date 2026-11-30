<?php

declare(strict_types=1);

namespace Drupal\delivery_geo;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use GuzzleHttp\ClientInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Resolves a delivery city from IP or browser coordinates.
 */
final class GeoLocator {

  private const IP_ENDPOINT = 'https://suggestions.dadata.ru/suggestions/api/4_1/rs/iplocate/address';
  private const GEO_ENDPOINT = 'https://suggestions.dadata.ru/suggestions/api/4_1/rs/geolocate/address';

  public function __construct(
    private readonly ClientInterface $httpClient,
    private readonly RequestStack $requestStack,
    private readonly SessionInterface $session,
    private readonly CacheBackendInterface $cache,
    private readonly LoggerChannelFactoryInterface $loggerFactory,
  ) {}
  
  /**
   * Gets saved browser location, or resolves a city from the visitor IP.
   *
   * @return array{city: string, region: string, source: string}|null
   */
  public function getLocation(): ?array {
    $saved = $this->session->get('delivery_geo.location');
    if (is_array($saved) && !empty($saved['city'])) {
      return $saved;
    }

    $request = $this->requestStack->getCurrentRequest();
    if (!$request) {
      return NULL;
    }

    $ip = $request->getClientIp(); 
    $ip = '188.244.249.173'; 
    if (!$ip || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === FALSE) {
      return NULL;
    }

    $cid = 'delivery_geo:ip:' . hash('sha256', $ip);
    if ($cached = $this->cache->get($cid)) {
      return $cached->data;
    }

    $token = (string) \Drupal\Core\Site\Settings::get('dadata_api_token', '');
    if ($token === '') {
      return NULL;
    }

    try {
      $response = $this->httpClient->request('GET', self::IP_ENDPOINT, [
        'query' => ['ip' => $ip],
        'headers' => $this->getHeaders($token),
        'timeout' => 5,
      ]);
      $payload = json_decode((string) $response->getBody(), TRUE);
      $data = $payload['location']['data'] ?? [];
      $city = $data['city'] ?? $data['settlement'] ?? NULL;
      if (!$city) {
        return NULL;
      }

      $location = [
        'city' => (string) $city,
        'region' => (string) ($data['region_with_type'] ?? $data['region'] ?? ''),
        'source' => 'ip',
      ];
      $this->cache->set($cid, $location, time() + 86400);
      return $location;
    }
    catch (\Throwable $e) {
      $this->loggerFactory->get('delivery_geo')->warning('DaData IP lookup failed: @message', ['@message' => $e->getMessage()]);
      return NULL;
    }
  }

  /**
   * Resolves coordinates to an address/city.
   *
   * @return array{city: string, region: string, source: string}|null
   */
  public function locateCoordinates(float $lat, float $lon): ?array {
    $token = (string) \Drupal\Core\Site\Settings::get('dadata_api_token', '');
    if ($token === '') {
      throw new \RuntimeException('Не задан токен DaData в settings.php.');
    }

    try {
      $response = $this->httpClient->request('POST', self::GEO_ENDPOINT, [
        'json' => [
          'lat' => $lat,
          'lon' => $lon,
          'radius_meters' => 1000,
          'count' => 1,
        ],
        'headers' => $this->getHeaders($token),
        'timeout' => 7,
      ]);
      $payload = json_decode((string) $response->getBody(), TRUE);
      $data = $payload['suggestions'][0]['data'] ?? [];
      $city = $data['city'] ?? $data['settlement'] ?? NULL;
      if (!$city) {
        return NULL;
      }

      return [
        'city' => (string) $city,
        'region' => (string) ($data['region_with_type'] ?? $data['region'] ?? ''),
        'source' => 'browser',
      ];
    }
    catch (\Throwable $e) {
      $this->loggerFactory->get('delivery_geo')->warning('DaData coordinate lookup failed: @message', ['@message' => $e->getMessage()]);
      throw new \RuntimeException('Не удалось определить город по координатам.', 0, $e);
    }
  }

  /**
   * Stores the selected location in the visitor session.
   */
  public function saveLocation(array $location): void {
    $this->session->set('delivery_geo.location', $location);
  }

  /**
   * Clears the browser-selected location.
   */
  public function clearLocation(): void {
    $this->session->remove('delivery_geo.location');
  }

  private function getHeaders(string $token): array {
    return [
      'Authorization' => 'Token ' . $token,
      'Accept' => 'application/json',
      'Content-Type' => 'application/json',
    ];
  }

}
