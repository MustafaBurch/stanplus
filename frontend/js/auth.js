// The login token (JWT) in the browser.
// The page only READS the token to know who is logged in (name in the navbar, which menus to show).
// It never trusts it: the backend checks the token's signature on every protected request.
const Auth = {
  saveToken(token) {
    localStorage.setItem(Constants.TOKEN_KEY, token);
  },

  getToken() {
    return localStorage.getItem(Constants.TOKEN_KEY);
  },

  logout() {
    localStorage.removeItem(Constants.TOKEN_KEY);
  },

  // A JWT is "header.payload.signature"; the payload is base64url-encoded JSON: {iat, exp, user}.
  // Returns payload.user, or null when there is no token, it is broken or it has expired.
  getUser() {
    const token = this.getToken();
    if (!token) return null;
    try {
      const base64 = token.split('.')[1].replace(/-/g, '+').replace(/_/g, '/');
      // atob() gives bytes; TextDecoder turns them into UTF-8 text, so "Ćamil" stays "Ćamil"
      const bytes = Uint8Array.from(atob(base64), c => c.charCodeAt(0));
      const payload = JSON.parse(new TextDecoder().decode(bytes));
      if (payload.exp * 1000 < Date.now()) return null;   // exp is in seconds
      return payload.user;
    } catch (error) {
      return null;
    }
  },

  isLoggedIn() {
    return this.getUser() !== null;
  },

  isAdmin() {
    const user = this.getUser();
    return user !== null && user.role === 'admin';
  }
};
