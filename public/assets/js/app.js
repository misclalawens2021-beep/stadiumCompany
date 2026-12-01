document.addEventListener('DOMContentLoaded', function(){
    // Confirmation avant suppression
    document.querySelectorAll('[data-confirm]').forEach(function(el) {
        el.addEventListener('click', function(e) {
            if (!confirm(el.getAttribute('data-confirm')))
                e.preventDefault();
        });
    });

    // Calcul du total sur le formulaire de vente

    var selectEvenement = document.getElementById('select-evenement');
    var inputPrix = document.getElementById('input-prix');
    var inputQuantite = document.getElementById('input-quantite');
    var totalPreview = document.getElementById('total-preview');

    function majTotal() {
        if(!totalPreview) return;
        var prix = parseFloat(inputPrix.value) || 0;
        var qte = parseInt(inputQuantite.value) || 0;
        totalPreview.innerHTML = (prix * qte).toFixed(2).replace('.', ',') + ' \u20AC';
    }

    if(selectEvenement && inputPrix) {
        selectEvenement.addEventListener('change', function() {
            var opt = selectEvenement.options[selectEvenement.selectedIndex];
            var prix = opt.getAttribute('data-prix');
            if(prix !== null) inputPrix.value = parseFloat(prix).toFixed(2);
            majTotal(); 
        });
    }

    if(inputPrix) inputPrix.addEventListener('input', majTotal);
    if(inputQuantite) inputQuantite.addEventListener('input', majTotal);
});