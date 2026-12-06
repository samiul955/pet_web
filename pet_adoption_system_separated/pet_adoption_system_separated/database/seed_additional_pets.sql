USE pet_adoption_system_separated;

INSERT INTO pet(shelter_id,name,species,breed,age,gender,size,activity_level,behavior,special_needs,status)
SELECT s.shelter_id,'Daisy','Dog','Australian Shepherd',3,'Female','Medium','High','Bright, active, and eager to learn','None','Available'
FROM shelter s
WHERE s.shelter_id=(SELECT MIN(shelter_id) FROM shelter WHERE name='Dhaka Animal Shelter')
 AND NOT EXISTS (SELECT 1 FROM pet WHERE name='Daisy' AND species='Dog');

INSERT INTO pet(shelter_id,name,species,breed,age,gender,size,activity_level,behavior,special_needs,status)
SELECT s.shelter_id,'Simba','Cat','Maine Coon',4,'Male','Large','Medium','Gentle, social, and enjoys company','None','Available'
FROM shelter s
WHERE s.shelter_id=(SELECT MIN(shelter_id) FROM shelter WHERE name='Dhaka Animal Shelter')
 AND NOT EXISTS (SELECT 1 FROM pet WHERE name='Simba' AND species='Cat');

UPDATE shelter s
SET current_capacity=(SELECT COUNT(*) FROM pet p WHERE p.shelter_id=s.shelter_id AND p.status NOT IN ('Adopted','Transferred'))
WHERE s.name='Dhaka Animal Shelter';
