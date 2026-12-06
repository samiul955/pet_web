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
