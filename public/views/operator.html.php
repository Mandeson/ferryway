<?php
/**
 * @var string $pageTitle
 * @var string $csrfToken
 * @var list<\App\Models\Ferry> $ferries
 * @var array<int, list<\App\Models\Cabin>> $cabins
 * @var list<\App\Models\FerryConnection> $connections
 * @var array<string, string> $errors
 * @var array{ferry_id?: string, departure_port?: string, arrival_port?: string,
 *             departure_date?: string, departure_time?: string,
 *             arrival_time?: string, price?: string} $values
 * @var int|null $cabinFerryId
 * @var bool $ferryCreated
 * @var bool|null $ferryDeleted
 * @var bool $cabinCreated
 * @var bool|null $cabinDeleted
 * @var bool $connectionCreated
 * @var bool|null $connectionDeleted
 * @var bool $isLoggedIn
 * @var bool $isAdmin
 * @var bool $isOperator
 */
$ferryNameInvalid = isset($errors['name']);
$cabinNameInvalid = isset($errors['cabin_name']);
$cabinPlacesInvalid = isset($errors['cabin_places']);
$cabinPriceInvalid = isset($errors['cabin_price']);
$ferrySelectInvalid = isset($errors['ferry_id']);
$departurePortInvalid = isset($errors['departure_port']);
$arrivalPortInvalid = isset($errors['arrival_port']);
$departureDateInvalid = isset($errors['departure_date']);
$departureTimeInvalid = isset($errors['departure_time']);
$arrivalTimeInvalid = isset($errors['arrival_time']);
$connectionPriceInvalid = isset($errors['price']);

// Connection form values survive validation errors; fall back to empty fields.
$connectionValues = $values + [
    'ferry_id' => '',
    'departure_port' => '',
    'arrival_port' => '',
    'departure_date' => '',
    'departure_time' => '',
    'arrival_time' => '',
    'price' => '',
];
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
    <link rel="stylesheet" href="/static/css/admin.css" />
    <link rel="stylesheet" href="/static/css/operator.css" />
  </head>
  <body>
    <svg class="icon-sprite" aria-hidden="true">
      <symbol id="icon-ferry" viewBox="0 0 24 24">
        <path d="m4.5 14 1.2-6h12.6l1.2 6M8 8V5h8v3M3 14h18l-1.6 3.2A3.2 3.2 0 0 1 16.54 19H7.46a3.2 3.2 0 0 1-2.86-1.8L3 14Z" />
        <path d="M8 11h.01M12 11h.01M16 11h.01" />
      </symbol>
      <symbol id="icon-arrow" viewBox="0 0 24 24">
        <path d="M5 12h14M14 7l5 5-5 5" />
      </symbol>
      <symbol id="icon-anchor" viewBox="0 0 24 24">
        <circle cx="12" cy="5" r="2.5" />
        <path d="M12 7.5V21M5 13H2.5a9.5 9.5 0 0 0 19 0H19M8 10.5 12 13l4-2.5" />
      </symbol>
      <symbol id="icon-bed" viewBox="0 0 24 24">
        <path d="M3 18v-6.5A2.5 2.5 0 0 1 5.5 9h13a2.5 2.5 0 0 1 2.5 2.5V18M3 15h18M6 9V6h5a2 2 0 0 1 2 2v1" />
      </symbol>
      <symbol id="icon-pin" viewBox="0 0 24 24">
        <path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z" />
        <circle cx="12" cy="11" r="2.5" />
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
      <symbol id="icon-tag" viewBox="0 0 24 24">
        <path d="M3 12.5V4a1 1 0 0 1 1-1h8.5L21 11.5 12.5 20 3 12.5Z" />
        <circle cx="7.5" cy="7.5" r="1.2" />
      </symbol>
      <symbol id="icon-trash" viewBox="0 0 24 24">
        <path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
        <path d="M10 11v6M14 11v6" />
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
              <?php else: ?>
                <a href="/connections">Departures</a>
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
            <p class="eyebrow">Your fleet</p>
            <h1>Operator panel</h1>
            <p class="intro-copy">Add ferries, equip them with cabins and schedule new connections.</p>
          </div>
        </section>

        <?php if (isset($errors['form'])): ?>
          <div class="auth-alert" role="alert">
            <?= htmlspecialchars($errors['form']) ?>
          </div>
        <?php endif; ?>

        <div class="operator-layout">
          <section class="admin-card" aria-labelledby="create-ferry-heading">
            <div class="admin-card-header">
              <h2 id="create-ferry-heading">Create ferry</h2>
              <p>A ferry belongs to your account. Add cabins to it before scheduling connections.</p>
            </div>

            <?php if ($ferryCreated): ?>
              <div class="auth-alert auth-alert--success" role="status">
                Ferry created. You can now add cabins to it below.
              </div>
            <?php elseif ($ferryDeleted === true): ?>
              <div class="auth-alert auth-alert--success" role="status">
                Ferry deleted together with its cabins and connections.
              </div>
            <?php elseif ($ferryDeleted === false): ?>
              <div class="auth-alert" role="alert">
                No ferry was deleted — it no longer exists.
              </div>
            <?php endif; ?>

            <form class="admin-form" action="/operator/ferries" method="post">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />

              <div class="form-group">
                <label for="ferry-name">Ferry name</label>
                <div class="input-wrapper">
                  <svg class="input-icon" aria-hidden="true"><use href="#icon-ferry"></use></svg>
                  <input
                    type="text"
                    id="ferry-name"
                    name="name"
                    class="form-control"
                    placeholder="Sea Aurora"
                    maxlength="120"
                    required
                    autocomplete="off"
                    <?= $ferryNameInvalid ? 'aria-invalid="true" aria-describedby="ferry-name-error"' : '' ?>
                  />
                </div>
                <?php if ($ferryNameInvalid): ?>
                  <p class="form-error" id="ferry-name-error"><?= htmlspecialchars($errors['name']) ?></p>
                <?php endif; ?>
              </div>

              <button type="submit" class="admin-submit-btn">
                <span>Create ferry</span>
                <svg aria-hidden="true"><use href="#icon-arrow"></use></svg>
              </button>
            </form>
          </section>

          <section class="admin-card" aria-labelledby="create-connection-heading">
            <div class="admin-card-header">
              <h2 id="create-connection-heading">Schedule connection</h2>
              <p>A crossing needs a ferry with at least one cabin — seats are summed from the cabins.</p>
            </div>

            <?php if ($connectionCreated): ?>
              <div class="auth-alert auth-alert--success" role="status">
                Connection scheduled. It is now visible on the departures list.
              </div>
            <?php elseif ($connectionDeleted === true): ?>
              <div class="auth-alert auth-alert--success" role="status">
                Connection deleted. It no longer appears on the departures list.
              </div>
            <?php elseif ($connectionDeleted === false): ?>
              <div class="auth-alert" role="alert">
                No connection was deleted — it no longer exists.
              </div>
            <?php endif; ?>

            <form class="admin-form connection-form" action="/operator/connections" method="post">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />

              <div class="form-group">
                <label for="connection-ferry">Ferry</label>
                <div class="input-wrapper input-wrapper--select">
                  <select
                    id="connection-ferry"
                    name="ferry_id"
                    class="form-control"
                    required
                    <?= $ferrySelectInvalid ? 'aria-invalid="true" aria-describedby="connection-ferry-error"' : '' ?>
                  >
                    <option value="" <?= $connectionValues['ferry_id'] === '' ? 'selected' : '' ?>>Choose a ferry</option>
                    <?php foreach ($ferries as $ferry): ?>
                      <option
                        value="<?= (int) $ferry->id ?>"
                        <?= $connectionValues['ferry_id'] === (string) $ferry->id ? 'selected' : '' ?>
                      >
                        <?= htmlspecialchars($ferry->name) ?> (<?= (int) $ferry->seats ?> seats)
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <svg class="select-chevron" aria-hidden="true"><use href="#icon-chevron"></use></svg>
                </div>
                <?php if ($ferrySelectInvalid): ?>
                  <p class="form-error" id="connection-ferry-error"><?= htmlspecialchars($errors['ferry_id']) ?></p>
                <?php endif; ?>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="departure-port">Departure port</label>
                  <div class="input-wrapper">
                    <svg class="input-icon" aria-hidden="true"><use href="#icon-pin"></use></svg>
                    <input
                      type="text"
                      id="departure-port"
                      name="departure_port"
                      class="form-control"
                      placeholder="Harbor Bay"
                      maxlength="120"
                      required
                      autocomplete="off"
                      value="<?= htmlspecialchars($connectionValues['departure_port']) ?>"
                      <?= $departurePortInvalid ? 'aria-invalid="true" aria-describedby="departure-port-error"' : '' ?>
                    />
                  </div>
                  <?php if ($departurePortInvalid): ?>
                    <p class="form-error" id="departure-port-error"><?= htmlspecialchars($errors['departure_port']) ?></p>
                  <?php endif; ?>
                </div>

                <div class="form-group">
                  <label for="arrival-port">Arrival port</label>
                  <div class="input-wrapper">
                    <svg class="input-icon" aria-hidden="true"><use href="#icon-pin"></use></svg>
                    <input
                      type="text"
                      id="arrival-port"
                      name="arrival_port"
                      class="form-control"
                      placeholder="Isle of Pines"
                      maxlength="120"
                      required
                      autocomplete="off"
                      value="<?= htmlspecialchars($connectionValues['arrival_port']) ?>"
                      <?= $arrivalPortInvalid ? 'aria-invalid="true" aria-describedby="arrival-port-error"' : '' ?>
                    />
                  </div>
                  <?php if ($arrivalPortInvalid): ?>
                    <p class="form-error" id="arrival-port-error"><?= htmlspecialchars($errors['arrival_port']) ?></p>
                  <?php endif; ?>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="departure-date">Departure date</label>
                  <div class="input-wrapper">
                    <svg class="input-icon" aria-hidden="true"><use href="#icon-calendar"></use></svg>
                    <input
                      type="date"
                      id="departure-date"
                      name="departure_date"
                      class="form-control"
                      required
                      value="<?= htmlspecialchars($connectionValues['departure_date']) ?>"
                      <?= $departureDateInvalid ? 'aria-invalid="true" aria-describedby="departure-date-error"' : '' ?>
                    />
                  </div>
                  <?php if ($departureDateInvalid): ?>
                    <p class="form-error" id="departure-date-error"><?= htmlspecialchars($errors['departure_date']) ?></p>
                  <?php endif; ?>
                </div>

                <div class="form-group">
                  <label for="connection-price">Price per passenger</label>
                  <div class="input-wrapper">
                    <svg class="input-icon" aria-hidden="true"><use href="#icon-tag"></use></svg>
                    <input
                      type="number"
                      id="connection-price"
                      name="price"
                      class="form-control"
                      placeholder="48"
                      min="0"
                      step="0.01"
                      required
                      autocomplete="off"
                      value="<?= htmlspecialchars($connectionValues['price']) ?>"
                      <?= $connectionPriceInvalid ? 'aria-invalid="true" aria-describedby="connection-price-error"' : '' ?>
                    />
                  </div>
                  <?php if ($connectionPriceInvalid): ?>
                    <p class="form-error" id="connection-price-error"><?= htmlspecialchars($errors['price']) ?></p>
                  <?php endif; ?>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="departure-time">Departure time</label>
                  <div class="input-wrapper">
                    <svg class="input-icon" aria-hidden="true"><use href="#icon-clock"></use></svg>
                    <input
                      type="time"
                      id="departure-time"
                      name="departure_time"
                      class="form-control"
                      required
                      value="<?= htmlspecialchars($connectionValues['departure_time']) ?>"
                      <?= $departureTimeInvalid ? 'aria-invalid="true" aria-describedby="departure-time-error"' : '' ?>
                    />
                  </div>
                  <?php if ($departureTimeInvalid): ?>
                    <p class="form-error" id="departure-time-error"><?= htmlspecialchars($errors['departure_time']) ?></p>
                  <?php endif; ?>
                </div>

                <div class="form-group">
                  <label for="arrival-time">Arrival time</label>
                  <div class="input-wrapper">
                    <svg class="input-icon" aria-hidden="true"><use href="#icon-clock"></use></svg>
                    <input
                      type="time"
                      id="arrival-time"
                      name="arrival_time"
                      class="form-control"
                      required
                      value="<?= htmlspecialchars($connectionValues['arrival_time']) ?>"
                      <?= $arrivalTimeInvalid ? 'aria-invalid="true" aria-describedby="arrival-time-error"' : '' ?>
                    />
                  </div>
                  <?php if ($arrivalTimeInvalid): ?>
                    <p class="form-error" id="arrival-time-error"><?= htmlspecialchars($errors['arrival_time']) ?></p>
                  <?php endif; ?>
                </div>
              </div>

              <button type="submit" class="admin-submit-btn">
                <span>Schedule connection</span>
                <svg aria-hidden="true"><use href="#icon-arrow"></use></svg>
              </button>
            </form>
          </section>

          <section class="admin-card operator-card--wide" aria-labelledby="ferries-heading">
            <div class="admin-card-header">
              <h2 id="ferries-heading">My ferries</h2>
              <p><?= count($ferries) ?> ferry<?= count($ferries) === 1 ? '' : 's' ?> in your fleet</p>
            </div>

            <?php if ($cabinCreated): ?>
              <div class="auth-alert auth-alert--success" role="status">
                Cabin added. The ferry's seat count has been updated.
              </div>
            <?php elseif ($cabinDeleted === true): ?>
              <div class="auth-alert auth-alert--success" role="status">
                Cabin deleted. The ferry's seat count has been updated.
              </div>
            <?php elseif ($cabinDeleted === false): ?>
              <div class="auth-alert" role="alert">
                No cabin was deleted — it no longer exists.
              </div>
            <?php endif; ?>

            <?php if ($ferries === []): ?>
              <p class="admin-empty">No ferries yet. Create the first one with the form above.</p>
            <?php else: ?>
              <ul class="ferry-list">
                <?php foreach ($ferries as $ferry): ?>
                  <?php
                    $ferryCabins = $cabins[$ferry->id] ?? [];
                    $showCabinErrors = $cabinFerryId === $ferry->id;
                  ?>
                  <li class="ferry-item">
                    <div class="ferry-item-head">
                      <div class="ferry-identity">
                        <span class="operator-icon"><svg><use href="#icon-ferry"></use></svg></span>
                        <div>
                          <strong><?= htmlspecialchars($ferry->name) ?></strong>
                          <small>
                            <?= (int) $ferry->cabinCount ?> cabin<?= $ferry->cabinCount === 1 ? '' : 's' ?>
                            · <?= (int) $ferry->seats ?> seats
                          </small>
                        </div>
                      </div>
                      <form
                        action="/operator/ferries/<?= (int) $ferry->id ?>/delete"
                        method="post"
                        onsubmit="return confirm('Delete this ferry? Its cabins and connections will be removed too.');"
                      >
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
                        <button type="submit" class="delete-btn">
                          <svg aria-hidden="true"><use href="#icon-trash"></use></svg>
                          <span>Delete</span>
                        </button>
                      </form>
                    </div>

                    <?php if ($ferryCabins === []): ?>
                      <p class="ferry-empty">No cabins yet. A ferry needs at least one cabin before it can carry connections.</p>
                    <?php else: ?>
                      <ul class="cabin-list">
                        <?php foreach ($ferryCabins as $cabin): ?>
                          <li class="cabin-item">
                            <span class="cabin-icon"><svg><use href="#icon-bed"></use></svg></span>
                            <span class="cabin-name">
                              <strong><?= htmlspecialchars($cabin->name) ?></strong>
                              <small><?= (int) $cabin->places ?> places</small>
                            </span>
                            <span class="cabin-price">
                              <?= $cabin->price > 0 ? '+' . htmlspecialchars(number_format($cabin->price, 2)) : 'Included' ?>
                            </span>
                            <form
                              action="/operator/cabins/<?= (int) $cabin->id ?>/delete"
                              method="post"
                              onsubmit="return confirm('Delete this cabin? The ferry loses these seats.');"
                            >
                              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
                              <button type="submit" class="delete-btn delete-btn--icon" aria-label="Delete cabin <?= htmlspecialchars($cabin->name) ?>">
                                <svg aria-hidden="true"><use href="#icon-trash"></use></svg>
                              </button>
                            </form>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    <?php endif; ?>

                    <form class="cabin-form" action="/operator/ferries/<?= (int) $ferry->id ?>/cabins" method="post">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
                      <p class="cabin-form-title">Add cabin</p>

                      <div class="form-group">
                        <label class="visually-hidden" for="cabin-name-<?= (int) $ferry->id ?>">Cabin name</label>
                        <div class="input-wrapper">
                          <input
                            type="text"
                            id="cabin-name-<?= (int) $ferry->id ?>"
                            name="name"
                            class="form-control form-control--compact"
                            placeholder="Sea view cabin"
                            maxlength="120"
                            required
                            autocomplete="off"
                            <?= $showCabinErrors && $cabinNameInvalid ? 'aria-invalid="true" aria-describedby="cabin-name-error-' . (int) $ferry->id . '"' : '' ?>
                          />
                        </div>
                        <?php if ($showCabinErrors && $cabinNameInvalid): ?>
                          <p class="form-error" id="cabin-name-error-<?= (int) $ferry->id ?>"><?= htmlspecialchars($errors['cabin_name']) ?></p>
                        <?php endif; ?>
                      </div>

                      <div class="form-group">
                        <label class="visually-hidden" for="cabin-places-<?= (int) $ferry->id ?>">Number of places</label>
                        <div class="input-wrapper">
                          <input
                            type="number"
                            id="cabin-places-<?= (int) $ferry->id ?>"
                            name="places"
                            class="form-control form-control--compact"
                            placeholder="Places"
                            min="1"
                            max="1000"
                            required
                            autocomplete="off"
                            <?= $showCabinErrors && $cabinPlacesInvalid ? 'aria-invalid="true" aria-describedby="cabin-places-error-' . (int) $ferry->id . '"' : '' ?>
                          />
                        </div>
                        <?php if ($showCabinErrors && $cabinPlacesInvalid): ?>
                          <p class="form-error" id="cabin-places-error-<?= (int) $ferry->id ?>"><?= htmlspecialchars($errors['cabin_places']) ?></p>
                        <?php endif; ?>
                      </div>

                      <div class="form-group">
                        <label class="visually-hidden" for="cabin-price-<?= (int) $ferry->id ?>">Price supplement</label>
                        <div class="input-wrapper">
                          <input
                            type="number"
                            id="cabin-price-<?= (int) $ferry->id ?>"
                            name="price"
                            class="form-control form-control--compact"
                            placeholder="Price +"
                            min="0"
                            step="0.01"
                            autocomplete="off"
                            <?= $showCabinErrors && $cabinPriceInvalid ? 'aria-invalid="true" aria-describedby="cabin-price-error-' . (int) $ferry->id . '"' : '' ?>
                          />
                        </div>
                        <?php if ($showCabinErrors && $cabinPriceInvalid): ?>
                          <p class="form-error" id="cabin-price-error-<?= (int) $ferry->id ?>"><?= htmlspecialchars($errors['cabin_price']) ?></p>
                        <?php endif; ?>
                      </div>

                      <button type="submit" class="cabin-submit-btn">Add</button>
                    </form>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </section>

          <section class="admin-card operator-card--wide" aria-labelledby="connections-heading">
            <div class="admin-card-header">
              <h2 id="connections-heading">My connections</h2>
              <p><?= count($connections) ?> scheduled crossing<?= count($connections) === 1 ? '' : 's' ?></p>
            </div>

            <?php if ($connections === []): ?>
              <p class="admin-empty">No connections yet. Schedule the first one with the form above.</p>
            <?php else: ?>
              <div class="operator-table-wrapper">
                <table class="operator-table">
                  <thead>
                    <tr>
                      <th scope="col">Route</th>
                      <th scope="col">Date</th>
                      <th scope="col">Departure</th>
                      <th scope="col">Arrival</th>
                      <th scope="col">Ferry</th>
                      <th scope="col">Price</th>
                      <th scope="col">Seats</th>
                      <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($connections as $connection): ?>
                      <tr>
                        <td data-label="Route">
                          <strong><?= htmlspecialchars($connection->departurePort) ?> → <?= htmlspecialchars($connection->arrivalPort) ?></strong>
                        </td>
                        <td data-label="Date">
                          <?= htmlspecialchars(
                              date('d M Y', strtotime($connection->departureDate) ?: 0)
                          ) ?>
                        </td>
                        <td data-label="Departure"><?= htmlspecialchars(substr($connection->departureTime, 0, 5)) ?></td>
                        <td data-label="Arrival"><?= htmlspecialchars(substr($connection->arrivalTime, 0, 5)) ?></td>
                        <td data-label="Ferry"><?= htmlspecialchars($connection->ferryName) ?></td>
                        <td data-label="Price"><?= htmlspecialchars(number_format($connection->price, 2)) ?></td>
                        <td data-label="Seats"><?= (int) $connection->seats ?></td>
                        <td data-label="Actions" class="operator-actions">
                          <form
                            action="/operator/connections/<?= (int) $connection->id ?>/delete"
                            method="post"
                            onsubmit="return confirm('Delete this connection? It will disappear from the departures list.');"
                          >
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
                            <button type="submit" class="delete-btn">
                              <svg aria-hidden="true"><use href="#icon-trash"></use></svg>
                              <span>Delete</span>
                            </button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </section>
        </div>
      </main>
    </div>
    <script src="/static/script.js"></script>
  </body>
</html>
