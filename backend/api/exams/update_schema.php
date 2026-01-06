<?php
require_once '../../config/database.php';
$db = (new Database())->getConnection();
try {
    $db->exec("ALTER TABLE exams ADD COLUMN IsRandomOrder BOOLEAN DEFAULT FALSE");
    echo "Column Added";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
