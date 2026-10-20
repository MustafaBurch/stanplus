// StanPlus – simple hash router.
// The part of the URL after "#" is the route name, and the route name is also
// the name of the view file: "#admin-apartments" loads "views/admin-apartments.html".

const app = document.getElementById('app');   // <main> where views are shown
const navMenu = document.getElementById('mainNav'); // collapsible part of the navbar

// Read the route from the URL. An empty hash ("" or "#") means the home page.
function getRoute() {
  return location.hash.slice(1) || 'home';
}

// Load the view file for the current route and put it into <main id="app">.
async function loadView() {
  const route = getRoute();

  // Only allow simple kebab-case names (letters, numbers, "-"),
  // so the hash cannot point to other files, e.g. "#../index".
  const isValid = /^[a-z0-9-]+$/.test(route);

  try {
    let response = isValid ? await fetch(`views/${route}.html`) : null;

    // Unknown route (no such view file) -> show the 404 view instead.
    if (!response || !response.ok) {
      response = await fetch('views/404.html');
    }

    // If a modal is still open (e.g. user pressed "Back"), close it first,
    // otherwise its dark backdrop would stay on the new page.
    document.querySelectorAll('.modal.show').forEach(modal => bootstrap.Modal.getInstance(modal).hide());

    app.innerHTML = await response.text();
  } catch (error) {
    // fetch() itself fails when the page is not served over HTTP.
    app.innerHTML = '<div class="container py-5"><div class="alert alert-danger">' +
      'The page could not be loaded. Please run the app on a web server.</div></div>';
  }

  highlightNav(route);
  window.scrollTo(0, 0); // start each new page at the top
}

// Mark the navbar link of the current route as active.
function highlightNav(route) {
  document.querySelectorAll('[data-route]').forEach(link => {
    link.classList.toggle('active', link.dataset.route === route);
  });

  // All admin pages start with "admin-", so the "Admin" dropdown is active on them.
  document.getElementById('adminMenu').classList.toggle('active', route.startsWith('admin-'));
}

// On mobile, close the opened navbar after the user clicks a link.
// (The "Admin" toggle is skipped, because it only opens the dropdown.)
document.querySelectorAll('#mainNav a:not(.dropdown-toggle)').forEach(link => {
  link.addEventListener('click', () => {
    bootstrap.Collapse.getOrCreateInstance(navMenu, { toggle: false }).hide();
  });
});

// Load a new view every time the hash changes (link click, back/forward button).
window.addEventListener('hashchange', loadView);

// Load the first view when the page is opened or refreshed.
loadView();
