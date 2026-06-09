$(window).on('load', function () {
    document.querySelectorAll('.clickable-sort').forEach(th => {
        
        th.style.cursor = 'pointer';
        th.addEventListener('click', () => {
            window.location.href = th.dataset.url;
        });
    });
    
    let debounceTimer;
    const searchInput = document.getElementById('searchInput');
    const searchForm = document.getElementById('searchForm');
    
    searchInput.addEventListener('keyup', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            searchForm.submit();
        }, 1000); // 1 second delay
    });

});