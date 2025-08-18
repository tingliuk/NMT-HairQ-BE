// Get locations
const locations = Array.from(document.getElementsByName('location_ids[]'));

// Get services
const specialtyLocations = Array.from(document.querySelectorAll('div[data-name="locations"]'));

// Listen for a "check" event on each location checkbox.
locations.forEach((location) => {
    location.addEventListener('change', () => {
        // Get all checked options
        const checkedLocationsId = locations
            .filter((input) => input.checked)
            .map((input) => parseInt(input.value));

        specialtyLocations.forEach((div) => {
            div.classList.add('hidden');
        });

        // No locations checked, hence show all locations and specialties.
        if (checkedLocationsId.length === 0) {
            specialtyLocations.forEach((div) => {
                div.classList.remove('hidden');
            });
        } else {
            // Show locations and specialties if any location(s) checked.
            checkedLocationsId.forEach((locId) => {
                const location = document.getElementById(`${locId}`);
                location.classList.remove('hidden');
            });
        }
    });
});
