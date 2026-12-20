// Profile page (#profile): the user's own data, how many favorites and inquiries they have,
// and the forms to change the data and the password.
const ProfilePage = {
  init() {
    RestClient.get('auth/me', ProfilePage.showUser);
    ProfilePage.loadCounts();
    $('#profileForm').on('submit', ProfilePage.saveProfile);
    $('#passwordForm').on('submit', ProfilePage.changePassword);
  },

  showUser(user) {
    $('#profName').text(user.first_name + ' ' + user.last_name);
    $('#profEmailText').text(user.email);
    $('#profRole').text(user.role === 'admin' ? 'Admin' : 'User');
    $('#profSince').text('Member since ' + Utils.date(user.created_at).slice(3));   // "03.2026"
    $('#profFirstName').val(user.first_name);
    $('#profLastName').val(user.last_name);
    $('#profEmail').val(user.email);
    $('#profPhone').val(user.phone || '');
  },

  loadCounts() {
    const me = Auth.getUser().id;
    RestClient.get('favorites?user_id=' + me, function (favorites) {
      const n = favorites.length;
      $('#profFavoriteCount').text(n + (n === 1 ? ' favorite' : ' favorites'));
    });
    RestClient.get('inquiries?user_id=' + me, function (inquiries) {
      const n = inquiries.length;
      $('#profInquiryCount').text(n + (n === 1 ? ' inquiry' : ' inquiries'));
    });
  },

  saveProfile(event) {
    event.preventDefault();
    $('#profileError').addClass('d-none');
    const data = {
      first_name: $('#profFirstName').val().trim(),
      last_name: $('#profLastName').val().trim(),
      email: $('#profEmail').val().trim(),
      phone: $('#profPhone').val().trim() || null      // an empty field removes the phone
    };
    RestClient.put('auth/me', data, function (result) {
      Auth.saveToken(result.token);                    // the new token has the new name and email
      updateNav();
      ProfilePage.showUser(result.user);
      Utils.toast('Your profile was saved.');
    }, function (message) {
      $('#profileError').text(message).removeClass('d-none');
    });
  },

  changePassword(event) {
    event.preventDefault();
    $('#passwordError').addClass('d-none');
    if ($('#profNewPassword').val() !== $('#profNewPassword2').val()) {
      $('#passwordError').text('The new passwords do not match.').removeClass('d-none');
      return;                                          // nothing is sent
    }
    const data = {
      current_password: $('#profOldPassword').val(),
      new_password: $('#profNewPassword').val()
    };
    RestClient.put('auth/me/password', data, function () {
      $('#passwordForm')[0].reset();
      Utils.toast('Your password was changed.');
    }, function (message) {
      $('#passwordError').text(message).removeClass('d-none');   // e.g. "The current password is not correct."
    });
  }
};
