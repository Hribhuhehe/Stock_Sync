/*
  StockSync - small helper for talking to the PHP API.

  Every page uses the same two calls:

      const products = await apiGet('products', { search:'mouse' });
      await apiPost('products', { action:'create', name:'...' });

  Both return the `data` part of the response, or throw an Error
  carrying the message the server sent so the page can show it.
*/

const API_BASE = document.querySelector('meta[name="api-base"]')
    ? document.querySelector('meta[name="api-base"]').content
    : '../api/';

async function apiRequest(resource, params, method){
    const url = API_BASE + resource + '.php';
    const options = {
        method: method,
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' }
    };

    let finalUrl = url;

    if(method === 'GET'){
        const query = new URLSearchParams(params || {}).toString();
        if(query) finalUrl = url + '?' + query;
    } else {
        options.body = JSON.stringify(params || {});
    }

    let response;
    try {
        response = await fetch(finalUrl, options);
    } catch(networkError){
        throw new Error('Could not reach the server. Is XAMPP running?');
    }

    let result;
    try {
        result = await response.json();
    } catch(parseError){
        throw new Error('The server sent an unexpected response.');
    }

    if(!result.success){
        // 401 means the session expired - send them back to login.
        if(response.status === 401){
            window.location.href = LOGIN_PAGE;
            return;
        }
        throw new Error(result.message || 'Something went wrong.');
    }

    return result.data;
}

function apiGet(resource, params){
    return apiRequest(resource, params, 'GET');
}

function apiPost(resource, params){
    return apiRequest(resource, params, 'POST');
}

/* Escapes text before it goes into innerHTML.
   Same helper the product and supplier pages already used. */
function escapeHtml(str){
    const div = document.createElement('div');
    div.textContent = str === null || str === undefined ? '' : str;
    return div.innerHTML;
}

/* Formats a number the way the pages display money: Rs 1,500 */
function formatMoney(value){
    return 'Rs ' + Number(value || 0).toLocaleString();
}

/* Shows a short message. Pages that have a #toast element use it,
   everything else falls back to alert() so nothing is ever silent. */
function showMessage(message, isError){
    const toast = document.getElementById('toast');
    const toastMsg = document.getElementById('toastMsg');

    if(toast && toastMsg){
        toastMsg.textContent = message;
        toast.classList.toggle('error', !!isError);
        toast.classList.add('show');
