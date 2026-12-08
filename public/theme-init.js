/* Applies the saved colour theme before the page paints, so there is no flash. Dark is the default. */
(function () {
  try {
    var saved = localStorage.getItem('clinic-theme');
    var theme = saved === 'light' || saved === 'dark' ? saved : 'dark';
    document.documentElement.classList.toggle('dark', theme === 'dark');
    document.documentElement.dataset.theme = theme;
  } catch (e) {
    document.documentElement.classList.add('dark');
  }
})();
