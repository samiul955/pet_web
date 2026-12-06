document.addEventListener('DOMContentLoaded', () => {
  const errorBox = document.getElementById('shelterRegistrationError');
  const errors = {
    invalid: 'Please complete every required shelter field. New logins need a password with at least 8 characters.',
    duplicate: 'That email already has an account. Sign in first to connect this shelter to it, or use a different email.',
    already_linked: 'This login is already connected to a shelter. Open Shelter intake from the navigation.',
    account_required: 'Sign in with an active adopter or administrator account before connecting a shelter.',
    failed: 'We could not create the shelter account. Check that Apache, MySQL, and the PetCare database are running, then try again.'
  };
  const code = new URLSearchParams(location.search).get('error');
  if (errorBox && errors[code]) {
    errorBox.hidden = false;
    errorBox.textContent = errors[code];
  }

  const form = document.querySelector('.shelter-register-form');
  const accountInfo = document.getElementById('existingAccountInfo');
  const accountMode = document.getElementById('existingAccountMode');
  const csrfInput = document.getElementById('shelterRegistrationCsrf');
  if (!form) return;

  fetch('backend/auth_status.php', { credentials: 'same-origin', cache: 'no-store' })
    .then(response => response.ok ? response.json() : Promise.reject(new Error('Session status unavailable')))
    .then(auth => {
      if (!auth.authenticated) return;
      accountMode.value = '1';
      csrfInput.value = auth.csrf_token || '';
      const name = document.getElementById('staffName');
      const email = document.getElementById('staffEmail');
      const phone = document.getElementById('staffPhone');
      const password = document.getElementById('staffPassword');
      name.value = auth.name || '';
      email.value = auth.email || '';
      phone.value = auth.phone || '';
      [name, email, phone].forEach(input => { input.readOnly = true; });
      password.required = false;
      password.disabled = true;
      document.querySelector('label[for="staffPassword"]').hidden = true;
      password.hidden = true;
      const submit = form.querySelector('button[type="submit"]');
      submit.innerHTML = 'Create shelter profile <span aria-hidden="true">→</span>';
      accountInfo.hidden = false;
      accountInfo.textContent = auth.has_shelter
        ? `Signed in as ${auth.name || auth.email}. This account is already connected to a shelter.`
        : `Signed in as ${auth.name || auth.email}. The shelter you create will be connected to this account; your existing adopter details will be kept.`;
      if (auth.has_shelter) {
        submit.disabled = true;
        submit.textContent = 'Shelter already connected';
      }
    })
    .catch(error => console.error('Could not check PetCare account status:', error));
});
