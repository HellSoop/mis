BEGIN;

CREATE TABLE donation_types (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    code text NOT NULL UNIQUE,
    name text NOT NULL
);

CREATE TABLE components (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    code text NOT NULL UNIQUE,
    name text NOT NULL
);

CREATE TABLE notification_types (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    code text NOT NULL UNIQUE,
    name text NOT NULL
);

CREATE TABLE donors (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    planned_donation_type_id uuid REFERENCES donation_types,
    email text NOT NULL UNIQUE,
    password_hash text NOT NULL,
    last_name text NOT NULL,
    first_name text NOT NULL,
    middle_name text,
    birth_date date NOT NULL,
    sex text NOT NULL,
    height_cm numeric(5,2) CHECK (height_cm > 0),
    weight_kg numeric(5,2) CHECK (weight_kg > 0),
    guide_adaptive boolean NOT NULL DEFAULT true,
    notify_interval_end boolean NOT NULL DEFAULT true
);

CREATE TABLE user_sessions (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    donor_id uuid NOT NULL REFERENCES donors ON DELETE CASCADE,
    token_hash text NOT NULL UNIQUE,
    created_at timestamptz NOT NULL DEFAULT now(),
    last_seen_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT user_sessions_check_activity CHECK (created_at <= last_seen_at)
);

CREATE INDEX user_sessions_donor_idx ON user_sessions (donor_id);
CREATE INDEX user_sessions_created_idx ON user_sessions (created_at);
CREATE INDEX user_sessions_seen_idx ON user_sessions (last_seen_at);

CREATE TABLE donor_deferrals (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    donor_id uuid NOT NULL REFERENCES donors,
    deferral_type text NOT NULL,
    reason text NOT NULL,
    starts_on date NOT NULL,
    ends_on date,
    revoked_from date,
    CHECK (ends_on >= starts_on)
);

CREATE INDEX donor_deferrals_donor_idx ON donor_deferrals (donor_id, starts_on);

CREATE TABLE blood_centers (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    name text NOT NULL,
    address text NOT NULL,
    is_active boolean NOT NULL DEFAULT true
);

CREATE TABLE time_slots (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    donation_type_id uuid NOT NULL REFERENCES donation_types,
    center_id uuid NOT NULL REFERENCES blood_centers,
    starts_at timestamptz NOT NULL,
    ends_at timestamptz NOT NULL,
    capacity integer NOT NULL CHECK (capacity > 0),
    is_open boolean NOT NULL DEFAULT true,
    CHECK (ends_at > starts_at)
);

CREATE INDEX time_slots_available_idx ON time_slots (donation_type_id, center_id, starts_at)
    WHERE is_open;

CREATE TABLE appointments (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    donor_id uuid NOT NULL REFERENCES donors,
    slot_id uuid NOT NULL REFERENCES time_slots,
    is_cancelled boolean NOT NULL DEFAULT false,
    UNIQUE (id, donor_id)
);

CREATE INDEX appointments_donor_idx ON appointments (donor_id) WHERE NOT is_cancelled;
CREATE INDEX appointments_slot_idx ON appointments (slot_id) WHERE NOT is_cancelled;

CREATE TABLE donations (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    donor_id uuid NOT NULL REFERENCES donors,
    appointment_id uuid UNIQUE,
    donation_type_id uuid NOT NULL REFERENCES donation_types,
    center_id uuid NOT NULL REFERENCES blood_centers,
    donation_date date NOT NULL,
    is_unpaid text NOT NULL,
    FOREIGN KEY (appointment_id, donor_id) REFERENCES appointments (id, donor_id)
);

CREATE INDEX donations_history_idx ON donations (donor_id, donation_date DESC);

CREATE TABLE donation_components (
    donation_id uuid NOT NULL REFERENCES donations ON DELETE CASCADE,
    component_id uuid NOT NULL REFERENCES components,
    volume_ml numeric(7,2) NOT NULL CHECK (volume_ml > 0),
    unit_count smallint CHECK (unit_count > 0),
    PRIMARY KEY (donation_id, component_id)
);

CREATE TABLE recipients (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    anonymous_key text NOT NULL UNIQUE
);

CREATE TABLE donation_recipients (
    donation_id uuid NOT NULL REFERENCES donations ON DELETE CASCADE,
    recipient_id uuid NOT NULL REFERENCES recipients,
    PRIMARY KEY (donation_id, recipient_id)
);

CREATE TABLE notifications (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    donor_id uuid NOT NULL REFERENCES donors,
    notification_type_id uuid NOT NULL REFERENCES notification_types,
    appointment_id uuid,
    donation_type_id uuid REFERENCES donation_types,
    event_key text NOT NULL,
    body text NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    read_at timestamptz,
    UNIQUE (donor_id, event_key),
    FOREIGN KEY (appointment_id, donor_id) REFERENCES appointments (id, donor_id)
);

CREATE INDEX notifications_feed_idx ON notifications (donor_id, created_at DESC);

CREATE TABLE guide_sections (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    name text NOT NULL UNIQUE
);

CREATE TABLE guide_articles (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    section_id uuid REFERENCES guide_sections,
    title text NOT NULL,
    body_html text NOT NULL,
    is_published boolean NOT NULL DEFAULT false,
    details_article_id uuid REFERENCES guide_articles
);

CREATE TABLE guide_conditions (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    code text NOT NULL UNIQUE
);

CREATE TABLE guide_collections (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    code text NOT NULL UNIQUE
);

CREATE TABLE guide_collection_articles (
    collection_id uuid NOT NULL REFERENCES guide_collections ON DELETE CASCADE,
    article_id uuid NOT NULL REFERENCES guide_articles ON DELETE CASCADE,
    sort_order integer NOT NULL,
    PRIMARY KEY (collection_id, article_id)
);

CREATE TABLE guide_article_filters (
    article_id uuid NOT NULL REFERENCES guide_articles ON DELETE CASCADE,
    condition_id uuid NOT NULL REFERENCES guide_conditions,
    PRIMARY KEY (article_id, condition_id)
);

CREATE TABLE guide_article_priorities (
    article_id uuid NOT NULL REFERENCES guide_articles ON DELETE CASCADE,
    condition_id uuid NOT NULL REFERENCES guide_conditions,
    priority_value integer NOT NULL,
    PRIMARY KEY (article_id, condition_id)
);

\ir seeds/001_donation_types.sql
\ir seeds/002_components.sql
\ir seeds/003_notification_types.sql
\ir seeds/004_guide_conditions.sql
\ir seeds/005_guide_articles.sql
\ir seeds/006_blood_centers.sql
\ir seeds/007_demo_data.sql

CREATE FUNCTION cancel_other_appointments() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    -- При записи на донацию сервис блокирует ту же строку донора.
    PERFORM 1 FROM donors WHERE id = NEW.donor_id FOR NO KEY UPDATE;

    WITH cancelled AS (
        UPDATE appointments AS a
        SET is_cancelled = true
        FROM time_slots AS s
        WHERE a.donor_id = NEW.donor_id
          AND a.slot_id = s.id
          AND NOT a.is_cancelled
          AND s.ends_at > statement_timestamp()
          AND a.id IS DISTINCT FROM NEW.appointment_id
          AND NOT EXISTS (SELECT 1 FROM donations WHERE appointment_id = a.id)
        RETURNING a.id, s.donation_type_id, s.center_id, s.starts_at
    )
    INSERT INTO notifications (
        donor_id, notification_type_id, appointment_id, donation_type_id, event_key, body
    )
    SELECT NEW.donor_id,
           (SELECT id FROM notification_types WHERE code = 'cancellation'),
           c.id, c.donation_type_id, 'cancellation:' || c.id,
           format('Запись на %s (%s, %s) отменена, так как поступили сведения о донации. Выберите новое время на главной странице.',
                  to_char(c.starts_at AT TIME ZONE 'Europe/Moscow', 'DD.MM.YYYY HH24:MI'),
                  t.name, b.name)
    FROM cancelled AS c
    JOIN donation_types AS t ON t.id = c.donation_type_id
    JOIN blood_centers AS b ON b.id = c.center_id;

    RETURN NEW;
END;
$$;

CREATE TRIGGER donations_cancel_other_appointments
AFTER INSERT ON donations
FOR EACH ROW EXECUTE FUNCTION cancel_other_appointments();

COMMIT;
