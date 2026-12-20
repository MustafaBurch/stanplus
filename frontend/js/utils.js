// Small helpers shared by the pages.
const Utils = {
  // A short message in the bottom-right corner. type: success, danger, warning or info
  toast(message, type = 'success') {
    const $toast = $(
      `<div class="toast align-items-center text-bg-${type} border-0" role="alert" aria-live="assertive">
         <div class="d-flex">
           <div class="toast-body"></div>
           <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
         </div>
       </div>`);
    $toast.find('.toast-body').text(message);          // .text(): the message is never read as HTML
    $('#toastArea').append($toast);
    $toast.on('hidden.bs.toast', () => $toast.remove());
    new bootstrap.Toast($toast[0], { delay: 4000 }).show();
  },

  // Makes text safe to put into HTML: "<b>" is shown as "<b>", not as bold text.
  // Every value from the API goes through this (or jQuery .text()) before it reaches the page.
  escape(text) {
    return String(text ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  },

  // 189000 -> "189.000 KM"
  price(value) {
    return Number(value).toLocaleString('de-DE', { maximumFractionDigits: 0 }) + ' KM';
  },

  // "2026-10-10 12:30:00" -> "10.10.2026"
  date(text) {
    const [year, month, day] = String(text).slice(0, 10).split('-');
    return `${day}.${month}.${year}`;
  },

  // A coloured badge for an apartment status (available, reserved, sold)
  // or an inquiry status (new, answered, closed); the colours are in style.css.
  statusBadge(status) {
    const label = String(status).charAt(0).toUpperCase() + String(status).slice(1);
    return `<span class="badge badge-${Utils.escape(status)}">${Utils.escape(label)}</span>`;
  },

  // The apartment card used on the home, apartments and favorites pages.
  // footerHtml: extra buttons under the card (e.g. "Remove" on the favorites page).
  apartmentCard(apartment, footerHtml = '') {
    const a = apartment;
    const link = `#apartment?id=${Number(a.id)}`;
    // The photo lies over the grey placeholder; if the file is missing, the photo removes itself.
    const photo = a.primary_image
      ? `<img class="card-photo" src="${Utils.escape(a.primary_image)}" alt="" onerror="this.remove()">`
      : '';
    return `
      <div class="col-sm-6 col-lg-4">
        <div class="card apartment-card h-100">
          <div class="card-img-wrap">
            <a href="${link}"><div class="img-placeholder"><i class="bi bi-building"></i></div>${photo}</a>
            <span class="status-tag">${Utils.statusBadge(a.status)}</span>
            <span class="price-tag">${Utils.price(a.price)}</span>
          </div>
          <div class="card-body">
            <h5 class="card-title"><a href="${link}">${Utils.escape(a.title)}</a></h5>
            <p class="text-muted small mb-3"><i class="bi bi-geo-alt"></i> ${Utils.escape(a.address)}, ${Utils.escape(a.city_name)}</p>
            <div class="apartment-specs">
              <span><i class="bi bi-arrows-fullscreen"></i> ${Number(a.area_m2)} m²</span>
              <span><i class="bi bi-door-open"></i> ${Number(a.rooms)} ${a.rooms == 1 ? 'room' : 'rooms'}</span>
              ${a.floor !== null ? `<span><i class="bi bi-layers"></i> Floor ${Number(a.floor)}</span>` : ''}
            </div>
          </div>
          ${footerHtml}
        </div>
      </div>`;
  }
};
