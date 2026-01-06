<?php
require_once '../../config/database.php';
$db = (new Database())->getConnection();
$stmt = $db->query("DESCRIBE exams");
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
