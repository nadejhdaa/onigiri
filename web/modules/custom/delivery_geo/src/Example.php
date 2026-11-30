<?php

declare(strict_types=1);

namespace Drupal\delivery_geo;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Psr\Http\Client\ClientInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * @todo Add class description.
 */
final class Example {

  /**
   * Constructs an Example object.
   */
  public function __construct(
    private readonly SessionInterface $session,
    private readonly ClientInterface $httpClient,
    private readonly RequestStack $requestStack,
    private readonly CacheBackendInterface $cacheDefault,
    private readonly LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * @todo Add method description.
   */
  public function doSomething(): void {
    // @todo Place your code here.
  }

}
