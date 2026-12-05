(function () {
  function bindBannerProgress() {
    document.querySelectorAll('.gb-home-banner').forEach(function (banner) {
      var slider = banner.querySelector('.swiper');
      var progress = banner.querySelector('.wpbb-swiper-progress');
      var swiper = slider && slider.swiper;
      if (!progress || !swiper || !swiper.autoplay || !swiper.autoplay.running) return;

      progress.style.setProperty('--wpbb-swiper-progress', 0);
      swiper.on('autoplayTimeLeft', function (instance, timeLeft, remaining) {
        progress.style.setProperty('--wpbb-swiper-progress', Math.max(0, Math.min(1, 1 - remaining)));
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindBannerProgress);
  } else {
    bindBannerProgress();
  }
})();
