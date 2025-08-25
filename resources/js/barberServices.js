// Target "Select All" checkbox and each checkbox for each services.
const selectAllServices = document.getElementById('select_all_services');
const allServices = Array.from(document.getElementsByName('services_ids[]'));

// If "Select All" is checked, every other service is automatically checked and vice versa.
selectAllServices.addEventListener('change', (e) => {
    if (e.target.checked) {
        allServices.forEach((service) => {
            service.checked = true;
        });
    } else {
        allServices.forEach((service) => {
            service.checked = false;
        });
    }
});

// If "Select All" checkbox is checked and user de-selects a service, then "Select All" checkbox
// becomes unchecked.
allServices.forEach((service) => {
    service.addEventListener('change', (e) => {
        if (!e.target.checked) {
            selectAllServices.checked = false;
        }
    });
});
