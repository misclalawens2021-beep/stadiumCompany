document.addEventListener('DOMContentLoaded', function(){
    // Confirmation avant suppression
    document.querySelectorAll('[data-confirm]').forEach(function(el) {
        el.addEventListener('click', function(e) {
            if (!confirm(el.getAttribute('data-confirm')))
                e.preventDefault();
        });
    });
});