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
