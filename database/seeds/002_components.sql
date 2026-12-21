INSERT INTO components (code, name)
SELECT code, name FROM donation_types WHERE code <> 'combined';
