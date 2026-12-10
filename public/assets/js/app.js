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
    var inputPrix = document.getElementById('input_prix');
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
            var places = opt.getAttribute('data-places');
            if(prix !== null) inputPrix.value = parseFloat(prix).toFixed(2);
            if(places !== null) {
                inputQuantite.max = places;
                if(parseInt(inputQuantite.value, 10) > parseInt(places, 10)) inputQuantite.value = places;
            } else {
                inputQuantite.max = 0;
            }
            majTotal(); 
        });
    }

    if(inputPrix) inputPrix.addEventListener('input', majTotal);
    if(inputQuantite) inputQuantite.addEventListener('input', majTotal);
});