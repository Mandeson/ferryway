CREATE TABLE IF NOT EXISTS users (
    id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name          VARCHAR(120) NOT NULL,
    email         VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(16)  NOT NULL DEFAULT 'USER'
        CONSTRAINT users_role_check CHECK (role IN ('USER', 'ADMIN', 'FERRY_OPERATOR')),
    created_at    TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Emails are compared case-insensitively, so uniqueness must be case-insensitive too.
CREATE UNIQUE INDEX IF NOT EXISTS users_email_unique
    ON users (LOWER(email));

-- A ferry belongs to the ferry operator account that created it.
-- Deleting the account removes its fleet together with every cabin and connection.
CREATE TABLE IF NOT EXISTS ferries (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    operator_id BIGINT       NOT NULL
        REFERENCES users (id) ON DELETE CASCADE,
    name        VARCHAR(120) NOT NULL,
    created_at  TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX IF NOT EXISTS ferries_operator_name_unique
    ON ferries (operator_id, LOWER(name));

-- Cabins drive capacity: a connection's available seats are the sum of the
-- place limits of all cabins belonging to its ferry.
CREATE TABLE IF NOT EXISTS cabins (
    id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    ferry_id   BIGINT         NOT NULL
        REFERENCES ferries (id) ON DELETE CASCADE,
    name       VARCHAR(120)   NOT NULL,
    places     INTEGER        NOT NULL
        CONSTRAINT cabins_places_check CHECK (places > 0),
    price      NUMERIC(10, 2) NOT NULL DEFAULT 0
        CONSTRAINT cabins_price_check CHECK (price >= 0),
    created_at TIMESTAMPTZ    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX IF NOT EXISTS cabins_ferry_name_unique
    ON cabins (ferry_id, LOWER(name));

-- A ferry connection is a single scheduled crossing: on which day and at which
-- times the vessel leaves one port and reaches another, and what the base fare
-- per passenger is.
CREATE TABLE IF NOT EXISTS connections (
    id             BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    ferry_id       BIGINT         NOT NULL
        REFERENCES ferries (id) ON DELETE CASCADE,
    departure_port VARCHAR(120)   NOT NULL,
    arrival_port   VARCHAR(120)   NOT NULL,
    departure_date DATE           NOT NULL,
    departure_time TIME           NOT NULL,
    arrival_time   TIME           NOT NULL,
    price          NUMERIC(10, 2) NOT NULL
        CONSTRAINT connections_price_check CHECK (price >= 0),
    created_at     TIMESTAMPTZ    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT connections_ports_check
        CHECK (departure_port <> arrival_port)
);

-- A vessel cannot leave the same port twice at the same moment; this also
-- keeps the seed script idempotent.
CREATE UNIQUE INDEX IF NOT EXISTS connections_ferry_departure_unique
    ON connections (ferry_id, departure_port, departure_date, departure_time);

CREATE INDEX IF NOT EXISTS connections_ferry_id_idx
    ON connections (ferry_id);

-- Supports the departure port filter on the connections page.
CREATE INDEX IF NOT EXISTS connections_departure_idx
    ON connections (departure_port, departure_date);
