document.addEventListener('DOMContentLoaded', async () => {
  const formMessage = document.getElementById('formMessage');
  const query = new URLSearchParams(location.search);
  if (query.has('added')) {
    formMessage.hidden = false;
    formMessage.classList.remove('notice-error');
    formMessage.textContent = 'The pet and required vaccination and medical records have been saved.';
    const petId = Number(query.get('pet_id'));
    if (Number.isInteger(petId) && petId > 0) {
      const link = document.createElement('a');
      link.className = 'add-pet-success-link';
      link.href = `pet-details.php?pet_id=${encodeURIComponent(petId)}`;
      link.textContent = 'View the saved pet details';
      formMessage.append(document.createElement('br'), link);
    }
  } else if (query.has('error')) {
    formMessage.hidden = false;
    formMessage.textContent = 'We could not add the pet. Sign in with an assigned shelter staff account and check the details, then try again.';
  }
  try {
    const response = await fetch('backend/get_pets.php');
    const data = await response.json();
    document.getElementById('csrfToken').value = data.csrf_token || '';
  } catch {
    formMessage.hidden = false;
    formMessage.textContent = 'Could not connect to PetCare. Make sure Apache and MySQL are running.';
  }
});
