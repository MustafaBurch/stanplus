// Admin users (#admin-users): list, search, add, edit and delete users.
const AdminUsersPage = {
  users: [],    // the list from the last load

  init() {
    AdminUsersPage.load();
    $('#userSearch').on('input', AdminUsersPage.render);
    $('#roleFilter').on('change', AdminUsersPage.render);
    $('#addUserButton').on('click', () => AdminUsersPage.openModal(null));
    $('#userForm').on('submit', AdminUsersPage.save);
  },

  load() {
    RestClient.get('users', function (users) {
      AdminUsersPage.users = users;
      AdminUsersPage.render();
    });
  },

  // The search and the role filter work in the browser on the loaded list (no new request)
  render() {
    const search = $('#userSearch').val().trim().toLowerCase();
    const role = $('#roleFilter').val();
    const shown = AdminUsersPage.users.filter(user =>
      (role === '' || user.role === role) &&
      (user.first_name + ' ' + user.last_name + ' ' + user.email).toLowerCase().includes(search));

    if (shown.length === 0) {
      $('#userList').html('<tr><td colspan="7" class="text-center text-muted py-4">No users match your search.</td></tr>');
      return;
    }
    $('#userList').html(shown.map(AdminUsersPage.row).join(''));

    $('#userList [data-edit-id]').on('click', function () {
      const id = Number($(this).data('edit-id'));
      AdminUsersPage.openModal(AdminUsersPage.users.find(u => u.id === id));
    });
    $('#userList [data-delete-id]').on('click', function () {
      AdminUsersPage.remove(Number($(this).data('delete-id')));
    });
  },

  row(user) {
    const badge = user.role === 'admin'
      ? '<span class="badge bg-navy">Admin</span>'
      : '<span class="badge text-bg-light border">User</span>';
    // An admin can't delete their own account here (they would lose access in the middle of their work)
    const deleteButton = user.id === Auth.getUser().id ? '' :
      `<button type="button" class="btn btn-sm btn-outline-danger" data-delete-id="${Number(user.id)}" title="Delete"><i class="bi bi-trash"></i></button>`;
    return `
      <tr>
        <td>${Number(user.id)}</td>
        <td class="text-nowrap">${Utils.escape(user.first_name + ' ' + user.last_name)}</td>
        <td>${Utils.escape(user.email)}</td>
        <td class="text-nowrap">${Utils.escape(user.phone ?? '–')}</td>
        <td>${badge}</td>
        <td>${Utils.date(user.created_at)}</td>
        <td class="text-end text-nowrap">
          <button type="button" class="btn btn-sm btn-outline-primary" data-edit-id="${Number(user.id)}" title="Edit"><i class="bi bi-pencil"></i></button>
          ${deleteButton}
        </td>
      </tr>`;
  },

  // user === null: an empty form to add a user; otherwise the form filled with that user
  openModal(user) {
    $('#userModalLabel').text(user ? 'Edit user' : 'Add user');
    $('#userId').val(user ? user.id : '');
    $('#userFirstName').val(user ? user.first_name : '');
    $('#userLastName').val(user ? user.last_name : '');
    $('#userEmail').val(user ? user.email : '');
    $('#userPhone').val(user ? user.phone : '');
    $('#userRole').val(user ? user.role : 'user');
    // A new user needs a password; when editing, an empty field keeps the old one
    $('#userPassword').val('').prop('required', !user);
    $('#userPasswordHelp').text(user ? 'Leave empty to keep the current password.' : 'At least 8 characters.');
    $('#userError').addClass('d-none');
    bootstrap.Modal.getOrCreateInstance('#userModal').show();
  },

  save(event) {
    event.preventDefault();
    const id = $('#userId').val();
    const data = {
      first_name: $('#userFirstName').val().trim(),
      last_name: $('#userLastName').val().trim(),
      email: $('#userEmail').val().trim(),
      phone: $('#userPhone').val().trim() || null,
      role: $('#userRole').val()
    };
    const password = $('#userPassword').val();
    if (password) data.password = password;           // not sent at all when empty

    const saved = function () {
      bootstrap.Modal.getInstance('#userModal').hide();
      Utils.toast(id ? 'The user was saved.' : 'The user was added.');
      AdminUsersPage.load();
    };
    const showError = message => $('#userError').text(message).removeClass('d-none');   // e.g. the last admin

    if (id) {
      RestClient.put('users/' + id, data, saved, showError);
    } else {
      RestClient.post('users', data, saved, showError);
    }
  },

  remove(id) {
    const user = AdminUsersPage.users.find(u => u.id === id);
    if (!confirm(`Delete ${user.first_name} ${user.last_name}? Their inquiries and favorites are deleted too.`)) return;
    RestClient.delete('users/' + id, function () {
      Utils.toast('The user was deleted.', 'info');
      AdminUsersPage.load();
    });
  }
};
