-- Повторный запуск пополняет расписание на ближайшие две недели.
WITH schedule AS (
    SELECT t.id AS kind, b.id AS center,
           (((now() AT TIME ZONE 'Europe/Moscow')::date + day_offset) + visit_time)
               AT TIME ZONE 'Europe/Moscow' AS start_time
    FROM donation_types t
    CROSS JOIN blood_centers b
    CROSS JOIN generate_series(1, 14) AS day_offset
    CROSS JOIN (VALUES (time '09:00'), (time '09:30'), (time '10:30'), (time '12:00')) times(visit_time)
    WHERE b.id IN ('00000000-0000-4000-8000-000000000001', '00000000-0000-4000-8000-000000000002')
)
INSERT INTO time_slots (donation_type_id, center_id, starts_at, ends_at, capacity)
SELECT kind, center, start_time, start_time + interval '30 minutes', 2
FROM schedule
WHERE NOT EXISTS (
    SELECT 1 FROM time_slots
    WHERE donation_type_id = kind AND center_id = center AND starts_at = start_time
);
