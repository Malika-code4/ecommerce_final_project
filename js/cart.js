/* AI assistance: file relocated and annotated; review browser behaviour after deployment. */
document.querySelectorAll('.nav-toggle').forEach(function (toggle) {
  var navigation = toggle.closest('.site-nav');
  var links = document.getElementById(toggle.getAttribute('aria-controls'));
  var label = toggle.querySelector('.nav-toggle-label');

  if (!navigation || !links || !label) return;

  function setOpen(open) {
    navigation.classList.toggle('menu-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
    label.textContent = open ? 'Close' : 'Menu';
  }

  toggle.addEventListener('click', function () {
    setOpen(toggle.getAttribute('aria-expanded') !== 'true');
  });

  links.addEventListener('click', function (event) {
    if (event.target.closest('a')) setOpen(false);
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
      setOpen(false);
      toggle.focus();
    }
  });

  navigation.classList.add('nav-ready');
});
