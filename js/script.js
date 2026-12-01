(function () {
    'use strict';

    var inputs = document.querySelectorAll('input[data-suggestions]');

    inputs.forEach(function (input) {
        if (input.dataset.suggestionsReady === '1') {
            return;
        }

        input.dataset.suggestionsReady = '1';

        var container = input.parentElement;
        if (!container) {
            return;
        }

        container.classList.add('position-relative');

        var menu = document.createElement('div');
        menu.className = 'list-group suggestion-menu d-none';
        container.appendChild(menu);

        var timer = null;
        var activeIndex = -1;
        var items = [];

        function hideMenu() {
            menu.classList.add('d-none');
            menu.innerHTML = '';
            activeIndex = -1;
            items = [];
        }

        function setActive(index) {
            items.forEach(function (item, itemIndex) {
                item.classList.toggle('active', itemIndex === index);
            });

            activeIndex = index;

            if (index >= 0 && items[index]) {
                items[index].scrollIntoView({ block: 'nearest' });
            }
        }

        function showSuggestions(suggestions) {
            menu.innerHTML = '';

            if (!suggestions.length) {
                hideMenu();
                return;
            }

            items = suggestions.map(function (suggestion) {
                var link = document.createElement('a');
                link.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center';
                link.href = suggestion.url;

                var label = document.createElement('span');
                label.textContent = suggestion.label;
                link.appendChild(label);

                var badge = document.createElement('span');
                badge.className = 'badge text-bg-light text-muted';
                badge.textContent = suggestion.type;
                link.appendChild(badge);

                return link;
            });

            items.forEach(function (item) {
                menu.appendChild(item);
            });

            menu.classList.remove('d-none');
            activeIndex = -1;
        }

        function loadSuggestions() {
            var value = input.value.trim();

            if (value.length < 2) {
                hideMenu();
                return;
            }

            fetch('search_suggestions.php?q=' + encodeURIComponent(value), {
                headers: { Accept: 'application/json' }
            })
                .then(function (response) {
                    return response.ok ? response.json() : { suggestions: [] };
                })
                .then(function (data) {
                    if (input.value.trim() !== value) {
                        return;
                    }

                    showSuggestions(Array.isArray(data.suggestions) ? data.suggestions : []);
                })
                .catch(function () {
                    hideMenu();
                });
        }

        input.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(loadSuggestions, 200);
        });

        input.addEventListener('focus', function () {
            if (items.length > 0) {
                menu.classList.remove('d-none');
            }
        });

        input.addEventListener('blur', function () {
            window.setTimeout(hideMenu, 150);
        });

        input.addEventListener('keydown', function (event) {
            if (menu.classList.contains('d-none') || items.length === 0) {
                return;
            }

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                setActive(Math.min(activeIndex + 1, items.length - 1));
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                setActive(Math.max(activeIndex - 1, 0));
            } else if (event.key === 'Enter' && activeIndex >= 0) {
                event.preventDefault();
                window.location.href = items[activeIndex].href;
            } else if (event.key === 'Escape') {
                hideMenu();
            }
        });
    });

    var imageInputs = document.querySelectorAll('input[data-image-preview-input]');

    imageInputs.forEach(function (input) {
        var preview = document.querySelector('[data-image-preview]');

        if (!preview) {
            return;
        }

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];

            if (!file || !file.type || file.type.indexOf('image/') !== 0) {
                return;
            }

            preview.src = URL.createObjectURL(file);
            preview.classList.remove('d-none');
        });
    });
})();
