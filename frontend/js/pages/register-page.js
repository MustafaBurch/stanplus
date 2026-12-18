// Register page (#register): creates an account, which logs the new user in at once.
const RegisterPage = {
  init() {
    $('#registerForm').on('submit', function (event) {
      event.preventDefault();

      if ($('#regPassword').val() !== $('#regPassword2').val()) {
        RegisterPage.showError('The passwords do not match.');
        return;                                     // nothing is sent
      }

      const data = {
        first_name: $('#regFirstName').val().trim(),
        last_name: $('#regLastName').val().trim(),
        email: $('#regEmail').val().trim(),
        password: $('#regPassword').val()
      };
      const phone = $('#regPhone').val().trim();
      if (phone) data.phone = phone;               // the phone is optional

      RestClient.post('auth/register', data, function (result) {
        Auth.saveToken(result.token);
        Utils.toast('Welcome, ' + result.user.first_name + '! Your account is ready.');
        location.hash = '#profile';
      }, RegisterPage.showError);                   // e.g. "This email is already registered."
    });
  },

  showError(message) {
    $('#registerError').text(message).removeClass('d-none');
  }
};
