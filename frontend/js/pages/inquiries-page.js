// My inquiries page (#inquiries): the user's questions and the company's answers.
const InquiriesPage = {
  inquiries: [],    // the list from the last load
  editId: null,     // the inquiry open in the edit modal

  init() {
    InquiriesPage.load();
    $('#editInquiryForm').on('submit', InquiriesPage.saveEdit);
  },

  load() {
    RestClient.get('inquiries?user_id=' + Auth.getUser().id, InquiriesPage.render);
  },

  render(inquiries) {
    InquiriesPage.inquiries = inquiries;
    $('#inquiryEmpty').toggleClass('d-none', inquiries.length > 0);
    $('#inquiryTable').toggleClass('d-none', inquiries.length === 0);
    $('#inquiryList').html(inquiries.map(InquiriesPage.row).join(''));

    $('#inquiryList [data-edit-id]').on('click', function () {
      InquiriesPage.openEdit(Number($(this).data('edit-id')));
    });
    $('#inquiryList [data-delete-id]').on('click', function () {
      InquiriesPage.remove(Number($(this).data('delete-id')));
    });
  },

  row(inquiry) {
    const reply = inquiry.admin_reply
      ? `<td class="td-wide small text-prewrap">${Utils.escape(inquiry.admin_reply)}</td>`
      : '<td class="td-wide text-muted small">Waiting for reply</td>';

    // Only a new inquiry (not answered yet) can be changed or deleted
    const actions = inquiry.status === 'new'
      ? `<button type="button" class="btn btn-sm btn-outline-primary" data-edit-id="${Number(inquiry.id)}" title="Edit"><i class="bi bi-pencil"></i></button>
         <button type="button" class="btn btn-sm btn-outline-danger" data-delete-id="${Number(inquiry.id)}" title="Delete"><i class="bi bi-trash"></i></button>`
      : '';

    return `
      <tr>
        <td><a href="#apartment?id=${Number(inquiry.apartment_id)}">${Utils.escape(inquiry.apartment_title)}</a>
          <div class="small text-muted">${Utils.escape(inquiry.city_name)}</div></td>
        <td class="text-nowrap">${Utils.date(inquiry.created_at)}</td>
        <td class="td-wide text-prewrap">${Utils.escape(inquiry.message)}</td>
        <td>${Utils.statusBadge(inquiry.status)}</td>
        ${reply}
        <td class="text-nowrap">${actions}</td>
      </tr>`;
  },

  openEdit(id) {
    const inquiry = InquiriesPage.inquiries.find(i => i.id === id);
    InquiriesPage.editId = id;
    $('#editMessage').val(inquiry.message);
    $('#editInquiryError').addClass('d-none');
    bootstrap.Modal.getOrCreateInstance('#editInquiryModal').show();
  },

  saveEdit(event) {
    event.preventDefault();
    const data = { message: $('#editMessage').val().trim() };
    RestClient.put('inquiries/' + InquiriesPage.editId, data, function () {
      bootstrap.Modal.getInstance('#editInquiryModal').hide();
      Utils.toast('Your inquiry was changed.');
      InquiriesPage.load();
    }, function (message) {
      $('#editInquiryError').text(message).removeClass('d-none');
    });
  },

  remove(id) {
    if (!confirm('Delete this inquiry?')) return;
    RestClient.delete('inquiries/' + id, function () {
      Utils.toast('Your inquiry was deleted.', 'info');
      InquiriesPage.load();
    });
  }
};
