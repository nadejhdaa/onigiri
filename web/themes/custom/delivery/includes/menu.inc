<?php

use Drupal\user\Entity\User;
use Drupal\Core\Render\Markup;

/**
 * Preprocesses the account menu.
 */
function delivery_preprocess_menu__account(&$variables) {
  $path = \Drupal::service('path.current')->getPath();
  $alias = \Drupal::service('path_alias.manager')->getAliasByPath($path);
  $body_class = str_replace('/', '-', trim($alias, '/'));
  if (!empty($body_class)) {
    $variables['attributes']['class'][] = 'page-' . $body_class;
  }

  $user = $variables['user'];
  

  foreach ($variables['items'] as $key => &$item) {
    if (isset($item['url']) && $item['url']->isRouted()) {
      $route_name = $item['url']->getRouteName();

      $variables['items'][$key]['url']->setOptions(['attributes' => ['class' => ['btn',  'btn-primary', 'btn-sm', 'rounded-pill']]]);

      if($route_name == 'user.page') {
        if ($user->isAuthenticated()) {
          $account = User::load($user->id());
          $title = !$account->get('field_name')->isEmpty() ? $account->get('field_name')->value : $account->getEmail();
          $variables['items'][$key]['title'] = $title;
        }
      }

      if ($route_name == 'user.login' || $route_name == 'user.page') {
        $renderer = \Drupal::service('renderer');

        $title = $variables['items'][$key]['title'];
        $icon_build = [
          '#type' => 'component',
          '#component' => 'delivery:icon',
          '#props' => [
            'size' => 'btn-md',
            'icon_size' => 'fs-4', 
            'icon' => 'person',
            'color' => 'text-info',
          ],
        ];

        $icon = $renderer->render($icon_build);
        $variables['items'][$key]['title'] = Markup::create($icon . '<span class="ms-2">' . $title . '</span>');
        $variables['items'][$key]['url']->setOptions(['attributes' => [
          'class' => [
            'btn', 
            'btn-outline-info', 
            'btn-sm', 
            'rounded-pill',
            'd-flex align-items-center'
            ],
          ],
        ]);

      }
    }
  }  
}