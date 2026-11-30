/**
 * @file
 * Defines Javascript behaviors for the commerce cart module.
 */

(($, Drupal) => {
  Drupal.behaviors.deliveryCommerceCartBlock = {
    attach(context) {
      const body = document.querySelector('body');
      const sidebarHidden = document.querySelector('.delivery__sidebar-hidden');

      const parentElements = once(
        'my-parent-once-id', // Уникальный ID для родителей
        '.cart--cart-block',
        context
      );

      if (parentElements.length > 0) {
        parentElements.forEach((parent) => {

          const childElements = once(
            'my-child-once-id', // Уникальный ID для детей
            '.cart-block--link__expand--delivery',  // Искомый класс
            parent              // <-- ВОТ ОН, КОНТЕКСТ!
          );
  
          childElements.forEach((link) => {
            // Ваша логика для child
            $(link).on('click', (e) => {
              e.preventDefault();
              sidebarHidden.classList.toggle('open');
              body.classList.toggle('sidebar-open');
            })
          });
        }); 

        document.addEventListener('click', (e) => {
          if (sidebarHidden.contains(e.target) && !e.target.classList.contains('ui-button-icon')) return;
          if (e.target.closest('.cart-block--link__expand--delivery')) return;

          sidebarHidden.classList.remove('open');
          body.classList.remove('sidebar-open');
        });
      }

      $(once('product-modal-link', '.product-variation-modal-link', context)).each(function () {
        const $button= $(this);

        $button.on('click', function (e) {
          sidebarHidden.classList.remove('open');
          body.classList.remove('sidebar-open');
        });

      });

    },
  };
})(jQuery, Drupal);
