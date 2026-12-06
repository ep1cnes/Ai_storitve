// Zagon scroll strani (prej vrinjen <script>, zdaj datoteka zaradi Content-Security-Policy)
(function () {
  // Reduced motion: krajši hero.
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var hero = document.getElementById('zacetek');
    if (hero) hero.setAttribute('data-sc-span', '1.2');
  }
  ScrollCraft.mount(document.body);
})();
