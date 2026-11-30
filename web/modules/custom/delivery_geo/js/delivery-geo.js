(function (Drupal, once, drupalSettings) {
  'use strict';

  Drupal.behaviors.deliveryGeo = {
    attach(context) {
      once('delivery-geo', '[data-delivery-geo-detect]', context).forEach((button) => {
        const GEO_CACHE_TTL = 10 * 60 * 1000;
        const GEO_REQUEST_COOLDOWN = 60 * 1000;

        let cachedPosition = null;
        let cachedPositionAt = 0;
        let lastGeoRequestAt = 0;
        let geoRequestInProgress = false;
        let geoPermissionDenied = false;

        const wrapper = button.closest('[data-delivery-geo]');
        const cityElement = wrapper.querySelector('[data-delivery-geo-city]');
        const messageElement = wrapper.querySelector('[data-delivery-geo-message]');

        const setMessage = (message) => {
          messageElement.textContent = message || '';
        };

        button.addEventListener('click', () => {
          if (!navigator.geolocation) {
            setMessage('Браузер не поддерживает геолокацию.');
            return;
          }

          button.disabled = true;
          setMessage('Определяем местоположение…');

          navigator.geolocation.getCurrentPosition(async (position) => {
            try {
              const tokenResponse = await fetch(Drupal.url('session/token'), {
                credentials: 'same-origin'
              });
              const csrfToken = await tokenResponse.text();

              const response = await fetch(drupalSettings.deliveryGeo.saveUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                  'Content-Type': 'application/json',
                  'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({
                  lat: position.coords.latitude,
                  lon: position.coords.longitude
                })
              });

              const result = await response.json();
              console.log(result)
              if (!response.ok) {
                throw new Error(result.message || 'Не удалось определить город.');
              }

              cityElement.textContent = result.city;
              setMessage('Местоположение определено.');
              wrapper.dispatchEvent(new CustomEvent('deliveryGeo:updated', {
                bubbles: true,
                detail: result
              }));
            }
            catch (error) {
              setMessage(error.message || 'Ошибка определения местоположения.');
            }
            finally {
              button.disabled = false;
            }
          }, (error) => {
            const messages = {
              1: 'Разрешите доступ к местоположению в браузере.',
              2: 'Не удалось определить координаты.',
              3: 'Истекло время ожидания геолокации.'
            };
            setMessage(messages[error.code] || 'Ошибка геолокации.');
            button.disabled = false;
          }, {
            enableHighAccuracy: false,
            timeout: 10000,
            maximumAge: 300000
          });
        });
      });
    }
  };
})(Drupal, once, drupalSettings);
