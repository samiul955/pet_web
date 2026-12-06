const params = new URLSearchParams(window.location.search);
const registrationNotice = document.getElementById('registrationNotice');

if (registrationNotice && params.get('registered') === '1') {
  registrationNotice.hidden = false;
}

if (registrationNotice && params.get('required') === '1') {
  registrationNotice.hidden = false;
  registrationNotice.textContent = 'Please sign in or create an account to continue.';
}
