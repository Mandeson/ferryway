// Connections page: fetches the departure list as JSON (GET /connections/data)
// and renders it, then keeps the selection panel, the date/passenger filters
// and the client-side port filter in sync — all without reloading the page.
(function () {
  'use strict';

  const dateInput = document.getElementById('departure-date');
  const list = document.getElementById('departure-list');
  if (!list || !dateInput) return;

  const countElement = document.getElementById('results-count');
  const statusElement = document.getElementById('connections-status');
  const portFilter = document.getElementById('departure-city');
  const selectionPanel = document.querySelector('.selection');

  const passengerBtn = document.getElementById('passenger-btn');
  const passengerMenu = document.getElementById('passenger-menu');
  const passengerLabel = document.getElementById('passenger-label');
  const passengerValue = document.getElementById('passenger-value');
  const passengerMinus = document.getElementById('passenger-minus');
  const passengerPlus = document.getElementById('passenger-plus');

  const PASSENGERS_MIN = 1;
  const PASSENGERS_MAX = 8;

  const state = {
    passengers: 2,
    // Serialises concurrent requests so a slow response can never overwrite
    // the result of a newer filter choice.
    requestId: 0,
  };

  // "48" for whole amounts, "33.5" for fractions — mirrors the PHP side.
  function formatMoney(amount) {
    const fixed = amount.toFixed(2);
    return fixed.endsWith('.00') ? fixed.slice(0, -3) : fixed.replace(/\.?0+$/, '');
  }

  function setText(id, value) {
    const element = document.getElementById(id);
    if (element) element.textContent = value;
  }

  function createElement(tag, className, text) {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = text;
    return element;
  }

  function createIcon(id) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('aria-hidden', 'true');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    use.setAttribute('href', '#' + id);
    svg.appendChild(use);
    return svg;
  }

  // --- Passenger menu ---------------------------------------------------

  function passengerWord(count) {
    return count + (count === 1 ? ' passenger' : ' passengers');
  }

  // Keeps the filter button, the stepper and the totals in the selection
  // panel consistent with the current passenger count.
  function updatePassengerControls() {
    const label = passengerWord(state.passengers);

    passengerLabel.textContent = label;
    passengerValue.textContent = String(state.passengers);
    passengerMinus.disabled = state.passengers <= PASSENGERS_MIN;
    passengerPlus.disabled = state.passengers >= PASSENGERS_MAX;

    setText('selection-passengers', state.passengers + (state.passengers === 1 ? ' adult' : ' adults'));
    setText('selection-total-label', 'Total for ' + label);
  }

  function openPassengerMenu() {
    passengerMenu.hidden = false;
    passengerBtn.setAttribute('aria-expanded', 'true');
  }

  function closePassengerMenu() {
    passengerMenu.hidden = true;
    passengerBtn.setAttribute('aria-expanded', 'false');
  }

  function changePassengers(delta) {
    const next = Math.min(PASSENGERS_MAX, Math.max(PASSENGERS_MIN, state.passengers + delta));
    if (next === state.passengers) return;

    state.passengers = next;
    updatePassengerControls();
    loadConnections();
  }

  passengerBtn.addEventListener('click', function () {
    if (passengerMenu.hidden) {
      openPassengerMenu();
    } else {
      closePassengerMenu();
    }
  });

  passengerMinus.addEventListener('click', function () {
    changePassengers(-1);
  });

  passengerPlus.addEventListener('click', function () {
    changePassengers(1);
  });

  document.addEventListener('click', function (event) {
    // Close when clicking outside both the popover and its trigger (the
    // target may be a child of the button, e.g. the chevron icon).
    const target = event.target;
    if (
      !passengerMenu.hidden &&
      !passengerMenu.contains(target) &&
      !passengerBtn.contains(target)
    ) {
      closePassengerMenu();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && !passengerMenu.hidden) {
      closePassengerMenu();
      passengerBtn.focus();
    }
  });

  // --- List status (loading / empty / error) -----------------------------

  function showStatus(message) {
    statusElement.textContent = message;
    statusElement.classList.remove('error');
    statusElement.hidden = false;
  }

  function hideStatus() {
    statusElement.hidden = true;
  }

  function showError(message) {
    statusElement.textContent = '';
    statusElement.classList.add('error');
    statusElement.hidden = false;
    statusElement.append('Could not load departures: ' + message + ' ');

    const retry = createElement('button', 'retry-button', 'Try again');
    retry.type = 'button';
    retry.addEventListener('click', loadConnections);
    statusElement.appendChild(retry);

    countElement.textContent = '';
  }

  // --- Card rendering ----------------------------------------------------

  function createCard(connection) {
    const card = createElement('a', 'departure-card');
    card.href = '/connections';

    const data = card.dataset;
    data.id = connection.id;
    data.depPort = connection.departurePort;
    data.arrPort = connection.arrivalPort;
    data.depCode = connection.departureCode;
    data.arrCode = connection.arrivalCode;
    data.depTime = connection.departureTime;
    data.arrTime = connection.arrivalTime;
    data.duration = connection.durationLabel;
    data.dateShort = connection.dateShort;
    data.dateLong = connection.dateLong;
    data.operator = connection.operatorName;
    data.vessel = connection.ferryName;
    data.price = connection.price;
    data.seats = connection.seats;

    // Operator row: vessel info on the left, date chip and badge on the right.
    const operatorRow = createElement('div', 'operator-row');
    const operator = createElement('div', 'operator');
    const operatorIcon = createElement('span', 'operator-icon');
    operatorIcon.appendChild(createIcon('icon-ferry'));

    const operatorText = createElement('span');
    operatorText.appendChild(createElement('strong', '', connection.operatorName));
    operatorText.appendChild(createElement('small', '', connection.ferryName));
    operator.append(operatorIcon, operatorText);

    const badges = createElement('div', 'operator-badges');

    if (connection.isCheapest) {
      badges.appendChild(createElement('span', 'badge', 'Best value'));
    } else if (connection.isFastest) {
      badges.appendChild(createElement('span', 'badge', 'Fastest'));
    }

    operatorRow.append(operator, badges);

    // Route: departure, journey line, arrival.
    const route = createElement('div', 'route');

    const departure = createElement('div', 'departure');
    // Every crossing shows its date above the departure time
    const dateChip = createElement('time', 'card-date', connection.dateChip);
    dateChip.setAttribute('datetime', connection.departureDate);
    departure.appendChild(dateChip);
    departure.appendChild(createElement('strong', 'route-time', connection.departureTime));
    departure.appendChild(createElement('span', '', connection.departurePort));

    const routeLine = createElement('div', 'route-line');
    routeLine.appendChild(createElement('small', '', connection.durationLabel));
    const journey = createElement('span', 'journey');
    journey.append(
      createElement('i'),
      createElement('b'),
      createIcon('icon-ferry'),
      createElement('b'),
      createElement('i'),
    );
    routeLine.append(journey, createElement('em', '', 'Direct'));

    const arrival = createElement('div', 'arrival');
    arrival.appendChild(createElement('strong', 'route-time', connection.arrivalTime));
    arrival.appendChild(createElement('span', '', connection.arrivalPort));

    route.append(departure, routeLine, arrival);

    // Fare row: seat availability and price.
    const fareRow = createElement('div', 'fare-row');
    const availability = createElement(
      'span',
      connection.isLowSeats ? 'availability low' : 'availability',
      connection.isLowSeats
        ? 'Only ' + connection.seats + ' seats left'
        : connection.seats + ' seats available',
    );
    const fare = createElement('span', 'fare');
    fare.append(
      document.createTextNode('from '),
      createElement('strong', '', '$' + formatMoney(connection.price)),
      document.createTextNode(' / person'),
    );
    fareRow.append(availability, fare);

    card.append(operatorRow, route, fareRow);

    card.addEventListener('click', function (event) {
      event.preventDefault();
      select(card, true);
    });

    return card;
  }

  // --- Selection panel ---------------------------------------------------

  // Rewrites the "Your selected crossing" panel from the card's data attributes.
  // `fromClick` is true only for explicit picks: automatic re-selections
  // (initial load, port filter) must not move the page.
  function select(card, fromClick) {
    list.querySelectorAll('.departure-card').forEach(function (other) {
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
    setText('selection-total', '$' + formatMoney(parseFloat(data.price) * state.passengers));

    const continueButton = document.getElementById('selection-continue');
    if (continueButton) {
      continueButton.setAttribute('href', '/book/' + data.id);
    }

    if (selectionPanel) {
      selectionPanel.hidden = false;

      // Below the stacking breakpoint (see connections.css) the panel sits
      // under the departure list, so a pick would leave it off-screen —
      // bring it into view unless it is already fully visible.
      if (
        fromClick &&
        window.matchMedia('(max-width: 63.9375rem)').matches
      ) {
        const rect = selectionPanel.getBoundingClientRect();
        const fullyVisible = rect.top >= 0 && rect.bottom <= window.innerHeight;
        if (!fullyVisible) {
          selectionPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }
    }
  }

  // --- Port filter (client side, over the rendered cards) -----------------

  function applyPortFilter() {
    if (!portFilter) return;

    const wanted = portFilter.value;
    const cards = Array.from(list.querySelectorAll('.departure-card'));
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
  }

  // Rebuilds the port dropdown from the ports present in the result set,
  // keeping the current choice when it still exists.
  function renderPorts(ports) {
    if (!portFilter) return;

    const previous = portFilter.value;
    const fragment = document.createDocumentFragment();

    const all = createElement('option', '', 'All');
    all.value = 'All';
    fragment.appendChild(all);

    ports.forEach(function (port) {
      const option = createElement('option', '', port);
      option.value = port;
      fragment.appendChild(option);
    });

    portFilter.replaceChildren(fragment);
    portFilter.value = ports.indexOf(previous) !== -1 ? previous : 'All';
  }

  // --- Data loading -------------------------------------------------------

  function renderConnections(data) {
    list.replaceChildren();
    data.connections.forEach(function (connection) {
      list.appendChild(createCard(connection));
    });

    renderPorts(data.ports);

    if (data.connections.length === 0) {
      countElement.textContent = '0 crossings found';
      showStatus('No crossings match the selected date and passenger count.');
      return;
    }

    hideStatus();
    applyPortFilter();
  }

  async function loadConnections() {
    const requestId = ++state.requestId;

    list.setAttribute('aria-busy', 'true');
    showStatus('Loading departures…');

    const params = new URLSearchParams({
      date: dateInput.value,
      passengers: String(state.passengers),
    });

    try {
      const response = await fetch('/connections/data?' + params.toString(), {
        headers: { Accept: 'application/json' },
      });

      if (!response.ok) {
        // The endpoint answers malformed filters with a JSON {"error": ...}.
        let message = 'HTTP ' + response.status;
        try {
          const body = await response.json();
          if (body && body.error) message = body.error;
        } catch (ignored) {
          // Non-JSON error body: keep the generic status message.
        }
        throw new Error(message);
      }

      const data = await response.json();
      if (requestId !== state.requestId) return; // superseded by a newer request

      renderConnections(data);
    } catch (error) {
      if (requestId !== state.requestId) return;
      showError(error && error.message ? error.message : 'network error');
    } finally {
      if (requestId === state.requestId) {
        list.setAttribute('aria-busy', 'false');
      }
    }
  }

  // --- Events ---------------------------------------------------------------

  dateInput.addEventListener('change', loadConnections);

  if (portFilter) {
    portFilter.addEventListener('change', applyPortFilter);
  }

  // --- Initial load ------------------------------------------------------------

  updatePassengerControls();
  loadConnections();
})();
