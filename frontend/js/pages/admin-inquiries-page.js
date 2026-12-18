// Admin inquiries (#admin-inquiries): all customers' inquiries, the reply form and deleting.
const AdminInquiriesPage = {
  inquiries: [],    // the list from the last load
  replyId: null,    // the inquiry open in the reply modal

  init() {
    AdminInquiriesPage.load();
    $('#statusFilter').on('change', AdminInquiriesPage.render);
    $('#replyForm').on('submit', AdminInquiriesPage.saveReply);
  },

  load() {
    RestClient.get('inquiries', function (inquiries) {
      AdminInquiriesPage.inquiries = inquiries;
      AdminInquiriesPage.render();
    });
  },

  // The status filter works in the browser on the loaded list
  render() {
    const status = $('#statusFilter').val();
    const shown = AdminInquiriesPage.inquiries.filter(i => status === '' || i.status === status);

    if (shown.length === 0) {
      $('#inquiryList').html('<tr><td colspan="7" class="text-center text-muted py-4">No inquiries.</td></tr>');
      return;
    }
    $('#inquiryList').html(shown.map(AdminInquiriesPage.row).join(''));

    $('#inquiryList [data-reply-id]').on('click', function () {
      AdminInquiriesPage.openReply(Number($(this).data('reply-id')));
    });
    $('#inquiryList [data-delete-id]').on('click', function () {
      AdminInquiriesPage.remove(Number($(this).data('delete-id')));
    });
  },

  // Customers wrote these texts, so every value goes through Utils.escape(): HTML is shown, never run
  row(inquiry) {
    const id = Number(inquiry.id);
    const button = inquiry.status === 'new'
      ? `<button type="button" class="btn btn-sm btn-primary" data-reply-id="${id}"><i class="bi bi-reply me-1"></i>Reply</button>`
      : `<button type="button" class="btn btn-sm btn-outline-primary" data-reply-id="${id}"><i class="bi bi-eye me-1"></i>View</button>`;
    return `
      <tr>
        <td>${id}</td>
        <td class="text-nowrap">${Utils.escape(inquiry.user_name)}<div class="small text-muted">${Utils.escape(inquiry.user_email)}</div></td>
        <td class="text-nowrap"><a href="#apartment?id=${Number(inquiry.apartment_id)}">${Utils.escape(inquiry.apartment_title)}</a></td>
        <td class="td-wide">${Utils.escape(inquiry.message)}</td>
        <td>${Utils.date(inquiry.created_at)}</td>
        <td>${Utils.statusBadge(inquiry.status)}</td>
        <td class="text-end text-nowrap">
          ${button}
          <button type="button" class="btn btn-sm btn-outline-danger" data-delete-id="${id}" title="Delete"><i class="bi bi-trash"></i></button>
        </td>
      </tr>`;
  },

  openReply(id) {
    const inquiry = AdminInquiriesPage.inquiries.find(i => i.id === id);
    AdminInquiriesPage.replyId = id;
    $('#replyFrom').text(inquiry.user_name + ' (' + inquiry.user_email + ')');
    $('#replyApartment').text(inquiry.apartment_title + ', ' + inquiry.city_name);
    $('#replyDate').text(Utils.date(inquiry.created_at));
    $('#replyMessage').text(inquiry.message);                 // .text(): shown as text, never as HTML
    $('#replyText').val(inquiry.admin_reply || '');
    $('#replyStatus').val(inquiry.status === 'closed' ? 'closed' : 'answered');
    $('#replyError').addClass('d-none');
    bootstrap.Modal.getOrCreateInstance('#replyModal').show();
  },

  saveReply(event) {
    event.preventDefault();
    const data = {
      admin_reply: $('#replyText').val().trim(),
      status: $('#replyStatus').val()
    };
    RestClient.put('inquiries/' + AdminInquiriesPage.replyId + '/reply', data, function () {
      bootstrap.Modal.getInstance('#replyModal').hide();
      Utils.toast('The reply was saved.');
      AdminInquiriesPage.load();
    }, function (message) {
      $('#replyError').text(message).removeClass('d-none');
    });
  },

  remove(id) {
    const inquiry = AdminInquiriesPage.inquiries.find(i => i.id === id);
    if (!confirm(`Delete the inquiry from ${inquiry.user_name}?`)) return;
    RestClient.delete('inquiries/' + id, function () {
      Utils.toast('The inquiry was deleted.', 'info');
      AdminInquiriesPage.load();
    });
  }
};
