<?php
$host='localhost';
$dbname='pet_adoption_system_separated';
$username='root';
$password='';
try{
 $pdo=new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4",$username,$password);
 $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
 $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES,false);
}catch(PDOException $e){
 error_log('PetCare database connection failed: '.$e->getMessage());
 http_response_code(503);
 die('PetCare could not connect to its database. In phpMyAdmin, import database/database.sql first, then database/adoption_workflow.sql. The database name must be pet_adoption_system_separated.');
}
?>
