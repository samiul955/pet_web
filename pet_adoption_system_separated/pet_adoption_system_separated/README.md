# PetCare Adoption System

## Run with XAMPP

1. Put the project folder in `C:\xampp\htdocs\pet_adoption_system`.
2. Start Apache and MySQL.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. In phpMyAdmin, import `database/database.sql` first. It creates and selects `pet_adoption_system_separated`, creates all tables, and inserts the ten demo pets. Do not start with `align_er_diagram.sql` on a fresh install.
5. Then select `pet_adoption_system_separated` in phpMyAdmin and import `database/adoption_workflow.sql` to install the adoption review procedure and status-sync triggers. For an existing database, import `database/sync_adoption_tracking.sql` once to reconcile current application rows. The PHP app connects to this exact database name.
6. For an older PetCare database, back it up, select that database in phpMyAdmin, and import `database/align_er_diagram.sql` before `database/adoption_workflow.sql`. The alignment script uses the selected database and can be rerun for the changes it manages. If you have a partially created database with missing core tables, use a fresh database for `database/database.sql` instead of trying to repair it with the alignment script.
7. Open `http://localhost/pet_adoption_system_separated/index.html` (or the actual folder name you placed under `htdocs`).

The current schema follows the supplied entity relationship diagram. The old catalog and photo upgrade scripts are retired because `category` and `image_path` are not fields in that diagram.

## Pet catalog

The catalog displays age categories derived from the `pet.age` field. Sample photos are selected by the browser for the sample pets; image paths are not stored in the database because they are not part of the supplied diagram.

### Sample photo credits

These sample photographs are from Wikimedia Commons. The local files are resized versions; credit and license details are available on each source page.

| Sample pet | Photo credit | Source and license |
| --- | --- | --- |
| Max — Labrador | Skansken | [Wikimedia Commons file page](https://commons.wikimedia.org/wiki/File:Labrador_Retriever_-_Yellow.JPG) |
| Bella — Golden Retriever | Dietmar Rabich | [Wikimedia Commons file page](https://commons.wikimedia.org/wiki/File:D%C3%BClmen,_Hausd%C3%BClmen,_Golden_Retriever_--_2022_--_5945.jpg) |
| Coco — Beagle | Trougnouf (Benoit Brummer) | [Wikimedia Commons file page](https://commons.wikimedia.org/wiki/File:Beagle_in_Viroinval_(DSC04556).jpg) |
| Rocky — German Shepherd | Jakub Hałun | [Wikimedia Commons file page](https://commons.wikimedia.org/wiki/File:20110425_German_Shepherd_Dog_8505.jpg) |
| Luna — Persian | SeleneYang | [Wikimedia Commons file page](https://commons.wikimedia.org/wiki/File:Gato_persa_escalera.jpg) |
| Milo — Domestic Shorthair | Creator listed on Commons | [Wikimedia Commons file page (CC0 1.0)](https://commons.wikimedia.org/wiki/File:Domestic_shorthair_cat_portrait_in_grass.jpg) |
| Nala — Siamese | Felinlove | [Wikimedia Commons file page](https://commons.wikimedia.org/wiki/File:Siamese_cat,_female.jpg) |
| Oliver — British Shorthair | Jakub Hałun | [Wikimedia Commons file page](https://commons.wikimedia.org/wiki/File:20170604_kot_na_wystawie_w_Krakowie_7971.jpg) |

The local JPEGs are resized copies of the source images. Each linked Commons page identifies the applicable license and terms; keep these credits and follow those terms if redistributing the photos. The eight original photos are stored locally.

| Additional pet | Photo credit | Source and license |
| --- | --- | --- |
| Daisy — Australian Shepherd | ReignMan | [Wikimedia Commons file page](https://commons.wikimedia.org/wiki/File:Australian_shepherd.jpg) |
| Simba — Maine Coon | CupcakePerson13 | [Wikimedia Commons file page](https://commons.wikimedia.org/wiki/File:Maine_coon_cat.jpg) |

For an existing database, run `database/seed_additional_pets.sql` to add the sample dog and cat. It is safe to rerun and refreshes the shelter's current pet count. Fresh installations include them automatically.

## Shelter pet intake

Pet intake is for shelter staff because every `pet` record belongs to a shelter. Create the staff login through registration, convert the account to the `Shelter_Staff` role, remove its adopter profile, and assign it to a shelter. Staff can then use **Shelter intake** to enter the pet's name, species, breed, age, gender, size, activity level, behavior, and special needs. The pet is assigned to that staff member's shelter, and the shelter's current capacity is updated in the same transaction. Listings are rejected when the shelter reaches capacity.

## Adoption process

1. Register an adopter account and log in.
2. Open the pet listings and submit an application for an available pet.
3. The application, adoption tracking row, and first adoption history event are saved together. The application status is `Pending`; the pet status becomes `Under Review` while the shelter reviews it. Database triggers keep the adoption tracking and history rows synchronized if an authorized user updates the application status directly in MySQL.
4. Adopters can track progress under **My applications** and cancel an application while it is waiting for a decision. Cancellation is recorded in both adoption tables and returns the pet to the available listings.
5. A shelter staff member assigned to that pet's shelter approves or rejects the request in MySQL. First create the staff account through registration, then assign it to a shelter. Replace the sample email below with the registered account's email:

   ```sql
   DELETE a FROM adopter a JOIN `user` u ON u.user_id=a.user_id WHERE u.email='staff@example.com';
   UPDATE `user` SET role='Shelter_Staff' WHERE email='staff@example.com';
   INSERT INTO shelter_staff(user_id,shelter_id,position)
   SELECT user_id,1,'Adoption Reviewer' FROM `user`
   WHERE email='staff@example.com';
   ```

   Find the application and reviewer IDs:

   ```sql
   SELECT application_id,pet_id,status FROM adoption_application ORDER BY application_id DESC;
   SELECT staff_id,shelter_id FROM shelter_staff;
   ```

   Then submit the decision:

   ```sql
   CALL review_adoption_application(1, 1, 'Approved');
   CALL review_adoption_application(2, 1, 'Rejected');
   ```

   Replace the first number with the application ID and the second with the assigned shelter staff ID. Approval marks the adoption tracking row `Completed` and the pet `Adopted`. Rejection records `Rejected` and makes the pet available again. Both decisions add an adoption history event and update the pet's status history.

## Project structure

- HTML pages are in the project root.
- Styles are in `css/style.css`.
- Browser behavior is in `js/script.js`.
- PHP endpoints are in `backend/`.
- Database schema and upgrade/workflow scripts are in `database/`.
- Local sample pet photos are in `assets/pets/`.
