// StanPlus – simple hash router.
// The part of the URL after "#" is the route name, and the route name is also
// the name of the view file: "#admin-apartments" loads "views/admin-apartments.html".
// Parameters follow a "?": "#apartment?id=3" loads views/apartment.html with id=3.

const app = document.getElementById('app');   // <main> where views are shown
const navMenu = document.getElementById('mainNav'); // collapsible part of the navbar

// Route name -> page object. After the view's HTML is in place, the router calls page.init(params),
// which loads the page's data (or, on #contact, draws the office map). Pages without a script (about, 404, 403) are not listed.
const PAGES = {
  'home': HomePage,
  'apartments': ApartmentsPage,
  'apartment': ApartmentPage,
  'contact': ContactPage,
  'profile': ProfilePage,
  'favorites': FavoritesPage,
  'inquiries': InquiriesPage,
  'admin-dashboard': AdminDashboardPage,
  'admin-cities': AdminCitiesPage,
  'admin-users': AdminUsersPage,
  'admin-apartments': AdminApartmentsPage,
  'admin-inquiries': AdminInquiriesPage,
  'login': LoginPage,
  'register': RegisterPage
};

// Pages that need a login. Every "admin-..." page also needs the admin role.
const USER_PAGES = ['profile', 'favorites', 'inquiries'];

// The route name: the part of the hash before "?". An empty hash means the home page.
function getRoute() {
  return location.hash.slice(1).split('?')[0] || 'home';
}

// The parameters after "?" in the hash: "#apartment?id=3" -> getParams().get('id') === '3'
function getParams() {
  return new URLSearchParams(location.hash.split('?')[1] || '');
}

// Route guard. Returns the view to show, or null after sending a guest to the login page.
// It only decides what the page shows: the backend still checks the token on every request.
function checkAccess(route) {
  const isAdminPage = route.startsWith('admin-');

  if ((isAdminPage || USER_PAGES.includes(route)) && !Auth.isLoggedIn()) {
    Utils.toast('Please log in first.', 'warning');
    location.hash = '#login';                 // the hashchange loads the login page
    return null;
  }
  if (isAdminPage && !Auth.isAdmin()) {
    return '403';                             // a user who opens an admin page
  }
  return route;
}

// Load the view file for the current route, put it into <main id="app"> and start its page script.
async function loadView() {
  const route = getRoute();
  let view = checkAccess(route);
  if (view === null) return;

  // Only allow simple kebab-case names (letters, numbers, "-"),
  // so the hash cannot point to other files, e.g. "#../index".
  const isValid = /^[a-z0-9-]+$/.test(view);

  try {
    let response = isValid ? await fetch(`views/${view}.html`) : null;

    // Unknown route (no such view file) -> show the 404 view instead.
    if (!response || !response.ok) {
      view = '404';
      response = await fetch('views/404.html');
    }

    // If a modal is still open (e.g. user pressed "Back"), close it first,
    // otherwise its dark backdrop would stay on the new page.
    // Our modals have no "fade" class: without the animation, hide() closes them at once,
    // even if the modal was opened a moment ago (during an animation Bootstrap ignores hide()).
    document.querySelectorAll('.modal.show').forEach(modal => bootstrap.Modal.getInstance(modal).hide());

    app.innerHTML = await response.text();
    updateNav();   // after the view is in place, so its own guest-only/user-only parts are toggled too
  } catch (error) {
    // fetch() itself fails when the page is not served over HTTP.
    app.innerHTML = '<div class="container py-5"><div class="alert alert-danger">' +
      'The page could not be loaded. Please run the app on a web server.</div></div>';
    return;
  }

  if (PAGES[view]) {
    PAGES[view].init(getParams());
  }
  highlightNav(route);
  window.scrollTo(0, 0); // start each new page at the top
}

// Show the parts of the navbar and of the current view that fit the logged-in user (the token says who it is):
// guest-only = only without login (Login/Register, "Create an account"), user-only = any logged-in user,
// admin-only = admins (the Admin menu).
function updateNav() {
  const user = Auth.getUser();
  $('.guest-only').toggleClass('d-none', user !== null);
  $('.user-only').toggleClass('d-none', user === null);
  $('.admin-only').toggleClass('d-none', !Auth.isAdmin());
  $('#navUserName').text(user ? user.first_name : '');   // .text(): the name is never read as HTML
}

// Mark the navbar link of the current route as active.
function highlightNav(route) {
  document.querySelectorAll('[data-route]').forEach(link => {
    link.classList.toggle('active', link.dataset.route === route);
  });

  // All admin pages start with "admin-", so the "Admin" dropdown is active on them.
  document.getElementById('adminMenu').classList.toggle('active', route.startsWith('admin-'));
}

// "Log out": forget the token and go to the home page.
$('#logoutLink').on('click', function (event) {
  event.preventDefault();
  Auth.logout();
  updateNav();
  Utils.toast('You have been logged out.', 'info');
  location.hash = '#home';
});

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
