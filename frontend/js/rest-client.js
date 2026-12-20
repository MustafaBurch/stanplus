// The only place that talks to the backend (lecture 10: one RestClient for all AJAX calls).
// Every request sends and receives JSON and carries the token: "Authorization: Bearer <token>".
const RestClient = {
  get(url, onSuccess, onError) {
    this.request('GET', url, null, onSuccess, onError);
  },

  post(url, data, onSuccess, onError) {
    this.request('POST', url, data, onSuccess, onError);
  },

  put(url, data, onSuccess, onError) {
    this.request('PUT', url, data, onSuccess, onError);
  },

  delete(url, onSuccess, onError) {
    this.request('DELETE', url, null, onSuccess, onError);
  },

  // url is relative to the API, e.g. "apartments?city_id=1"
  request(method, url, data, onSuccess, onError) {
    $.ajax({
      url: Constants.API_BASE_URL + url,
      type: method,
      contentType: 'application/json',
      dataType: 'json',
      data: data ? JSON.stringify(data) : undefined,
      beforeSend: function (xhr) {
        const token = Auth.getToken();
        if (token) xhr.setRequestHeader('Authorization', 'Bearer ' + token);
      },
      success: function (response) {
        if (onSuccess) onSuccess(response);
      },
      error: function (xhr) {
        RestClient.handleError(xhr, url, onError);
      }
    });
  },

  // One reaction per status code. onError(message, status) is the page's own handler (optional).
  handleError(xhr, url, onError) {
    const message = (xhr.responseJSON && xhr.responseJSON.error) || 'Something went wrong. Please try again.';

    if (xhr.status === 401 && url !== 'auth/login') {
      // The token is missing, broken or expired: forget it and ask for a new login.
      // A page can send several requests at once; only the first 401 (token still there) shows the message.
      if (Auth.getToken()) {
        Utils.toast('Your session has expired. Please log in again.', 'warning');
      }
      Auth.logout();
      location.hash = '#login';
    } else if (xhr.status === 403) {
      Utils.toast('You do not have permission to do this.', 'danger');
    } else if (xhr.status === 0) {
      Utils.toast('Cannot reach the server. Is the backend running?', 'danger');
    } else if (onError) {
      onError(message, xhr.status);                 // 400, 404, 503, 500 and a wrong login
    } else {
      Utils.toast(message, 'danger');
    }
  }
};
