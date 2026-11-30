<?php

use Drupal\delivery_constants\ProjectConstants;

function delivery_preprocess_commerce_cart_block(array &$variables) {
  $cart_service = Drupal::service('custom_product_commerce_utility.cart_service');
  $variables['total_price'] = $cart_service->getTotalPrice();
  
  $form['#attached']['drupalSettings']['cartConstants'] = [
    'cartTopBlockPriceTotalClassname' => ProjectConstants::DELIVERY_CART_PRICE_TOTAL_CLASSNAME,
  ];
}


function delivery_preprocess_block__commerce_cart(array &$variables) {
  $variables['content_attributes']['class'][] = 'd-flex';
  $variables['content_attributes']['class'][] = 'align-items-center';
  $variables['content_attributes']['class'][] = 'px-2';
  $variables['content_attributes']['class'][] = 'h-100';

}
