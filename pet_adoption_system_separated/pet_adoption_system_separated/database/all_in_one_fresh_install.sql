-- PetCare all-in-one SQL installer for a FRESH database only.
-- Importing this file creates the schema and applies the data/workflow setup below.
-- Do not import it into an existing PetCare database; database.sql creates tables without IF NOT EXISTS.
-- Existing website and source SQL files are not modified by this installer.
-- The legacy align_er_diagram.sql migration is intentionally excluded; it can alter constraints on older databases.
-- Retired upgrade_pet_catalog.sql and upgrade_pet_photos.sql contain no active SQL operations.
-- seed_pet_care_demo_records.php is PHP, not SQL, and inserts unverified demo records; it is not run here.

-- 1. Base database schema and starter pets
CREATE DATABASE IF NOT EXISTS pet_adoption_system_separated;
USE pet_adoption_system_separated;

CREATE TABLE `user`(
 user_id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(120) NOT NULL UNIQUE,
 phone VARCHAR(30),
 password VARCHAR(255) NOT NULL,
 role ENUM('Admin','Adopter','Shelter_Staff','Veterinarian') DEFAULT 'Adopter',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 status ENUM('Active','Inactive') DEFAULT 'Active'
);

CREATE TABLE adopter(
 adopter_id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNIQUE NOT NULL,
 FOREIGN KEY(user_id) REFERENCES `user`(user_id) ON DELETE CASCADE
);

CREATE TABLE shelter(
 shelter_id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 address VARCHAR(255),
 max_capacity INT NOT NULL,
 current_capacity INT DEFAULT 0
);

CREATE TABLE shelter_staff(
 staff_id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNIQUE NOT NULL,
 shelter_id INT NOT NULL,
 position VARCHAR(100),
 FOREIGN KEY(user_id) REFERENCES `user`(user_id),
 FOREIGN KEY(shelter_id) REFERENCES shelter(shelter_id)
);

CREATE TABLE veterinarian(
 vet_id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNIQUE NOT NULL,
 license_number VARCHAR(100) UNIQUE,
 specialization VARCHAR(100),
 FOREIGN KEY(user_id) REFERENCES `user`(user_id)
);

CREATE TABLE pet(
 pet_id INT AUTO_INCREMENT PRIMARY KEY,
 shelter_id INT NOT NULL,
 name VARCHAR(100) NOT NULL,
 species VARCHAR(50) NOT NULL,
 breed VARCHAR(100),
 age INT,
 gender VARCHAR(20),
 size VARCHAR(30),
 activity_level VARCHAR(30),
 behavior VARCHAR(255),
 special_needs VARCHAR(255),
 status ENUM('Available','Under Review','Reserved','Adopted','Transferred','Medical Treatment','Returned') DEFAULT 'Available',
 FOREIGN KEY(shelter_id) REFERENCES shelter(shelter_id)
);

CREATE TABLE adoption_application(
 application_id INT AUTO_INCREMENT PRIMARY KEY,
 adopter_id INT NOT NULL,
 pet_id INT NOT NULL,
 application_date DATE NOT NULL,
 status ENUM('Pending','Under Review','Approved','Rejected','Cancelled') DEFAULT 'Pending',
 reviewed_by INT NULL,
 FOREIGN KEY(adopter_id) REFERENCES adopter(adopter_id),
 FOREIGN KEY(pet_id) REFERENCES pet(pet_id),
 FOREIGN KEY(reviewed_by) REFERENCES `user`(user_id)
);

CREATE TABLE adoption(
 adoption_id INT AUTO_INCREMENT PRIMARY KEY,
 application_id INT UNIQUE NOT NULL,
 pet_id INT NOT NULL,
 adopter_id INT NOT NULL,
 adoption_date DATE NOT NULL,
 adoption_status VARCHAR(50),
 FOREIGN KEY(application_id) REFERENCES adoption_application(application_id),
 FOREIGN KEY(pet_id) REFERENCES pet(pet_id),
 FOREIGN KEY(adopter_id) REFERENCES adopter(adopter_id)
);

CREATE TABLE adoption_history(
 history_id INT AUTO_INCREMENT PRIMARY KEY,
 adoption_id INT NOT NULL,
 event_type VARCHAR(100),
 event_date DATETIME DEFAULT CURRENT_TIMESTAMP,
 description TEXT,
 FOREIGN KEY(adoption_id) REFERENCES adoption(adoption_id)
);

CREATE TABLE medical_record(
 record_id INT AUTO_INCREMENT PRIMARY KEY,
 pet_id INT NOT NULL,
 vet_id INT NOT NULL,
 diagnosis TEXT,
 treatment TEXT,
 medical_date DATE,
 FOREIGN KEY(pet_id) REFERENCES pet(pet_id),
 FOREIGN KEY(vet_id) REFERENCES veterinarian(vet_id)
);

CREATE TABLE vaccination(
 vaccination_id INT AUTO_INCREMENT PRIMARY KEY,
 pet_id INT NOT NULL,
 vet_id INT NOT NULL,
 vaccine_name VARCHAR(120),
 vaccination_date DATE,
 next_due_date DATE,
 FOREIGN KEY(pet_id) REFERENCES pet(pet_id),
 FOREIGN KEY(vet_id) REFERENCES veterinarian(vet_id)
);

CREATE TABLE rescue_organization(
 organization_id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150),
 phone VARCHAR(30),
 email VARCHAR(120),
 address VARCHAR(255)
);

CREATE TABLE rescue_record(
 rescue_id INT AUTO_INCREMENT PRIMARY KEY,
 pet_id INT NOT NULL,
 organization_id INT NOT NULL,
 rescue_date DATE,
 rescue_location VARCHAR(255),
 condition_found TEXT,
 FOREIGN KEY(pet_id) REFERENCES pet(pet_id),
 FOREIGN KEY(organization_id) REFERENCES rescue_organization(organization_id)
);

CREATE TABLE pet_transfer(
 transfer_id INT AUTO_INCREMENT PRIMARY KEY,
 pet_id INT NOT NULL,
 from_shelter_id INT NOT NULL,
 to_shelter_id INT NOT NULL,
 transfer_date DATETIME DEFAULT CURRENT_TIMESTAMP,
 reason TEXT,
 status VARCHAR(50),
 FOREIGN KEY(pet_id) REFERENCES pet(pet_id),
 FOREIGN KEY(from_shelter_id) REFERENCES shelter(shelter_id),
 FOREIGN KEY(to_shelter_id) REFERENCES shelter(shelter_id)
);

CREATE TABLE adopter_preference(
 preference_id INT AUTO_INCREMENT PRIMARY KEY,
 adopter_id INT NOT NULL UNIQUE,
 preferred_species VARCHAR(50),
 preferred_breed VARCHAR(100),
 min_age INT,
 max_age INT,
 preferred_size VARCHAR(30),
 preferred_activity_level VARCHAR(30),
 accepts_special_needs BOOLEAN DEFAULT TRUE,
 FOREIGN KEY(adopter_id) REFERENCES adopter(adopter_id)
);

CREATE TABLE pet_status_history(
 status_history_id INT AUTO_INCREMENT PRIMARY KEY,
 pet_id INT NOT NULL,
 old_status VARCHAR(50),
 new_status VARCHAR(50),
 changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 changed_by INT,
 FOREIGN KEY(pet_id) REFERENCES pet(pet_id),
 FOREIGN KEY(changed_by) REFERENCES `user`(user_id)
);

CREATE TABLE notification(
 notification_id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 message TEXT,
 type VARCHAR(50),
 is_read BOOLEAN DEFAULT FALSE,
 created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES `user`(user_id)
);

INSERT INTO shelter(name,address,max_capacity,current_capacity) VALUES
('Dhaka Animal Shelter','Dhaka, Bangladesh',100,0);

INSERT INTO pet(shelter_id,name,species,breed,age,gender,size,activity_level,behavior,special_needs,status) VALUES
(1,'Max','Dog','Labrador',3,'Male','Large','High','Friendly and playful','None','Available'),
(1,'Bella','Dog','Golden Retriever',4,'Female','Large','Medium','Gentle and affectionate','None','Available'),
(1,'Coco','Dog','Beagle',0,'Female','Small','High','Curious and cheerful','None','Available'),
(1,'Rocky','Dog','German Shepherd',8,'Male','Large','Medium','Loyal and calm','None','Available'),
(1,'Luna','Cat','Persian',2,'Female','Small','Medium','Calm and affectionate','None','Available'),
(1,'Milo','Cat','Domestic Shorthair',0,'Male','Small','High','Playful and curious','None','Available'),
(1,'Nala','Cat','Siamese',3,'Female','Small','High','Social and talkative','None','Available'),
(1,'Oliver','Cat','British Shorthair',9,'Male','Medium','Low','Gentle and easygoing','None','Available');

INSERT INTO pet(shelter_id,name,species,breed,age,gender,size,activity_level,behavior,special_needs,status) VALUES
(1,'Daisy','Dog','Australian Shepherd',3,'Female','Medium','High','Bright, active, and eager to learn','None','Available'),
(1,'Simba','Cat','Maine Coon',4,'Male','Large','Medium','Gentle, social, and enjoys company','None','Available');

UPDATE shelter s
SET current_capacity=(SELECT COUNT(*) FROM pet p WHERE p.shelter_id=s.shelter_id AND p.status NOT IN ('Adopted','Transferred'));


-- 2. Adoption workflow procedures and triggers
USE pet_adoption_system_separated;

-- Keep adoption tracking in sync whether a status changes through the site,
-- the review procedure, or an authorized direct update in MySQL.
DROP TRIGGER IF EXISTS adoption_application_before_update;
DROP TRIGGER IF EXISTS adoption_application_after_insert;
DROP TRIGGER IF EXISTS adoption_application_after_update;
DELIMITER $$

CREATE TRIGGER adoption_application_before_update
BEFORE UPDATE ON adoption_application
FOR EACH ROW
BEGIN
 IF OLD.status IN ('Approved','Rejected','Cancelled') AND NEW.status<>OLD.status THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='A finalized adoption application cannot be changed to another status.';
 END IF;
END$$

CREATE TRIGGER adoption_application_after_insert
AFTER INSERT ON adoption_application
FOR EACH ROW
BEGIN
 DECLARE v_adoption_id INT;
 DECLARE v_pet_status VARCHAR(50);
 DECLARE v_shelter_id INT;
 DECLARE v_active_count INT DEFAULT 0;
 DECLARE v_pet_name VARCHAR(100);

 SELECT status,shelter_id,name INTO v_pet_status,v_shelter_id,v_pet_name
 FROM pet WHERE pet_id=NEW.pet_id FOR UPDATE;

 INSERT INTO adoption(application_id,pet_id,adopter_id,adoption_date,adoption_status)
 VALUES(NEW.application_id,NEW.pet_id,NEW.adopter_id,
  IF(NEW.status='Approved',CURDATE(),NEW.application_date),
  CASE NEW.status WHEN 'Approved' THEN 'Completed' WHEN 'Rejected' THEN 'Rejected' WHEN 'Cancelled' THEN 'Cancelled' ELSE 'Under Review' END);
 SET v_adoption_id=LAST_INSERT_ID();

 INSERT INTO adoption_history(adoption_id,event_type,description)
 VALUES(v_adoption_id,
  CASE NEW.status WHEN 'Approved' THEN 'Adoption approved' WHEN 'Rejected' THEN 'Application rejected' WHEN 'Cancelled' THEN 'Application cancelled' ELSE 'Application submitted' END,
  CONCAT('Application created with status ',NEW.status,'.'));
 INSERT INTO notification(user_id,message,type)
 SELECT ad.user_id,CONCAT('Your application for ',v_pet_name,' was submitted and is waiting for shelter review.'),'Adoption'
 FROM adopter ad WHERE ad.adopter_id=NEW.adopter_id;

 IF NEW.status IN ('Pending','Under Review') AND v_pet_status='Available' THEN
  UPDATE pet SET status='Under Review' WHERE pet_id=NEW.pet_id;
  INSERT INTO pet_status_history(pet_id,old_status,new_status,changed_by)
  VALUES(NEW.pet_id,'Available','Under Review',NEW.reviewed_by);
 ELSEIF NEW.status='Approved' AND v_pet_status<>'Adopted' THEN
  UPDATE pet SET status='Adopted' WHERE pet_id=NEW.pet_id;
  UPDATE shelter SET current_capacity=GREATEST(current_capacity-1,0) WHERE shelter_id=v_shelter_id;
  INSERT INTO pet_status_history(pet_id,old_status,new_status,changed_by)
  VALUES(NEW.pet_id,v_pet_status,'Adopted',NEW.reviewed_by);
 ELSEIF NEW.status IN ('Rejected','Cancelled') AND v_pet_status='Under Review' THEN
  SELECT COUNT(*) INTO v_active_count FROM adoption_application
  WHERE pet_id=NEW.pet_id AND status IN ('Pending','Under Review');
  IF v_active_count=0 THEN
   UPDATE pet SET status='Available' WHERE pet_id=NEW.pet_id;
   INSERT INTO pet_status_history(pet_id,old_status,new_status,changed_by)
   VALUES(NEW.pet_id,'Under Review','Available',NEW.reviewed_by);
  END IF;
 END IF;
END$$

CREATE TRIGGER adoption_application_after_update
AFTER UPDATE ON adoption_application
FOR EACH ROW
BEGIN
 DECLARE v_adoption_id INT;
 DECLARE v_pet_status VARCHAR(50);
 DECLARE v_shelter_id INT;
 DECLARE v_active_count INT DEFAULT 0;
 DECLARE v_pet_name VARCHAR(100);

 IF NEW.status<>OLD.status THEN
  SELECT status,shelter_id,name INTO v_pet_status,v_shelter_id,v_pet_name
  FROM pet WHERE pet_id=NEW.pet_id FOR UPDATE;

  INSERT INTO adoption(application_id,pet_id,adopter_id,adoption_date,adoption_status)
  VALUES(NEW.application_id,NEW.pet_id,NEW.adopter_id,
   IF(NEW.status='Approved',CURDATE(),NEW.application_date),
   CASE NEW.status WHEN 'Approved' THEN 'Completed' WHEN 'Rejected' THEN 'Rejected' WHEN 'Cancelled' THEN 'Cancelled' ELSE 'Under Review' END)
  ON DUPLICATE KEY UPDATE
   adoption_status=VALUES(adoption_status),
   adoption_date=IF(NEW.status='Approved',CURDATE(),adoption.adoption_date);

  SELECT adoption_id INTO v_adoption_id FROM adoption WHERE application_id=NEW.application_id;
  INSERT INTO adoption_history(adoption_id,event_type,description)
  VALUES(v_adoption_id,
   CASE NEW.status WHEN 'Approved' THEN 'Adoption approved' WHEN 'Rejected' THEN 'Application rejected' WHEN 'Cancelled' THEN 'Application cancelled' WHEN 'Pending' THEN IF(OLD.status='Under Review','Status corrected to Pending','Application submitted') ELSE 'Application entered review' END,
   CONCAT('Application status changed from ',OLD.status,' to ',NEW.status,
    IF(NEW.reviewed_by IS NULL,'.',CONCAT(' by shelter staff user ',NEW.reviewed_by,'.'))));
  INSERT INTO notification(user_id,message,type)
  SELECT ad.user_id,
   CONCAT('Your application for ',v_pet_name,' is now ',NEW.status,'.'),
   'Adoption'
  FROM adopter ad WHERE ad.adopter_id=NEW.adopter_id;

  IF NEW.status IN ('Pending','Under Review') AND v_pet_status='Available' THEN
   UPDATE pet SET status='Under Review' WHERE pet_id=NEW.pet_id;
   INSERT INTO pet_status_history(pet_id,old_status,new_status,changed_by)
   VALUES(NEW.pet_id,'Available','Under Review',NEW.reviewed_by);
  ELSEIF NEW.status='Approved' AND v_pet_status<>'Adopted' THEN
   UPDATE pet SET status='Adopted' WHERE pet_id=NEW.pet_id;
   UPDATE shelter SET current_capacity=GREATEST(current_capacity-1,0) WHERE shelter_id=v_shelter_id;
   INSERT INTO pet_status_history(pet_id,old_status,new_status,changed_by)
   VALUES(NEW.pet_id,v_pet_status,'Adopted',NEW.reviewed_by);
  ELSEIF NEW.status IN ('Rejected','Cancelled') AND v_pet_status='Under Review' THEN
   SELECT COUNT(*) INTO v_active_count FROM adoption_application
   WHERE pet_id=NEW.pet_id AND status IN ('Pending','Under Review');
   IF v_active_count=0 THEN
    UPDATE pet SET status='Available' WHERE pet_id=NEW.pet_id;
    INSERT INTO pet_status_history(pet_id,old_status,new_status,changed_by)
    VALUES(NEW.pet_id,'Under Review','Available',NEW.reviewed_by);
   END IF;
  END IF;
 END IF;
END$$

DROP PROCEDURE IF EXISTS review_adoption_application;
CREATE PROCEDURE review_adoption_application(
 IN p_application_id INT,
 IN p_staff_id INT,
 IN p_decision VARCHAR(20)
)
BEGIN
 DECLARE v_pet_id INT;
 DECLARE v_adopter_id INT;
 DECLARE v_shelter_id INT;
 DECLARE v_application_status VARCHAR(30);
 DECLARE v_pet_status VARCHAR(30);
 DECLARE v_staff_user_id INT;
 DECLARE v_pet_name VARCHAR(100);
 DECLARE v_not_found BOOLEAN DEFAULT FALSE;

 DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_not_found=TRUE;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION
 BEGIN
  ROLLBACK;
  RESIGNAL;
 END;

 IF p_decision IS NULL OR p_decision NOT IN ('Approved','Rejected') THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Decision must be Approved or Rejected.';
 END IF;

 START TRANSACTION;
 SELECT aa.pet_id,aa.adopter_id,aa.status,p.status,p.shelter_id,p.name
 INTO v_pet_id,v_adopter_id,v_application_status,v_pet_status,v_shelter_id,v_pet_name
 FROM adoption_application aa JOIN pet p ON p.pet_id=aa.pet_id
 WHERE aa.application_id=p_application_id FOR UPDATE;
 IF v_not_found THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Adoption application not found.';
 END IF;

 SET v_not_found=FALSE;
 SELECT user_id INTO v_staff_user_id FROM shelter_staff
 WHERE staff_id=p_staff_id AND shelter_id=v_shelter_id FOR UPDATE;
 IF v_not_found THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Shelter staff member is not assigned to this pet shelter.';
 END IF;

 IF v_application_status NOT IN ('Pending','Under Review') THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='This application has already been reviewed or cancelled.';
 END IF;
 IF v_pet_status<>'Under Review' THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='The pet is not awaiting an application decision.';
 END IF;

 UPDATE adoption_application SET status=p_decision,reviewed_by=v_staff_user_id
 WHERE application_id=p_application_id;

 COMMIT;
END$$

DELIMITER ;


-- 3. Backfill default preferences for any adopters in the fresh schema
USE pet_adoption_system_separated;

-- Create the default (no filters, accepts special needs) preference row for
-- existing adopter profiles that do not have one yet. Safe to run repeatedly.
INSERT INTO adopter_preference(adopter_id)
SELECT a.adopter_id
FROM adopter a
LEFT JOIN adopter_preference ap ON ap.adopter_id=a.adopter_id
WHERE ap.preference_id IS NULL;


-- 4. Add optional sample pets if they are not already present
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


-- 5. Reconcile adoption tracking rows if any were inserted above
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
