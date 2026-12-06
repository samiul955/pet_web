USE pet_adoption_system_separated;

-- Create the default (no filters, accepts special needs) preference row for
-- existing adopter profiles that do not have one yet. Safe to run repeatedly.
INSERT INTO adopter_preference(adopter_id)
SELECT a.adopter_id
FROM adopter a
LEFT JOIN adopter_preference ap ON ap.adopter_id=a.adopter_id
WHERE ap.preference_id IS NULL;
