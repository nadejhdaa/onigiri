<?php

declare(strict_types=1);

namespace Drupal\delivery_geo\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\delivery_geo\GeoLocator;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Handles browser geolocation requests.
 */
final class GeoController extends ControllerBase {

  public function __construct(
    private readonly GeoLocator $geoLocator,
  ) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('delivery_geo.locator'));
  }

  public function saveLocation(Request $request): JsonResponse {
    $payload = json_decode($request->getContent(), TRUE);
    $lat = $payload['lat'] ?? NULL;
    $lon = $payload['lon'] ?? NULL;

    if (!is_numeric($lat) || !is_numeric($lon)) {
      return new JsonResponse(['message' => 'Переданы некорректные координаты.'], 400);
    }

    $lat = (float) $lat;
    $lon = (float) $lon;
    if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
      return new JsonResponse(['message' => 'Координаты вне допустимого диапазона.'], 400);
    }

    try {
      $location = $this->geoLocator->locateCoordinates($lat, $lon);
      if (!$location) {
        return new JsonResponse(['message' => 'Не удалось определить населённый пункт.'], 404);
      }

      // Keep coordinates in the session for later delivery-zone checks.
      $location['lat'] = $lat;
      $location['lon'] = $lon;
      $this->geoLocator->saveLocation($location);

      return new JsonResponse([
        'city' => $location['city'],
        'region' => $location['region'],
        'source' => $location['source'],
      ]);
    }
    catch (\Throwable $e) {
      return new JsonResponse(['message' => $e->getMessage()], 502);
    }
  }

}
