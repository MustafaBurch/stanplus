// Apartments page (#apartments): the list with filters and sorting.
const ApartmentsPage = {
  init() {
    // The city filter is filled from the database
    RestClient.get('cities', function (cities) {
      cities.forEach(city => {
        $('#filterCity').append($('<option>').val(city.id).text(city.name));
      });
    });

    $('#filterForm').on('submit', function (event) {
      event.preventDefault();
      ApartmentsPage.load();
    });
    // The "reset" event comes before the browser clears the fields, so load a moment later
    $('#filterForm').on('reset', function () {
      setTimeout(ApartmentsPage.load);
    });
    $('#sortSelect').on('change', ApartmentsPage.load);

    ApartmentsPage.load();
  },

  // Sends only the filters that have a value, e.g. apartments?city_id=1&max_price=200000&sort=price_asc
  load() {
    const filters = {
      city_id: $('#filterCity').val(),
      min_price: $('#filterPriceMin').val(),
      max_price: $('#filterPriceMax').val(),
      rooms: $('#filterRooms').val(),
      status: $('#filterStatus').val(),
      sort: $('#sortSelect').val()
    };
    const query = new URLSearchParams();
    for (const [name, value] of Object.entries(filters)) {
      if (value) query.append(name, value);
    }
    RestClient.get('apartments?' + query.toString(), ApartmentsPage.render);
  },

  render(apartments) {
    $('#resultCount').text(apartments.length);
    $('#resultWord').text(apartments.length === 1 ? 'apartment' : 'apartments');

    if (apartments.length === 0) {
      $('#apartmentList').html('<div class="col-12"><div class="alert alert-light text-center mb-0">' +
        'No apartments match your filters.</div></div>');
      return;
    }
    $('#apartmentList').html(apartments.map(apartment => Utils.apartmentCard(apartment)).join(''));
  }
};
