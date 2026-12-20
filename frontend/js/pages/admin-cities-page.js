// Admin cities (#admin-cities): list, add, edit and delete cities.
const AdminCitiesPage = {
  cities: [],    // the list from the last load

  init() {
    AdminCitiesPage.load();
    $('#addCityButton').on('click', () => AdminCitiesPage.openModal(null));
    $('#cityForm').on('submit', AdminCitiesPage.save);
  },

  load() {
    RestClient.get('cities', AdminCitiesPage.render);
  },

  render(cities) {
    AdminCitiesPage.cities = cities;
    $('#cityList').html(cities.map(city => `
      <tr>
        <td>${Number(city.id)}</td>
        <td class="text-nowrap">${Utils.escape(city.name)}</td>
        <td>${Utils.escape(city.postal_code ?? '–')}</td>
        <td class="text-nowrap">${Utils.escape(city.region ?? '–')}</td>
        <td>${Number(city.apartment_count)}</td>
        <td class="text-end text-nowrap">
          <button type="button" class="btn btn-sm btn-outline-primary" data-edit-id="${Number(city.id)}" title="Edit"><i class="bi bi-pencil"></i></button>
          <button type="button" class="btn btn-sm btn-outline-danger" data-delete-id="${Number(city.id)}" title="Delete"><i class="bi bi-trash"></i></button>
        </td>
      </tr>`).join(''));

    $('#cityList [data-edit-id]').on('click', function () {
      const id = Number($(this).data('edit-id'));
      AdminCitiesPage.openModal(AdminCitiesPage.cities.find(c => c.id === id));
    });
    $('#cityList [data-delete-id]').on('click', function () {
      AdminCitiesPage.remove(Number($(this).data('delete-id')));
    });
  },

  // city === null: an empty form to add a city; otherwise the form filled with that city
  openModal(city) {
    $('#cityModalLabel').text(city ? 'Edit city' : 'Add city');
    $('#cityId').val(city ? city.id : '');
    $('#cityName').val(city ? city.name : '');
    $('#cityPostal').val(city ? city.postal_code : '');
    $('#cityRegion').val(city ? city.region : '');
    $('#cityError').addClass('d-none');
    bootstrap.Modal.getOrCreateInstance('#cityModal').show();
  },

  save(event) {
    event.preventDefault();
    const id = $('#cityId').val();
    const data = {
      name: $('#cityName').val().trim(),
      postal_code: $('#cityPostal').val().trim() || null,   // empty optional fields are saved as "no value"
      region: $('#cityRegion').val().trim() || null
    };
    const saved = function () {
      bootstrap.Modal.getInstance('#cityModal').hide();
      Utils.toast(id ? 'The city was saved.' : 'The city was added.');
      AdminCitiesPage.load();
    };
    const showError = message => $('#cityError').text(message).removeClass('d-none');

    if (id) {
      RestClient.put('cities/' + id, data, saved, showError);
    } else {
      RestClient.post('cities', data, saved, showError);
    }
  },

  remove(id) {
    const city = AdminCitiesPage.cities.find(c => c.id === id);
    if (!confirm(`Delete the city "${city.name}"?`)) return;
    // A city that still has apartments is refused (400): RestClient shows the backend's message
    RestClient.delete('cities/' + id, function () {
      Utils.toast('The city was deleted.', 'info');
      AdminCitiesPage.load();
    });
  }
};
