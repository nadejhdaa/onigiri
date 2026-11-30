document.addEventListener('DOMContentLoaded', function () {
  const spliders = document.querySelectorAll('.splide-main');

  if (spliders) {
    spliders.forEach((splider) => {
      var splide = new Splide(splider);
      splide.mount();
    });
  }
})
