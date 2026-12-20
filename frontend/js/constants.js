// Settings that every script uses.
const Constants = {
  // The site is opened as .../frontend/ and the API lives next to it in .../backend/,
  // so the API address is built from the page address (works locally and on a server).
  API_BASE_URL: location.origin + location.pathname.replace(/frontend\/.*$/, 'backend/'),

  // localStorage key of the login token (JWT)
  TOKEN_KEY: 'stanplus_token'
};
