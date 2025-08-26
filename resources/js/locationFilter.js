// This script clears the "Location" filter and re-submits the search form.

const clearFilterBtn = document.getElementById('clear_filter');
const select = document.getElementById('location_select');

clearFilterBtn.addEventListener('click', () => {
    Array.from(select.options).forEach((option) => {
        if (option.textContent === 'All locations') {
            option.selected = true;
        } else {
            option.selected = false;
        }
    });

    document.getElementById('searchForm').submit();
});
