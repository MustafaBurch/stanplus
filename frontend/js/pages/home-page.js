// Home page (#home): the featured apartments and the number of cities.
const HomePage = {
  init() {
    RestClient.get('apartments/featured?limit=3', function (apartments) {
      const cards = apartments.map(apartment => Utils.apartmentCard(apartment)).join('');
      $('#featuredList').html(cards || '<p class="text-muted">No apartments are on sale right now.</p>');
    });

    RestClient.get('cities', function (cities) {
      $('#statCities').text(cities.length);
    });
  }
};
