<?php

declare(strict_types=1);

namespace Drupal\delivery_constants;

/**
 * Project-wide constants.
 */
final class ProjectConstants {

  /**
   * Views ID for the cart form.
   */
  public const VIEW_DELIVERY_SIDEBAR = 'delivery_cart_sidebar';

  /**
   * Display ID for the cart form.
   */
  public const VIEW_DELIVERY_SIDEBAR_DISPLAY_ID = 'block_1';

  public const VIEW_DELIVERY_SIDEBAR_CLASS = 'view-delivery-cart-sidebar';

  public const DELIVERY_SIDEBAR_CLASS = 'delivery__sidebar-hidden';
  
  public const DELIVERY_CART_PRICE_TOTAL_CLASSNAME = '.cart-dinamical-total-price';

  public const SIDEBAR_CART_QUANTITY_CLASSNAME = 'delivery__quantity-value';

  public const SIDEBAR_CART_EMPTY_MSG = '<div class="d-flex h-100 align-items-center fs-2 fw-bolder justify-content-center"><h3>Здесь пока ничего нет</h3></div>';
}

