<?php

use Drupal\Core\Render\Markup;

function delivery_preprocess_commerce_checkout_form(&$variables) {
  $variables['form']['payment_information']['#attributes']['class'][] = 'rounded-3';
  $variables['form']['sidebar']['#attributes']['class'][] = 'rounded-3';

  $variables['form']['actions']['next']['#attributes']['class'][] = 'btn-primary';
  $variables['form']['actions']['next']['#attributes']['class'][] = 'btn-lg';
  $variables['form']['actions']['next']['#attributes']['class'][] = 'mt-4';
}

function delivery_preprocess_commerce_coupon_redemption_form(&$variables) {
  $variables['form']['apply']['#attributes']['class'][] = 'btn-tertiary';
  $variables['form']['apply']['#attributes']['class'][] = 'rounded-2';
  $variables['form']['apply']['#attributes']['class'][] = 'w-100';

  if (!empty($variables['form']['coupons'])) {
    foreach($variables['form']['coupons'] as $key => $coupon_item) {
      if(is_numeric($key)) { 
        $variables['form']['coupons'][$key]['remove_button']['#attributes']['class'] = [
          'btn',
          'btn-outline-primary',
          'btn-xs',
        ];
      }
    }
  }
}