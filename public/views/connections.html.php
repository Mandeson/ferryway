<?php
/**
 * @var string $pageTitle
 * @var string $today Today's date as YYYY-MM-DD, pre-fills the "After" filter
 * @var bool $isLoggedIn
 * @var bool $isAdmin
 * @var bool $isOperator
 */
// The departure list is fetched as JSON by connections.js on load and
// re-fetched whenever the date or passenger filter changes; this template
// only renders the page shell around it.
?>
<!doctype html>
<html lang="en-GB">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&amp;family=Manrope:wght@600;700;800&amp;display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="/static/css/styles.css" />
    <link rel="stylesheet" href="/static/css/connections.css" />
  </head>
  <body>
    <svg class="icon-sprite" aria-hidden="true">
      <symbol id="icon-ferry" viewBox="0 0 24 24">
        <path d="m4.5 14 1.2-6h12.6l1.2 6M8 8V5h8v3M3 14h18l-1.6 3.2A3.2 3.2 0 0 1 16.54 19H7.46a3.2 3.2 0 0 1-2.86-1.8L3 14Z" />
        <path d="M8 11h.01M12 11h.01M16 11h.01" />
      </symbol>
      <symbol id="icon-calendar" viewBox="0 0 24 24">
        <rect x="3.5" y="5.5" width="17" height="15" rx="2.5" />
        <path d="M8 3.5v4M16 3.5v4M3.5 10h17" />
      </symbol>
      <symbol id="icon-clock" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="8.5" />
        <path d="M12 7.5V12l3 2" />
      </symbol>
      <symbol id="icon-chevron" viewBox="0 0 24 24">
        <path d="m7 10 5 5 5-5" />
      </symbol>
      <symbol id="icon-pin" viewBox="0 0 24 24">
        <path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z" />
        <circle cx="12" cy="11" r="2.5" />
      </symbol>
      <symbol id="icon-arrow" viewBox="0 0 24 24">
        <path d="M5 12h14M14 7l5 5-5 5" />
      </symbol>
      <symbol id="icon-settings" viewBox="0 0 24 24">
        <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z" />
        <circle cx="12" cy="12" r="3" />
      </symbol>
      <symbol id="icon-sun" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="4" />
        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
      </symbol>
      <symbol id="icon-moon" viewBox="0 0 24 24">
        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
      </symbol>
    </svg>

    <div class="site-shell">
      <header class="site-header">
        <div class="header-inner">
          <a class="brand" href="/" aria-label="Ferryway home">
            <span class="brand-mark"><svg><use href="#icon-ferry"></use></svg></span>
            <span>ferryway</span>
          </a>
          <div class="header-actions">
            <nav class="main-nav" aria-label="Main navigation">
              <?php if (!$isLoggedIn): ?>
                <a class="login-link" href="/login">Log in</a>
              <?php elseif ($isAdmin): ?>
                <a href="/admin">Admin panel</a>
              <?php elseif ($isOperator): ?>
                <a href="/operator">Operator panel</a>
              <?php else: ?>
                <a href="/dashboard">Dashboard</a>
              <?php endif; ?>
            </nav>
            <div class="settings-dropdown">
              <button
                type="button"
                id="settings-btn"
                class="settings-btn"
                aria-label="Settings and preferences"
                aria-haspopup="true"
                aria-expanded="false"
              >
                <svg aria-hidden="true"><use href="#icon-settings"></use></svg>
              </button>
              <div id="settings-menu" class="settings-menu" role="menu" aria-label="Settings menu">
                <div class="settings-menu-header">
                  <p class="settings-menu-title">Preferences</p>
                </div>
                <div>
                  <span class="settings-section-label">Theme</span>
                  <div class="theme-options" role="group" aria-label="Theme switcher">
                    <button
                      type="button"
                      class="theme-opt-btn active"
                      data-theme-value="light"
                      aria-pressed="true"
                    >
                      <svg aria-hidden="true"><use href="#icon-sun"></use></svg>
                      <span>Light</span>
                    </button>
                    <button
                      type="button"
                      class="theme-opt-btn"
                      data-theme-value="dark"
                      aria-pressed="false"
                    >
                      <svg aria-hidden="true"><use href="#icon-moon"></use></svg>
                      <span>Dark</span>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </header>

      <main class="page">
        <section class="intro">
          <div>
            <p class="eyebrow">Choose your crossing</p>
            <h1>Your island escape starts here.</h1>
            <p class="intro-copy">Compare available departures and pick the crossing that suits your day.</p>
          </div>
        </section>

        <div class="results-layout">
          <section aria-labelledby="departures-heading">
            <div class="search-controls departures-filter-bar" aria-label="Search details">
              <div class="port-control">
                <svg><use href="#icon-pin"></use></svg>
                <div class="port-control-content">
                  <label for="departure-city">Departure Port</label>
                  <div class="select-wrapper">
                    <select id="departure-city" name="departure_city" aria-label="Departure port">
                      <option value="All" selected>All</option>
                      <!-- Further options are filled in by connections.js from the JSON response. -->
                    </select>
                    <svg class="select-chevron" aria-hidden="true"><use href="#icon-chevron"></use></svg>
                  </div>
                </div>
              </div>
              <label class="date-control" for="departure-date">
                <svg aria-hidden="true"><use href="#icon-calendar"></use></svg>
                <span>
                  <small>After</small>
                  <input
                    type="date"
                    id="departure-date"
                    name="departure_date"
                    value="<?= htmlspecialchars($today) ?>"
                    min="<?= htmlspecialchars($today) ?>"
                  />
                </span>
              </label>
              <div class="passenger-control-wrap">
                <button
                  class="passenger-control"
                  type="button"
                  id="passenger-btn"
                  aria-haspopup="dialog"
                  aria-expanded="false"
                  aria-controls="passenger-menu"
                >
                  <span id="passenger-label">2 passengers</span>
                  <svg aria-hidden="true"><use href="#icon-chevron"></use></svg>
                </button>
                <div
                  class="passenger-menu"
                  id="passenger-menu"
                  role="dialog"
                  aria-label="Choose the number of passengers"
                  hidden
                >
                  <p class="passenger-menu-title">Passengers</p>
                  <div class="passenger-stepper">
                    <button type="button" id="passenger-minus" aria-label="One passenger less">−</button>
                    <output id="passenger-value" for="passenger-minus passenger-plus">2</output>
                    <button type="button" id="passenger-plus" aria-label="One passenger more">+</button>
                  </div>
                  <p class="passenger-menu-hint">1–8 passengers</p>
                </div>
              </div>
            </div>

            <div class="section-heading">
              <div>
                <h2 id="departures-heading">Available departures</h2>
                <p id="results-count" aria-live="polite"></p>
              </div>
              <button class="sort-button" type="button">
                Departure time
                <svg><use href="#icon-chevron"></use></svg>
              </button>
            </div>

            <p class="connections-status" id="connections-status" role="status">Loading departures…</p>
            <div class="departure-list" id="departure-list" aria-busy="true"></div>
          </section>

          <aside class="selection" aria-label="Selected ferry details" hidden>
              <div class="selection-card">
                <div class="selection-route">
                  <div class="decorative-ring"></div>
                  <p>Your selected crossing</p>
                  <div class="selection-times">
                    <div>
                      <strong id="selection-dep-time">—</strong>
                      <span id="selection-dep-code"></span>
                    </div>
                    <div class="selection-line"><b></b><i><svg><use href="#icon-ferry"></use></svg></i><b></b></div>
                    <div class="arrival">
                      <strong id="selection-arr-time">—</strong>
                      <span id="selection-arr-code"></span>
                    </div>
                  </div>
                  <div class="selection-ports">
                    <span id="selection-dep-port"></span>
                    <span id="selection-arr-port"></span>
                  </div>
                </div>

                <div class="selection-details">
                  <div class="detail-cards">
                    <div>
                      <svg><use href="#icon-clock"></use></svg>
                      <small>Travel time</small>
                      <strong id="selection-duration">—</strong>
                    </div>
                    <div>
                      <svg><use href="#icon-calendar"></use></svg>
                      <small>Departure date</small>
                      <strong id="selection-date">—</strong>
                    </div>
                  </div>
                  <dl>
                    <div><dt>Operator</dt><dd id="selection-operator"></dd></div>
                    <div><dt>Vessel</dt><dd id="selection-vessel"></dd></div>
                    <div><dt>Passengers</dt><dd id="selection-passengers">2 adults</dd></div>
                  </dl>
                  <div class="divider"></div>
                  <div class="total">
                    <span><strong id="selection-total-label">Total for 2 passengers</strong><small>Taxes included</small></span>
                    <b id="selection-total">—</b>
                  </div>
                  <a class="continue-button" id="selection-continue" href="/connections">
                    Continue to booking
                    <svg><use href="#icon-arrow"></use></svg>
                  </a>
                  <p class="cancellation">Free cancellation up to 24 hours before departure</p>
                </div>
              </div>
            </aside>
        </div>
      </main>
    </div>
    <script src="/static/script.js"></script>
    <script src="/static/connections.js"></script>
  </body>
</html>
