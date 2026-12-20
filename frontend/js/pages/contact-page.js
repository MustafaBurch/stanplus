// Contact page (#contact): a Leaflet map with all sales offices.
// The offices are fixed company data, not API data, so they are listed here and need no request.
const ContactPage = {
  // Coordinates of the office addresses (looked up once with the app's /geocode, i.e. Nominatim)
  offices: [
    { city: 'Sarajevo – head office', address: 'Zmaja od Bosne 12, 71000 Sarajevo', phone: '+387 33 123 456', lat: 43.8549, lng: 18.3937 },
    { city: 'Mostar', address: 'Bulevar 20, 88000 Mostar', phone: '+387 36 234 567', lat: 43.3438, lng: 17.8078 },
    { city: 'Tuzla', address: 'Maršala Tita 31, 75000 Tuzla', phone: '+387 35 345 678', lat: 44.5384, lng: 18.6734 },
    { city: 'Banja Luka', address: 'Kralja Petra I 70, 78000 Banja Luka', phone: '+387 51 456 789', lat: 44.7722, lng: 17.1910 },
    { city: 'Zenica', address: 'Masarykova 15, 72000 Zenica', phone: '+387 32 567 890', lat: 44.2021, lng: 17.9066 }
  ],

  init() {
    // scrollWheelZoom off: the mouse wheel scrolls the page instead of zooming the map
    const map = L.map('officeMap', { scrollWheelZoom: false });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // One marker per office; a click shows its address and phone number
    const points = this.offices.map(office => {
      L.marker([office.lat, office.lng]).addTo(map)
        .bindPopup(`<strong>${office.city}</strong><br>${office.address}<br>${office.phone}`);
      return [office.lat, office.lng];
    });
    // Zoom so that every office is visible; more room at the top, because a marker's pin stands above its point
    map.fitBounds(points, { paddingTopLeft: [20, 50], paddingBottomRight: [20, 20] });
  }
};
