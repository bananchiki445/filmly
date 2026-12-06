(function () {
    // Автоотправка фильтров при изменении
    var selects = document.querySelectorAll('select.auto-submit');
    for (var i = 0; i < selects.length; i++) {
        selects[i].addEventListener('change', function () {
            document.getElementById('filtersForm').submit();
        });
    }

    // Звёзды доступны только при статусе «Посмотрел»
    var stars = document.getElementById('starsInput');
    if (stars) {
        var hint = document.getElementById('ratingHint');
        var radios = stars.querySelectorAll('input[type=radio]');
        var statusRadios = document.querySelectorAll('input[name=status]');

        function setBox(enabled) {
            if (enabled) {
                stars.classList.remove('disabled');
            } else {
                stars.classList.add('disabled');
            }
            for (var i = 0; i < radios.length; i++) {
                radios[i].disabled = !enabled;
                if (!enabled) { radios[i].checked = false; }
            }
        }

        function sync() {
            var watched = false;
            for (var i = 0; i < statusRadios.length; i++) {
                if (statusRadios[i].checked && statusRadios[i].value === 'watched') { watched = true; }
            }
            setBox(watched);
            hint.firstChild.nodeValue = watched
                ? 'Выберите от 1 до 5 звёзд. '
                : 'Оценка доступна только для статуса «Посмотрел». ';
        }

        for (var j = 0; j < statusRadios.length; j++) {
            statusRadios[j].addEventListener('change', sync);
        }

        document.getElementById('clearRating').addEventListener('click', function () {
            for (var i = 0; i < radios.length; i++) { radios[i].checked = false; }
        });
    }
})();
