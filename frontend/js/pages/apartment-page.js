// Apartment page (#apartment?id=3): details, photos, map, favorite button and inquiry form.
const ApartmentPage = {
  apartment: null,     // the apartment from GET /apartments/{id}
  favoriteId: null,    // the favorite row's id when the logged-in user has saved this apartment

  init(params) {
    const id = Number(params.get('id'));
    RestClient.get('apartments/' + id, function (apartment) {
      ApartmentPage.apartment = apartment;
      ApartmentPage.render(apartment);
      ApartmentPage.loadImages(apartment.id);
      ApartmentPage.showMap(apartment);
      ApartmentPage.setupFavorite();
      ApartmentPage.setupInquiry();
    }, function (message) {
      Utils.toast(message, 'danger');               // e.g. "Apartment not found."
      location.hash = '#apartments';
    });
  },

  render(a) {
    $('#aptCrumb, #aptTitle').text(a.title);
    $('#aptStatus, #specStatus').html(Utils.statusBadge(a.status));
    $('#aptAddress').text(a.address + ', ' + a.city_name);
    $('#aptPrice').text(Utils.price(a.price));
    $('#aptPricePerM2').text(Utils.price(a.price / a.area_m2) + '/m²');
    $('#aptDescription').text(a.description || 'No description yet.');
    $('#specCity').text(a.city_name);
    $('#specArea').text(Number(a.area_m2) + ' m²');
    $('#specRooms').text(a.rooms);
    $('#specFloor').text(a.floor ?? '–');
    $('#specYear').text(a.year_built ?? '–');
  },

  // One slide and one thumbnail per image; a photo whose file is missing leaves the placeholder visible
  loadImages(apartmentId) {
    RestClient.get('apartment-images?apartment_id=' + apartmentId, function (images) {
      if (images.length === 0) return;             // keep the placeholder slide from the HTML

      const photo = image => `<div class="img-placeholder wide"><i class="bi bi-image"></i></div>` +
        `<img class="cover-photo" src="${Utils.escape(image.image_url)}" alt="" onerror="this.remove()">`;

      $('#galleryInner').html(images.map((image, i) =>
        `<div class="carousel-item ${i === 0 ? 'active' : ''}">${photo(image)}</div>`).join(''));
      $('#galleryThumbs').html(images.map((image, i) =>
        `<div class="col-3"><div class="gallery-thumb" data-bs-target="#apartmentGallery" data-bs-slide-to="${i}">` +
        `${photo(image)}</div></div>`).join(''));
    });
  },

  // Leaflet map with OpenStreetMap tiles and a marker on the apartment
  showMap(a) {
    if (a.latitude === null || a.longitude === null) {
      $('#mapMissing').removeClass('d-none');
      return;
    }
    $('#map').removeClass('d-none');               // visible first, so Leaflet can measure it
    const position = [Number(a.latitude), Number(a.longitude)];
    const map = L.map('map').setView(position, 16);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);
    L.marker(position).addTo(map).bindPopup(Utils.escape(a.address + ', ' + a.city_name));
  },

  // Guests get a link to the login page; logged-in users can save or remove the apartment
  setupFavorite() {
    const user = Auth.getUser();
    if (!user) {
      $('#favoriteLogin').removeClass('d-none');
      return;
    }
    $('#favoriteButton').removeClass('d-none').on('click', ApartmentPage.toggleFavorite);

    // Saved already? In the user's saved apartments "id" is the apartment, "favorite_id" the row to delete
    RestClient.get('favorites?user_id=' + user.id, function (saved) {
      const row = saved.find(item => item.id === ApartmentPage.apartment.id);
      ApartmentPage.showFavorite(row ? row.favorite_id : null);
    });
  },

  showFavorite(favoriteId) {
    ApartmentPage.favoriteId = favoriteId;
    const saved = favoriteId !== null;
    $('#favoriteButton').prop('disabled', false)
      .toggleClass('btn-primary', saved)
      .toggleClass('btn-outline-primary', !saved);
    $('#favoriteButton i').attr('class', saved ? 'bi bi-heart-fill me-2' : 'bi bi-heart me-2');
    $('#favoriteButton span').text(saved ? 'Saved to favorites' : 'Save to favorites');
  },

  toggleFavorite() {
    $('#favoriteButton').prop('disabled', true);   // no second click while the request runs
    const showError = function (message) {
      Utils.toast(message, 'danger');
      ApartmentPage.showFavorite(ApartmentPage.favoriteId);
    };

    if (ApartmentPage.favoriteId === null) {
      RestClient.post('favorites', { apartment_id: ApartmentPage.apartment.id }, function (favorite) {
        ApartmentPage.showFavorite(favorite.id);
        Utils.toast('Saved to your favorites.');
      }, showError);
    } else {
      RestClient.delete('favorites/' + ApartmentPage.favoriteId, function () {
        ApartmentPage.showFavorite(null);
        Utils.toast('Removed from your favorites.', 'info');
      }, showError);
    }
  },

  // A sold apartment takes no inquiries; guests are asked to log in; users write only the message
  setupInquiry() {
    const user = Auth.getUser();
    if (ApartmentPage.apartment.status === 'sold') {
      $('#inquirySold').removeClass('d-none');
      return;
    }
    if (!user) {
      $('#inquiryGuest').removeClass('d-none');
      return;
    }
    $('#inquiryFrom').text(user.first_name + ' ' + user.last_name);
    $('#inquiryForm').removeClass('d-none').on('submit', function (event) {
      event.preventDefault();
      const data = {
        apartment_id: ApartmentPage.apartment.id,
        message: $('#inquiryMessage').val().trim()
      };
      // The sender is not sent: the backend takes it from the token
      RestClient.post('inquiries', data, function () {
        $('#inquiryForm')[0].reset();
        Utils.toast('Your inquiry was sent. You can follow it under My inquiries.');
      });
    });
  }
};
