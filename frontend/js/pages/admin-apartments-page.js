// Admin apartments (#admin-apartments): list, add, edit and delete apartments,
// "Find on map" (OpenStreetMap Nominatim through GET /geocode) and the images of an apartment.
const AdminApartmentsPage = {
  apartments: [],          // the list from the last load
  geoMap: null,            // the small Leaflet map in the form, made on the first "Find on map"
  geoMarker: null,
  imagesApartment: null,   // the apartment whose images modal is open

  init() {
    // The view (and the map's <div>) is new on every visit, so the old map can't be reused
    AdminApartmentsPage.geoMap = null;
    AdminApartmentsPage.load();

    RestClient.get('cities', function (cities) {
      cities.forEach(city => {
        $('#formCity').append($('<option>').val(city.id).text(city.name));
      });
    });

    $('#apartmentSearch').on('input', AdminApartmentsPage.render);
    $('#addApartmentButton').on('click', () => AdminApartmentsPage.openModal(null));
    $('#apartmentForm').on('submit', AdminApartmentsPage.save);
    $('#findOnMapButton').on('click', AdminApartmentsPage.findOnMap);
    $('#imageForm').on('submit', AdminApartmentsPage.addImage);
  },

  load() {
    RestClient.get('apartments', function (apartments) {
      AdminApartmentsPage.apartments = apartments;
      AdminApartmentsPage.render();
    });
  },

  // The search works in the browser on the loaded list: title, city or address
  render() {
    const search = $('#apartmentSearch').val().trim().toLowerCase();
    const shown = AdminApartmentsPage.apartments.filter(a =>
      (a.title + ' ' + a.city_name + ' ' + a.address).toLowerCase().includes(search));

    if (shown.length === 0) {
      $('#apartmentList').html('<tr><td colspan="9" class="text-center text-muted py-4">No apartments match your search.</td></tr>');
      return;
    }
    $('#apartmentList').html(shown.map(AdminApartmentsPage.row).join(''));

    $('#apartmentList [data-edit-id]').on('click', function () {
      AdminApartmentsPage.openModal(AdminApartmentsPage.apartments.find(a => a.id === Number($(this).data('edit-id'))));
    });
    $('#apartmentList [data-images-id]').on('click', function () {
      AdminApartmentsPage.openImages(AdminApartmentsPage.apartments.find(a => a.id === Number($(this).data('images-id'))));
    });
    $('#apartmentList [data-delete-id]').on('click', function () {
      AdminApartmentsPage.remove(Number($(this).data('delete-id')));
    });
  },

  row(a) {
    const id = Number(a.id);
    const located = a.latitude !== null
      ? '<i class="bi bi-geo-alt-fill text-success" title="Location found"></i>'
      : '<i class="bi bi-geo-alt text-muted" title="No location"></i>';
    return `
      <tr>
        <td>${id}</td>
        <td class="text-nowrap"><a href="#apartment?id=${id}">${Utils.escape(a.title)}</a></td>
        <td>${Utils.escape(a.city_name)}</td>
        <td class="text-nowrap">${Utils.price(a.price)}</td>
        <td class="text-nowrap">${Number(a.area_m2)} m²</td>
        <td>${Number(a.rooms)}</td>
        <td>${Utils.statusBadge(a.status)}</td>
        <td>${located}</td>
        <td class="text-end text-nowrap">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-images-id="${id}" title="Images"><i class="bi bi-images"></i></button>
          <button type="button" class="btn btn-sm btn-outline-primary" data-edit-id="${id}" title="Edit"><i class="bi bi-pencil"></i></button>
          <button type="button" class="btn btn-sm btn-outline-danger" data-delete-id="${id}" title="Delete"><i class="bi bi-trash"></i></button>
        </td>
      </tr>`;
  },

  // a === null: an empty form to add an apartment; otherwise the form filled with that apartment
  openModal(a) {
    $('#apartmentModalLabel').text(a ? 'Edit apartment' : 'Add apartment');
    $('#formId').val(a ? a.id : '');
    $('#formTitle').val(a ? a.title : '');
    $('#formCity').val(a ? a.city_id : '');
    $('#formAddress').val(a ? a.address : '');
    $('#formPrice').val(a ? Number(a.price) : '');
    $('#formArea').val(a ? Number(a.area_m2) : '');
    $('#formRooms').val(a ? a.rooms : '');
    $('#formFloor').val(a ? a.floor : '');
    $('#formYear').val(a ? a.year_built : '');
    $('#formStatus').val(a ? a.status : 'available');
    $('#formDescription').val(a ? a.description : '');
    $('#apartmentError').addClass('d-none');
    $('#geoResult').text('');
    $('#geoMap').addClass('d-none');
    bootstrap.Modal.getOrCreateInstance('#apartmentModal').show();
  },

  save(event) {
    event.preventDefault();
    const id = $('#formId').val();
    const optionalNumber = selector => $(selector).val() === '' ? null : Number($(selector).val());
    const data = {
      title: $('#formTitle').val().trim(),
      city_id: Number($('#formCity').val()),
      address: $('#formAddress').val().trim(),
      price: Number($('#formPrice').val()),
      area_m2: Number($('#formArea').val()),
      rooms: Number($('#formRooms').val()),
      status: $('#formStatus').val(),
      // An empty optional field is sent as null ("no value"), so it can also be cleared when editing
      floor: optionalNumber('#formFloor'),
      year_built: optionalNumber('#formYear'),
      description: $('#formDescription').val().trim() || null
    };
    // The coordinates are not sent: the server finds them from the address (this can take a few seconds)
    $('#apartmentSaveButton').prop('disabled', true).text('Saving…');
    const done = function () {
      $('#apartmentSaveButton').prop('disabled', false).text('Save apartment');
    };
    const saved = function () {
      done();
      bootstrap.Modal.getInstance('#apartmentModal').hide();
      Utils.toast(id ? 'The apartment was saved.' : 'The apartment was added.');
      AdminApartmentsPage.load();
    };
    const showError = function (message) {
      done();
      $('#apartmentError').text(message).removeClass('d-none');
    };

    if (id) {
      RestClient.put('apartments/' + id, data, saved, showError);
    } else {
      RestClient.post('apartments', data, saved, showError);
    }
  },

  remove(id) {
    const apartment = AdminApartmentsPage.apartments.find(a => a.id === id);
    if (!confirm(`Delete "${apartment.title}"? Its images, inquiries and favorites are deleted too.`)) return;
    RestClient.delete('apartments/' + id, function () {
      Utils.toast('The apartment was deleted.', 'info');
      AdminApartmentsPage.load();
    });
  },

  // ----- "Find on map": the backend asks OpenStreetMap Nominatim where the address is -----

  findOnMap() {
    const address = $('#formAddress').val().trim();
    const cityId = $('#formCity').val();
    if (!address || !cityId) {
      $('#geoResult').text('Enter the address and choose the city first.');
      return;
    }
    $('#geoResult').text('Searching…');
    const query = new URLSearchParams({ address: address, city_id: cityId });
    RestClient.get('geocode?' + query.toString(), function (location) {
      $('#geoResult').text(location.display_name);
      AdminApartmentsPage.showGeoMap([Number(location.latitude), Number(location.longitude)]);
    }, function (message, status) {
      // 404: Nominatim knows no such address; 503: Nominatim is slow or down. Saving still works.
      $('#geoMap').addClass('d-none');
      $('#geoResult').text(status === 404 ? 'No location found for this address.' : message);
    });
  },

  showGeoMap(position) {
    $('#geoMap').removeClass('d-none');
    if (AdminApartmentsPage.geoMap === null) {
      AdminApartmentsPage.geoMap = L.map('geoMap');
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
      }).addTo(AdminApartmentsPage.geoMap);
      AdminApartmentsPage.geoMarker = L.marker(position).addTo(AdminApartmentsPage.geoMap);
    }
    AdminApartmentsPage.geoMap.invalidateSize();   // the <div> was hidden: let Leaflet measure it again
    AdminApartmentsPage.geoMap.setView(position, 16);
    AdminApartmentsPage.geoMarker.setLatLng(position);
  },

  // ----- Images of one apartment -----

  openImages(apartment) {
    AdminApartmentsPage.imagesApartment = apartment;
    $('#imagesTitle').text(apartment.title);
    $('#imageUrl').val('');
    $('#imageError').addClass('d-none');
    $('#imageList').html('');
    AdminApartmentsPage.loadImages();
    bootstrap.Modal.getOrCreateInstance('#imagesModal').show();
  },

  loadImages() {
    RestClient.get('apartment-images?apartment_id=' + AdminApartmentsPage.imagesApartment.id, AdminApartmentsPage.renderImages);
  },

  renderImages(images) {
    $('#imageEmpty').toggleClass('d-none', images.length > 0);
    $('#imageList').html(images.map(image => `
      <li class="list-group-item d-flex align-items-center gap-3">
        <div class="image-thumb">
          <div class="img-placeholder"><i class="bi bi-image"></i></div>
          <img class="cover-photo" src="${Utils.escape(image.image_url)}" alt="" onerror="this.remove()">
        </div>
        <span class="small text-break flex-grow-1">${Utils.escape(image.image_url)}</span>
        ${image.is_primary
          ? '<span class="badge bg-gold">Main</span>'
          : `<button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-primary-id="${Number(image.id)}">Set as main</button>`}
        <button type="button" class="btn btn-sm btn-outline-danger" data-delete-image-id="${Number(image.id)}" title="Delete"><i class="bi bi-trash"></i></button>
      </li>`).join(''));

    $('#imageList [data-primary-id]').on('click', function () {
      RestClient.put('apartment-images/' + $(this).data('primary-id') + '/primary', null, function () {
        AdminApartmentsPage.loadImages();
        AdminApartmentsPage.load();             // the list's main image changed
      });
    });
    $('#imageList [data-delete-image-id]').on('click', function () {
      if (!confirm('Delete this image?')) return;
      RestClient.delete('apartment-images/' + $(this).data('delete-image-id'), function () {
        AdminApartmentsPage.loadImages();
        AdminApartmentsPage.load();
      });
    });
  },

  addImage(event) {
    event.preventDefault();
    $('#imageError').addClass('d-none');
    const data = {
      apartment_id: AdminApartmentsPage.imagesApartment.id,
      image_url: $('#imageUrl').val().trim()
    };
    RestClient.post('apartment-images', data, function () {
      $('#imageUrl').val('');
      AdminApartmentsPage.loadImages();
      AdminApartmentsPage.load();
    }, function (message) {
      $('#imageError').text(message).removeClass('d-none');   // e.g. not a .jpg/.png/.webp address
    });
  }
};
