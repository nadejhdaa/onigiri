<?php

function delivery_preprocess_layout__onecol(&$variables) {
  $key_first = array_key_first($variables['content']['content']);
  if(!empty($key_first) && !empty($variables['content']['content'][$key_first]['#plugin_id']))
    $plugin_id = $variables['content']['content'][$key_first]['#plugin_id'];

    switch ($plugin_id) {
      case 'views_block:front_categories-block_1':
        // $variables['attributes']['class'] = str_replace('container', '', $variables['attributes']['class']);
        break;
    }  
}