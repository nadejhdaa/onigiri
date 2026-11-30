<?php

declare(strict_types=1);

namespace Drupal\delivery_geo\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\delivery_geo\GeoLocator;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a delivery city selector block.
 *
 * @Block(
 *   id = "delivery_geo_block",
 *   admin_label = @Translation("Город доставки"),
 *   category = @Translation("Delivery")
 * )
 */
final class DeliveryGeoBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    private readonly GeoLocator $geoLocator,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('delivery_geo.locator'),
    );
  }

  public function build(): array {
    $location = $this->geoLocator->getLocation();
    $city = $location['city'] ?? 'Выберите город';

    return [
      '#theme' => 'delivery_geo_block',
      '#city' => $city,
      '#attached' => [
        'library' => ['delivery_geo/geo'],
        'drupalSettings' => [
          'deliveryGeo' => [
            'saveUrl' => '/delivery-geo/save-location',
          ],
        ],
      ],
      '#cache' => [
        'contexts' => ['session', 'ip'],
        'max-age' => 0,
      ],
    ];
  }

}
