// Connections page: switch the selected crossing and filter by departure port
// without reloading the page or touching the URL.
(function () {
  const list = document.querySelector('.departure-list');
  if (!list) return;

  const cards = Array.from(list.querySelectorAll('.departure-card'));
  const countElement = document.getElementById('results-count');
  const filterDate = document.getElementById('filter-date');
  const portFilter = document.getElementById('departure-city');

  // "48" for whole amounts, "33.5" for fractions — mirrors the PHP view.
  function formatMoney(amount) {
    const fixed = amount.toFixed(2);
    return fixed.endsWith('.00') ? fixed.slice(0, -3) : fixed.replace(/\.?0+$/, '');
  }

  function setText(id, value) {
    const element = document.getElementById(id);
    if (element) element.textContent = value;
  }

  // Rewrite the "Your selected crossing" panel from the card's data attributes.
  function select(card) {
    cards.forEach(function (other) {
      other.classList.remove('selected');
      other.removeAttribute('aria-current');
    });

    card.classList.add('selected');
    card.setAttribute('aria-current', 'true');

    const data = card.dataset;

    setText('selection-dep-time', data.depTime);
    setText('selection-arr-time', data.arrTime);
    setText('selection-dep-code', data.depCode);
    setText('selection-arr-code', data.arrCode);
    setText('selection-dep-port', data.depPort);
    setText('selection-arr-port', data.arrPort);
    setText('selection-duration', data.duration);
    setText('selection-date', data.dateLong);
    setText('selection-operator', data.operator);
    setText('selection-vessel', data.vessel);
    setText('selection-total', '$' + formatMoney(parseFloat(data.price) * 2));
    setText('filter-date', data.dateShort);

    const continueButton = document.getElementById('selection-continue');
    if (continueButton) {
      continueButton.setAttribute('href', '/book/' + data.id);
    }
  }

  cards.forEach(function (card) {
    card.addEventListener('click', function (event) {
      event.preventDefault();
      select(card);
    });
  });

  // The first crossing is selected on load — the view ships an empty panel.
  if (cards.length > 0) {
    select(cards[0]);
  }

  // Departure port filter: show matching cards and refresh the result count.
  if (portFilter) {
    portFilter.addEventListener('change', function () {
      const wanted = portFilter.value;
      let visible = 0;
      let firstVisible = null;

      cards.forEach(function (card) {
        const matches = wanted === 'All' || card.dataset.depPort === wanted;
        card.style.display = matches ? '' : 'none';

        if (matches) {
          visible += 1;
          if (!firstVisible) firstVisible = card;
        }
      });

      if (countElement) {
        countElement.textContent =
          visible + ' crossing' + (visible === 1 ? '' : 's') + ' found';
      }

      // Keep the selection on screen: move it to the first visible card when
      // the currently selected one got filtered out.
      const current = list.querySelector('.departure-card.selected');
      if (firstVisible && (!current || current.style.display === 'none')) {
        select(firstVisible);
      }
    });
  }
})();
