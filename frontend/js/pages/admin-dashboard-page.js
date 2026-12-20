// Admin dashboard (#admin-dashboard): the numbers are counted from four lists.
const AdminDashboardPage = {
  init() {
    RestClient.get('apartments', function (apartments) {
      const count = status => apartments.filter(a => a.status === status).length;
      $('#statApartments').text(apartments.length);
      $('#statAvailableSold').text(count('available') + ' / ' + count('sold'));
    });

    RestClient.get('inquiries', function (inquiries) {
      $('#statNewInquiries').text(inquiries.filter(i => i.status === 'new').length);
      // The list comes newest first, so the first five are the latest
      const rows = inquiries.slice(0, 5).map(i => `
        <tr>
          <td class="text-nowrap">${Utils.escape(i.user_name)}</td>
          <td class="text-nowrap"><a href="#apartment?id=${Number(i.apartment_id)}">${Utils.escape(i.apartment_title)}</a></td>
          <td>${Utils.date(i.created_at)}</td>
          <td>${Utils.statusBadge(i.status)}</td>
        </tr>`).join('');
      $('#latestInquiries').html(rows || '<tr><td colspan="4" class="text-center text-muted">No inquiries yet.</td></tr>');
    });

    RestClient.get('users', function (users) {
      $('#statUsers').text(users.length);
    });

    RestClient.get('cities', function (cities) {
      $('#cityCounts').html(cities.map(city => `
        <li class="list-group-item d-flex justify-content-between">
          ${Utils.escape(city.name)} <span class="badge bg-navy rounded-pill">${Number(city.apartment_count)}</span>
        </li>`).join(''));
    });
  }
};
