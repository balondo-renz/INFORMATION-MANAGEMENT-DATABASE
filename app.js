// Shows each section of the "Record a visit" form only while its visit type is ticked.
// Without JavaScript every section stays visible, so the form still works.
(function () {
    var boxes = document.querySelectorAll('input[name="types[]"]');
    if (!boxes.length) { return; }

    function refresh() {
        for (var i = 0; i < boxes.length; i++) {
            var section = document.querySelector('[data-section="' + boxes[i].value + '"]');
            if (section) { section.hidden = !boxes[i].checked; }
        }
    }
    for (var i = 0; i < boxes.length; i++) {
        boxes[i].addEventListener('change', refresh);
    }
    refresh();
})();

// Stops double submission: after the first click the Save button is disabled.
(function () {
    var forms = document.querySelectorAll('form[method="post"]');
    for (var i = 0; i < forms.length; i++) {
        forms[i].addEventListener('submit', function () {
            var buttons = this.querySelectorAll('button[type="submit"]');
            for (var j = 0; j < buttons.length; j++) {
                buttons[j].disabled = true;
                buttons[j].textContent = 'Saving...';
            }
        });
    }
})();
