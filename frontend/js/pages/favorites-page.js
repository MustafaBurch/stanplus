// Favorites page (#favorites): the apartments the user saved.
const FavoritesPage = {
  init() {
    FavoritesPage.load();
  },

  load() {
    RestClient.get('favorites?user_id=' + Auth.getUser().id, FavoritesPage.render);
  },

  // Each saved apartment: "id" is the apartment, "favorite_id" the favorite row to delete
  render(apartments) {
    if (apartments.length === 0) {
      $('#favoriteList').html(
        `<div class="col-12"><div class="card shadow-soft p-5 text-center">
           <p class="text-muted mb-3">You haven't saved any apartments yet.</p>
           <div><a href="#apartments" class="btn btn-primary">Browse apartments</a></div>
         </div></div>`);
      return;
    }

    const removeButton = apartment =>
      `<div class="card-footer bg-white border-0 pt-0 pb-3">
         <button type="button" class="btn btn-sm btn-outline-danger w-100" data-favorite-id="${Number(apartment.favorite_id)}">
           <i class="bi bi-heartbreak me-1"></i>Remove from favorites
         </button>
       </div>`;
    $('#favoriteList').html(apartments.map(a => Utils.apartmentCard(a, removeButton(a))).join(''));

    $('#favoriteList [data-favorite-id]').on('click', function () {
      $(this).prop('disabled', true);
      RestClient.delete('favorites/' + $(this).data('favorite-id'), function () {
        Utils.toast('Removed from your favorites.', 'info');
        FavoritesPage.load();
      });
    });
  }
};
