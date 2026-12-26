-- Ручной набор для демонстрации. Запускать через psql после инициализации схемы.
\set ON_ERROR_STOP on
BEGIN;
SET LOCAL TIME ZONE 'Europe/Moscow';
SELECT pg_advisory_xact_lock(73589112);
\ir seeds/007_demo_data.sql

DO $demo$
DECLARE
    profile record;
    visit record;
    today date := current_date;
    north uuid := '00000000-0000-4000-8000-000000000001';
    south uuid := '00000000-0000-4000-8000-000000000002';
    person uuid;
    plan_type uuid;
    kind uuid;
    center uuid;
    slot uuid;
    booking uuid;
    donation uuid;
    recipient uuid;
    day date;
    starts timestamptz;
BEGIN
    FOR profile IN SELECT * FROM (VALUES
        (1, 'demo.blood@example.org', '$2y$10$0gt0ooTdyGU3/c5pOjb9XuEG.Ee1iVV8FRHxit3APqcFtTTZ7Xk5O',
         'Соколов', 'Андрей', 'Игоревич', DATE '1984-05-17', 'male', 181, 82, 'whole_blood', true, true),
        (2, 'demo.plasma@example.org', '$2y$10$Z3cH1J/PGDEK0qXDOrYc5e1SP/iZ0gHZKBPpWdWkH55/GY962GvZS',
         'Орлова', 'Марина', 'Олеговна', DATE '1994-11-03', 'female', 168, 63, 'plasma', false, false),
        (3, 'demo.visit@example.org', '$2y$10$bPF9kondxysgN9bh0jlKzu/RDDJ6vgMY4IO16AlvY73ItSTGlw7FG',
         'Ким', 'Алексей', NULL, DATE '2002-02-20', 'male', NULL, NULL, 'platelets', true, true)
    ) AS p(n, email, hash, surname, first_name, middle_name, born, sex, height, weight, plan, adaptive, notify)
    LOOP
        person := ('de000000-0000-4000-8000-00000000000' || profile.n)::uuid;
        SELECT id INTO STRICT plan_type FROM donation_types WHERE code = profile.plan;
        INSERT INTO donors (id, email, password_hash, last_name, first_name, middle_name, birth_date,
                            sex, height_cm, weight_kg, planned_donation_type_id, guide_adaptive, notify_interval_end)
        VALUES (person, profile.email, profile.hash, profile.surname, profile.first_name, profile.middle_name,
                profile.born, profile.sex, profile.height, profile.weight, plan_type, profile.adaptive, profile.notify)
        ON CONFLICT (id) DO NOTHING;
        IF NOT FOUND THEN
            RAISE NOTICE 'Учебный профиль % уже создан, пропускаем', person;
            CONTINUE;
        END IF;

        -- У третьего донора сначала есть будущая заявка. Позднее внесение факта
        -- сдачи запустит штатную отмену и создаст непрочитанное уведомление.
        -- У первого будущую заявку оформляем после загрузки истории.
        FOR visit IN
            SELECT * FROM (
                SELECT i AS step, 'whole_blood' AS code, 80 + (19-i)*95 AS days_ago, 450 AS ml
                FROM generate_series(1,19) i WHERE profile.n = 1
                UNION ALL
                SELECT * FROM (VALUES (1,'plasma',400,550), (2,'red_cells',285,360),
                    (3,'plasma',210,600), (4,'combined',75,450), (5,'plasma',22,500)) h
                WHERE profile.n = 2
                UNION ALL
                SELECT 1, 'platelets', 2, 220 WHERE profile.n = 3
                UNION ALL
                SELECT CASE profile.n WHEN 3 THEN 0 ELSE 20 END, 'booking', -5, 0 WHERE profile.n IN (1,3)
            ) history ORDER BY step
        LOOP
            day := today - visit.days_ago;
            IF visit.code = 'booking' THEN
                SELECT s.id INTO STRICT slot FROM time_slots s
                WHERE s.center_id = north AND s.donation_type_id = plan_type AND s.is_open
                  AND s.starts_at::date BETWEEN day AND today + 14
                  AND s.capacity > (SELECT count(*) FROM appointments a WHERE a.slot_id = s.id AND NOT a.is_cancelled)
                ORDER BY s.starts_at, s.id LIMIT 1 FOR UPDATE;
                INSERT INTO appointments (donor_id, slot_id) VALUES (person, slot) RETURNING id INTO booking;
                INSERT INTO notifications (donor_id, notification_type_id, appointment_id, donation_type_id,
                                           event_key, body, created_at, read_at)
                SELECT person, nt.id, booking, plan_type, 'appointment:' || booking,
                       format('Вы записаны на донацию: %s · %s · %s МСК.', t.name, b.name,
                              to_char(s.starts_at, 'DD.MM.YYYY HH24:MI')),
                       now() - interval '1 hour', now() - interval '30 minutes'
                FROM time_slots s JOIN blood_centers b ON b.id = s.center_id
                JOIN donation_types t ON t.id = s.donation_type_id
                JOIN notification_types nt ON nt.code = 'appointment' WHERE s.id = slot;
                CONTINUE;
            END IF;

            center := CASE WHEN visit.step % 2 = 0 THEN south ELSE north END;
            SELECT id INTO STRICT kind FROM donation_types WHERE code = visit.code;
            booking := NULL;
            IF visit.step = 1 AND profile.n <> 3 THEN
                starts := day + time '08:15';
                INSERT INTO time_slots (center_id, donation_type_id, starts_at, ends_at, capacity, is_open)
                VALUES (center, kind, starts, starts + interval '30 minutes', 1, false) RETURNING id INTO slot;
                INSERT INTO appointments (donor_id, slot_id) VALUES (person, slot) RETURNING id INTO booking;
            END IF;
            INSERT INTO donations (donor_id, appointment_id, donation_type_id, center_id, donation_date, is_unpaid)
            VALUES (person, booking, kind, center, day,
                    CASE WHEN profile.n = 2 AND visit.step = 3 THEN 'paid' ELSE 'unpaid' END)
            RETURNING id INTO donation;
            INSERT INTO donation_components (donation_id, component_id, volume_ml, unit_count)
            SELECT donation, id, visit.ml, CASE WHEN visit.code = 'red_cells' THEN 2 END
            FROM components WHERE code = CASE visit.code WHEN 'combined' THEN 'plasma' ELSE visit.code END;
            IF visit.code = 'combined' THEN
                INSERT INTO donation_components (donation_id, component_id, volume_ml)
                SELECT donation, id, 200 FROM components WHERE code = 'platelets';
            END IF;
            IF profile.n <> 3 THEN
                INSERT INTO recipients (anonymous_key) VALUES ('demo-donor-' || profile.n || '-recipient-' || (visit.step % 3))
                ON CONFLICT (anonymous_key) DO UPDATE SET anonymous_key = EXCLUDED.anonymous_key RETURNING id INTO recipient;
                INSERT INTO donation_recipients VALUES (donation, recipient);
            END IF;
        END LOOP;

        IF profile.n IN (2,3) THEN
            INSERT INTO donor_deferrals (donor_id, deferral_type, reason, starts_on, ends_on)
            VALUES (person, 'temporary', 'Временный медицинский отвод',
                    today - CASE profile.n WHEN 2 THEN 60 ELSE 1 END,
                    today + CASE profile.n WHEN 2 THEN -45 ELSE 21 END);
        END IF;
    END LOOP;
END
$demo$;
COMMIT;
