// Login page (#login): sends the email and password, keeps the token and opens the start page.
const LoginPage = {
  init() {
    $('#loginForm').on('submit', function (event) {
      event.preventDefault();                      // stay in the SPA, no page reload
      $('#loginError').addClass('d-none');

      const data = {
        email: $('#loginEmail').val().trim(),
        password: $('#loginPassword').val()
      };

      RestClient.post('auth/login', data, function (result) {
        Auth.saveToken(result.token);
        Utils.toast('Welcome back, ' + result.user.first_name + '!');
        // Admins start on the dashboard, users on their profile
        location.hash = result.user.role === 'admin' ? '#admin-dashboard' : '#profile';
      }, function (message) {
        $('#loginError').text(message).removeClass('d-none');   // e.g. "Invalid email or password."
      });
    });
  }
};
