<?php

function delivery_preprocess_commerce_order_total_summary(&$variables) {
  $variables['attributes']['class'] = [
    'pt-3', 
    'pb-2', 
    'border border-white border-opacity-25', 
    'border-end-0',
    'border-start-0',
    'border-top-0',
    'mx-3',
  ];
}