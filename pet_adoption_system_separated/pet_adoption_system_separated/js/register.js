document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('registrationForm');
  if (!form) return;
  const shelterFields = document.getElementById('shelterFields');
  const submit = document.getElementById('registrationSubmit');
  const error = document.getElementById('registrationError');
  const overline = document.getElementById('registrationOverline');
  const subtitle = document.getElementById('registrationSubtitle');
  const footnote = document.getElementById('registrationFootnote');
  const errorMessages = {
    invalid: 'Please complete all required fields. Passwords must be at least 8 characters.',
    duplicate: 'That email is already registered. Please sign in or use a different email.',
    failed: 'We could not create your account. Check that Apache, MySQL, and the PetCare database are running, then try again.'
  };
  const errorCode = new URLSearchParams(location.search).get('error');
  if (errorMessages[errorCode]) {
    error.hidden = false;
    error.textContent = errorMessages[errorCode];
  }

  function updateAccountType() {
    const isShelter = form.querySelector('input[name="account_type"]:checked')?.value === 'shelter';
    shelterFields.hidden = !isShelter;
    shelterFields.querySelectorAll('input').forEach(input => {
      input.required = isShelter;
      input.disabled = !isShelter;
    });
    form.querySelectorAll('.account-type-card').forEach(card => {
      card.classList.toggle('selected', card.querySelector('input').checked);
    });
    submit.innerHTML = isShelter
      ? 'Create shelter account <span aria-hidden="true">→</span>'
      : 'Create adopter account <span aria-hidden="true">→</span>';
    overline.textContent = isShelter ? 'SHELTER REGISTRATION' : 'ADOPTER REGISTRATION';
    subtitle.textContent = isShelter
      ? 'Create your shelter profile and staff login in one step.'
      : 'Use your contact details to create your adopter account.';
    footnote.textContent = isShelter
      ? 'Your staff login will be linked to the shelter you create.'
      : 'Your account is for adopting available pets.';
  }

  form.querySelectorAll('input[name="account_type"]').forEach(input => input.addEventListener('change', updateAccountType));
  updateAccountType();
});
