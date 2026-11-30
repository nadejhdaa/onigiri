<?php

use Drupal\Core\StringTranslation\PluralTranslatableMarkup;
use Drupal\views\ViewExecutable;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\Core\Render\Markup;

/**
 * Implements hook_preprocess_views.
 */
function delivery_preprocess_views_view__front_categories__block_1(array &$variables) {
  $variables['view_content_classes'] = ['d-flex', 'flex-column', 'gap-5', 'my-5'];
  $variables['row_attributes']['class'] = ['py-3'];
}


function delivery_preprocess_views_view__delivery_cart_sidebar(array &$variables) {
  if (!empty($variables['footer']['commerce_order_total']['#object'])) {
    $order = $variables['footer']['commerce_order_total']['#object'];
    $items = $order->getItems();
 
    $count = count($items);
  
    $price = $order->getTotalPrice();
    $price_formatted = Drupal::service('commerce_price.currency_formatter')->format(
      $price->getNumber(),
      $price->getCurrencyCode(),
    );

    $markup = new PluralTranslatableMarkup($count, '1 item for <span class="cart-dinamical-total-price">@price</span>', '@count items for <span class="cart-dinamical-total-price">@price</span>', [
      '@count' => $count, 
      '@price' => $price_formatted,
    ]);
    
    $variables['header']['#attributes']['class'] = ['dd'];
    $variables['header'] = [
      '#markup' => $markup,
      '#prefix' => '<div class="py-4 heading fs-3 px-0 mx-4 border-bottom mb-3 border-white border-opacity-25">',
      '#suffix' => '</div>',
    ];

    $url = Url::fromRoute('commerce_checkout.checkout');
    $url->setOptions([
      'attributes' => [
        'class' => ['btn', 'btn-primary', 'w-100', 'btn-lg', 'mt-4', 'mb-5', 'd-flex', 'align-items-center', 'justify-content-center'],
      ],
    ]);

    $icon_build = [
      '#type' => 'component',
      '#component' => 'delivery:icon',
      '#props' => [
        'size' => 'btn-sm',
        'icon_size' => 'fs-2', 
        'icon' => 'arrow-right-short',
        'color' => 'text-white',
        'icon_classes' => ['position-absolute end-0 me-5']
      ],
    ];

    $icon = \Drupal::service('renderer')->render($icon_build);
 
    $link_title = Markup::create('<span>К оформлению</span>' . $icon);
    $link = Link::fromTextAndUrl($link_title, $url)->toString();
    $variables['footer']['checkout'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['d-flex px-3'],
      ],
      'content' => [
        '#markup' => $link,
      ],
      '#weight' => 100,
    ];
  }
}

