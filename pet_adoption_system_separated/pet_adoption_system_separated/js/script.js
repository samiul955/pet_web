let allPets = [];
let selectedSpecies = 'all';
let petsLoadError = false;
let adoptionCsrfToken = '';

function getPageSpecies() {
  const species = new URLSearchParams(window.location.search).get('species');
  return ['Dog', 'Cat'].find(option => option.toLowerCase() === species?.toLowerCase()) || 'all';
}

function petValue(value, fallback = 'Not provided') {
  return value === null || value === undefined || value === '' ? fallback : String(value);
}

function createPetCard(pet) {
  const card = document.createElement('article');
  card.className = 'pet-card';

  const species = petValue(pet.species, 'Pet');
  const nameText = petValue(pet.name, 'A new friend');
  const speciesKey = species.toLowerCase();
  const sampleImages = {
    'max|dog|labrador': 'assets/pets/max-labrador.jpg', 'bella|dog|golden retriever': 'assets/pets/bella-golden-retriever.jpg',
    'coco|dog|beagle': 'assets/pets/coco-beagle.jpg', 'rocky|dog|german shepherd': 'assets/pets/rocky-german-shepherd.jpg',
    'luna|cat|persian': 'assets/pets/luna-persian.jpg', 'milo|cat|domestic shorthair': 'assets/pets/milo-domestic-shorthair.jpg',
    'nala|cat|siamese': 'assets/pets/nala-siamese.jpg', 'oliver|cat|british shorthair': 'assets/pets/oliver-british-shorthair.jpg'
  };
  const breedKey = petValue(pet.breed, '').toLowerCase();
  const imagePath = sampleImages[`${nameText.toLowerCase()}|${speciesKey}|${breedKey}`];

  const imageFrame = document.createElement('div');
  imageFrame.className = 'pet-card-image';
  if (imagePath) {
    const image = document.createElement('img');
    image.src = imagePath;
    image.alt = `${nameText}, an adoptable ${species.toLowerCase()}`;
    image.loading = 'lazy';
    image.decoding = 'async';
    image.addEventListener('error', () => {
      const fallback = document.createElement('span');
      fallback.className = 'pet-image-fallback';
      fallback.setAttribute('aria-hidden', 'true');
      fallback.textContent = String.fromCodePoint(speciesKey === 'dog' ? 0x1F436 : speciesKey === 'cat' ? 0x1F431 : 0x1F43E);
      imageFrame.replaceChildren(fallback);
    }, { once: true });
    imageFrame.append(image);
  } else {
    const fallback = document.createElement('span');
    fallback.className = 'pet-image-fallback';
    fallback.setAttribute('aria-hidden', 'true');
    fallback.textContent = String.fromCodePoint(speciesKey === 'dog' ? 0x1F436 : speciesKey === 'cat' ? 0x1F431 : 0x1F43E);
    imageFrame.append(fallback);
  }

  const badges = document.createElement('div');
  badges.className = 'pet-badges';
  const speciesBadge = document.createElement('span');
  speciesBadge.className = 'pet-badge pet-type';
  speciesBadge.textContent = species;
  badges.append(speciesBadge);

  const details = document.createElement('div');
  details.className = 'pet-card-details';
  const name = document.createElement('h3');
  name.textContent = nameText;
  const breed = document.createElement('p');
  breed.className = 'pet-breed';
  const age = pet.age === null || pet.age === '' ? NaN : Number(pet.age);
  const ageText = Number.isFinite(age) ? age === 0 ? 'Under 1 year' : `${age} ${age === 1 ? 'year' : 'years'} old` : 'Age not listed';
  breed.textContent = `${petValue(pet.breed, species)} · ${ageText}`;

  const meta = document.createElement('p');
  meta.className = 'pet-shelter';
  meta.textContent = `At ${petValue(pet.shelter_name, 'our shelter')}`;

  const extra = document.createElement('p');
  extra.className = 'pet-shelter';
  const traits = [
    pet.gender && pet.gender !== 'Unknown' ? pet.gender : '',
    pet.size ? `${pet.size} size` : '',
    pet.activity_level ? `${pet.activity_level} activity` : '',
    pet.behavior,
    pet.special_needs && pet.special_needs.toLowerCase() !== 'none' ? `Special needs: ${pet.special_needs}` : ''
  ].filter(Boolean);
  extra.textContent = traits.join(' · ');

  const footer = document.createElement('div');
  footer.className = 'pet-card-footer';
  const status = document.createElement('span');
  status.className = 'pet-status';
  status.textContent = petValue(pet.status, 'Available');
  const historyLink = document.createElement('a');
  historyLink.className = 'pet-history-link';
  historyLink.href = `pet-details.php?pet_id=${encodeURIComponent(pet.pet_id)}`;
  historyLink.textContent = 'Care history';
  historyLink.setAttribute('aria-label', `View care history for ${nameText}`);
  const applyForm = document.createElement('form');
  applyForm.className = 'pet-apply-form';
  applyForm.action = 'backend/adoption.php';
  applyForm.method = 'post';
  const petId = document.createElement('input');
  petId.type = 'hidden';
  petId.name = 'pet_id';
  petId.value = String(pet.pet_id);
  const csrfToken = document.createElement('input');
  csrfToken.type = 'hidden';
  csrfToken.name = 'csrf_token';
  csrfToken.value = adoptionCsrfToken;
  const apply = document.createElement('button');
  apply.className = 'pet-apply-btn';
  apply.type = 'submit';
  apply.textContent = 'Apply to adopt';
  applyForm.append(petId, csrfToken, apply);

  details.append(name, breed, meta, ...(extra.textContent ? [extra] : []));
  footer.append(status, historyLink, applyForm);
  card.append(imageFrame, badges, details, footer);
  return card;
}

function getVisiblePets() {
  return selectedSpecies === 'all'
    ? allPets
    : allPets.filter(pet => String(pet.species).toLowerCase() === selectedSpecies.toLowerCase());
}

function displayPets() {
  const list = document.getElementById('petList');
  if (!list) return;

  if (petsLoadError) {
    showLoadError();
    return;
  }

  const visiblePets = getVisiblePets();
  const count = document.getElementById('petCount');
  if (count) {
    const categoryName = selectedSpecies === 'all'
      ? `pet${visiblePets.length === 1 ? '' : 's'}`
      : `${selectedSpecies.toLowerCase()}${visiblePets.length === 1 ? '' : 's'}`;
    count.textContent = `${visiblePets.length} ${categoryName} available`;
  }

  if (visiblePets.length === 0) {
    const empty = document.createElement('p');
    empty.className = 'notice';
    empty.textContent = selectedSpecies === 'all'
      ? 'There are no pets available right now. Please check back soon.'
      : `There are no ${selectedSpecies.toLowerCase()}s available right now. Try another category or check back soon.`;
    list.replaceChildren(empty);
    return;
  }

  list.replaceChildren(...visiblePets.map(createPetCard));
}

function showLoadError() {
  const list = document.getElementById('petList');
  if (!list) return;
  petsLoadError = true;
  const error = document.createElement('p');
  error.className = 'notice notice-error';
  error.textContent = 'We could not load available pets. Please make sure the PetCare database and web server are running, then refresh this page.';
  list.replaceChildren(error);
}

async function loadPets() {
  const list = document.getElementById('petList');
  if (!list) return;

  try {
    const response = await fetch('backend/get_pets.php');
    if (!response.ok) throw new Error(`Pet request failed with status ${response.status}`);
    const result = await response.json();
    if (!result || !Array.isArray(result.pets) || typeof result.csrf_token !== 'string') {
      throw new Error('Pet response did not include the pet list and application token');
    }
    allPets = result.pets;
    adoptionCsrfToken = result.csrf_token;
    petsLoadError = false;
    displayPets();
  } catch (error) {
    console.error('Unable to load available pets:', error);
    showLoadError();
  }

}

document.addEventListener('DOMContentLoaded', () => {
  const isListingsPage = document.querySelector('.listings-page');
  if (isListingsPage) {
    selectedSpecies = getPageSpecies();
    const title = document.getElementById('pageTitle');
    const intro = document.getElementById('pageIntro');
    if (title && selectedSpecies !== 'all') {
      title.textContent = `${selectedSpecies}s looking for a home`;
      document.title = `${selectedSpecies}s for adoption | PetCare`;
    }
    if (intro && selectedSpecies !== 'all') {
      intro.textContent = `Meet the available ${selectedSpecies.toLowerCase()}s, learn a little about each one, and find the friend who feels right for you.`;
    }
    document.querySelectorAll('.pet-category-link').forEach(link => {
      if (link.dataset.species === selectedSpecies) {
        link.classList.add('active');
        link.setAttribute('aria-current', 'page');
      }
    });
  }

  loadPets();
});
