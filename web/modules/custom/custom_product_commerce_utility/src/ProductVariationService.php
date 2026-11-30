<?php

declare(strict_types=1);

namespace Drupal\custom_product_commerce_utility;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\commerce_product\Entity\ProductInterface;

/**
 * @todo Add class description.
 */
final class ProductVariationService
{
  /**
   * Constructs a ProductVariationService object.
   */
    public function __construct(
        private readonly EntityTypeManagerInterface $entityTypeManager,
    ) {
    }

  /**
   * @todo Add method description.
   */
    public function getProductVariationsByAttributeValues(ProductInterface $product, $values = [])
    {
      // @todo Place your code here.
    }
}
