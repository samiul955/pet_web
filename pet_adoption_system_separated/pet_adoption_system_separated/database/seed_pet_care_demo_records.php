<?php
// CLI-only, idempotent demo history seed. It does not alter the database schema.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../backend/config.php';

$demoVetEmail = 'petcare.demo-veterinarian@example.invalid';
$demoLicense = 'DEMO-NOT-VERIFIED-PETCARE';
$demoSourceName = 'Sample Source Shelter (demo data; not a real facility)';
$vaccineTemplates = [
    'Dog' => 'SAMPLE ONLY — Canine core vaccine entry; administration not verified.',
    'Cat' => 'SAMPLE ONLY — Feline core vaccine entry; administration not verified.'
];
$medicalNotes = [
    'Max' => 'SAMPLE ONLY — Routine wellness entry for Max; clinical findings are not verified.',
    'Bella' => 'SAMPLE ONLY — Routine wellness entry for Bella; clinical findings are not verified.',
    'Coco' => 'SAMPLE ONLY — Routine wellness entry for Coco; clinical findings are not verified.',
    'Rocky' => 'SAMPLE ONLY — Routine wellness entry for Rocky; clinical findings are not verified.',
    'Luna' => 'SAMPLE ONLY — Routine wellness entry for Luna; clinical findings are not verified.',
    'Milo' => 'SAMPLE ONLY — Routine wellness entry for Milo; clinical findings are not verified.',
    'Nala' => 'SAMPLE ONLY — Routine wellness entry for Nala; clinical findings are not verified.',
    'Oliver' => 'SAMPLE ONLY — Routine wellness entry for Oliver; clinical findings are not verified.',
    'Daisy' => 'SAMPLE ONLY — Routine wellness entry for Daisy; clinical findings are not verified.',
    'Simba' => 'SAMPLE ONLY — Routine wellness entry for Simba; clinical findings are not verified.'
];
$vaccinationDates = ['2025-08-12','2025-08-19','2025-09-03','2025-09-14','2025-09-21','2025-10-02','2025-10-08','2025-10-16','2025-10-21','2025-11-01'];
$medicalDates = ['2025-08-10','2025-08-18','2025-09-01','2025-09-12','2025-09-19','2025-09-30','2025-10-06','2025-10-14','2025-10-19','2025-10-30'];
$transferDates = ['2025-07-10','2025-07-15','2025-07-21','2025-07-28','2025-08-02','2025-08-08','2025-08-14','2025-08-20','2025-08-26','2025-09-01'];

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT user_id FROM `user` WHERE email=? LIMIT 1");
    $stmt->execute([$demoVetEmail]);
    $vetUserId = $stmt->fetchColumn();
    if (!$vetUserId) {
        $stmt = $pdo->prepare("INSERT INTO `user`(name,email,password,role,status) VALUES(?,?,?,'Veterinarian','Inactive')");
        $stmt->execute(['PetCare demo veterinary records (not a real provider)', $demoVetEmail, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT)]);
        $vetUserId = (int)$pdo->lastInsertId();
    }
    $stmt = $pdo->prepare('SELECT vet_id FROM veterinarian WHERE license_number=? LIMIT 1');
    $stmt->execute([$demoLicense]);
    $vetId = $stmt->fetchColumn();
    if (!$vetId) {
        $stmt = $pdo->prepare('INSERT INTO veterinarian(user_id,license_number,specialization) VALUES(?,?,?)');
        $stmt->execute([$vetUserId, $demoLicense, 'Demo data only; not a licensed provider']);
        $vetId = (int)$pdo->lastInsertId();
    }

    $stmt = $pdo->prepare('SELECT shelter_id FROM shelter WHERE name=? LIMIT 1');
    $stmt->execute([$demoSourceName]);
    $sourceShelterId = $stmt->fetchColumn();
    if (!$sourceShelterId) {
        $stmt = $pdo->prepare('INSERT INTO shelter(name,address,max_capacity,current_capacity) VALUES(?,?,?,0)');
        $stmt->execute([$demoSourceName, 'Sample data only', 100]);
        $sourceShelterId = (int)$pdo->lastInsertId();
    }

    $pets = $pdo->query('SELECT p.pet_id,p.name,p.species,p.shelter_id FROM pet p ORDER BY p.pet_id')->fetchAll(PDO::FETCH_ASSOC);
    if (count($pets) !== 10) {
        throw new RuntimeException('Expected the 10 listed pets; found ' . count($pets) . '. No partial changes were committed.');
    }

    $insertVaccine = $pdo->prepare('INSERT INTO vaccination(pet_id,vet_id,vaccine_name,vaccination_date,next_due_date) VALUES(?,?,?,?,NULL)');
    $insertMedical = $pdo->prepare('INSERT INTO medical_record(pet_id,vet_id,diagnosis,treatment,medical_date) VALUES(?,?,?,?,?)');
    $insertTransfer = $pdo->prepare('INSERT INTO pet_transfer(pet_id,from_shelter_id,to_shelter_id,transfer_date,reason,status) VALUES(?,?,?,?,?,?)');
    $hasVaccine = $pdo->prepare('SELECT 1 FROM vaccination WHERE pet_id=? LIMIT 1');
    $hasMedical = $pdo->prepare('SELECT 1 FROM medical_record WHERE pet_id=? LIMIT 1');
    $hasTransfer = $pdo->prepare('SELECT 1 FROM pet_transfer WHERE pet_id=? LIMIT 1');
    $added = ['vaccinations' => 0, 'medical_records' => 0, 'transfers' => 0];

    foreach ($pets as $index => $pet) {
        $petId = (int)$pet['pet_id'];
        $name = $pet['name'];
        if (!isset($medicalNotes[$name])) {
            throw new RuntimeException('No demo template exists for pet ' . $name . '.');
        }

        $hasVaccine->execute([$petId]);
        if (!$hasVaccine->fetchColumn()) {
            $insertVaccine->execute([$petId, $vetId, $vaccineTemplates[$pet['species']] ?? 'SAMPLE ONLY — Vaccine entry; administration not verified.', $vaccinationDates[$index]]);
            $added['vaccinations']++;
        }
        $hasMedical->execute([$petId]);
        if (!$hasMedical->fetchColumn()) {
            $insertMedical->execute([$petId, $vetId, $medicalNotes[$name], 'SAMPLE ONLY — No verified treatment recorded. Replace with notes confirmed by the shelter and veterinarian.', $medicalDates[$index]]);
            $added['medical_records']++;
        }
        $hasTransfer->execute([$petId]);
        if (!$hasTransfer->fetchColumn()) {
            $destinationId = (int)$pet['shelter_id'];
            $insertTransfer->execute([$petId, $sourceShelterId, $destinationId, $transferDates[$index] . ' 10:00:00', 'SAMPLE ONLY — Illustrative transfer entry; verify with both shelters.', 'Demo history — unverified']);
            $added['transfers']++;
        }
    }

    $pdo->commit();
    echo 'Inserted demo records: ' . json_encode($added, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    echo 'All created history is explicitly marked SAMPLE ONLY and must be replaced or verified before being treated as real.' . PHP_EOL;
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Pet history seed failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
