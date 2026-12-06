USE pet_adoption_system_separated;

-- Backfill the current application states into the existing tracking tables.
-- This only inserts/updates data; it does not alter table definitions.
START TRANSACTION;

INSERT INTO adoption(application_id,pet_id,adopter_id,adoption_date,adoption_status)
SELECT aa.application_id,aa.pet_id,aa.adopter_id,aa.application_date,
 CASE aa.status
  WHEN 'Approved' THEN 'Completed'
  WHEN 'Rejected' THEN 'Rejected'
  WHEN 'Cancelled' THEN 'Cancelled'
  ELSE 'Under Review'
 END
FROM adoption_application aa
LEFT JOIN adoption a ON a.application_id=aa.application_id
WHERE a.adoption_id IS NULL;

INSERT INTO adoption_history(adoption_id,event_type,description)
SELECT a.adoption_id,
 CASE aa.status
  WHEN 'Approved' THEN 'Approved status synchronized'
  WHEN 'Rejected' THEN 'Rejected status synchronized'
  WHEN 'Cancelled' THEN 'Cancelled status synchronized'
  ELSE 'Application status synchronized'
 END,
 CONCAT('Current adoption_application status is ',aa.status,'. Earlier transition timestamps were not available to reconstruct.')
FROM adoption_application aa
JOIN adoption a ON a.application_id=aa.application_id
WHERE NOT EXISTS (
 SELECT 1 FROM adoption_history ah WHERE ah.adoption_id=a.adoption_id
);

-- Reconcile statuses edited later in phpMyAdmin or through another client.
INSERT INTO adoption_history(adoption_id,event_type,description)
SELECT a.adoption_id,
 CASE aa.status
  WHEN 'Approved' THEN 'Approved status synchronized'
  WHEN 'Rejected' THEN 'Rejected status synchronized'
  WHEN 'Cancelled' THEN 'Cancelled status synchronized'
  ELSE 'Application status synchronized'
 END,
 CONCAT('Application status is now ',aa.status,'; adoption tracking previously showed ',a.adoption_status,'. Status synchronized from adoption_application.')
FROM adoption_application aa
JOIN adoption a ON a.application_id=aa.application_id
WHERE a.adoption_status<>
 CASE aa.status WHEN 'Approved' THEN 'Completed' WHEN 'Rejected' THEN 'Rejected' WHEN 'Cancelled' THEN 'Cancelled' ELSE 'Under Review' END;

UPDATE adoption a
JOIN adoption_application aa ON aa.application_id=a.application_id
SET a.adoption_status=CASE aa.status
 WHEN 'Approved' THEN 'Completed'
 WHEN 'Rejected' THEN 'Rejected'
 WHEN 'Cancelled' THEN 'Cancelled'
 ELSE 'Under Review'
 END,
 a.adoption_date=IF(aa.status='Approved',CURDATE(),a.adoption_date)
WHERE a.adoption_status<>
 CASE aa.status WHEN 'Approved' THEN 'Completed' WHEN 'Rejected' THEN 'Rejected' WHEN 'Cancelled' THEN 'Cancelled' ELSE 'Under Review' END;

-- Approved legacy applications represent completed adoptions. Bring pet status
-- and shelter capacity back in line where the pet was still Under Review.
UPDATE shelter s
JOIN (
 SELECT p.shelter_id,COUNT(DISTINCT p.pet_id) AS adopted_count
 FROM pet p
 JOIN adoption_application aa ON aa.pet_id=p.pet_id AND aa.status='Approved'
 WHERE p.status<>'Adopted'
 GROUP BY p.shelter_id
) approved_pets ON approved_pets.shelter_id=s.shelter_id
SET s.current_capacity=GREATEST(s.current_capacity-approved_pets.adopted_count,0);

UPDATE pet p
JOIN adoption_application aa ON aa.pet_id=p.pet_id AND aa.status='Approved'
SET p.status='Adopted'
WHERE p.status<>'Adopted';

UPDATE pet p
JOIN adoption_application aa ON aa.pet_id=p.pet_id AND aa.status IN ('Rejected','Cancelled')
SET p.status='Available'
WHERE p.status='Under Review'
 AND NOT EXISTS (
  SELECT 1 FROM adoption_application active
  WHERE active.pet_id=p.pet_id
   AND active.application_id<>aa.application_id
   AND active.status IN ('Pending','Under Review')
 );

COMMIT;
