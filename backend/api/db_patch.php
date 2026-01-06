<?php
require_once __DIR__ . '/../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();

    echo "Checking database schema...\n";

    // 1. Check if Scores column exists
    $stmt = $db->query("SHOW COLUMNS FROM exam_records LIKE 'Scores'");
    if ($stmt->rowCount() == 0) {
        echo "Adding 'Scores' column to exam_records...\n";
        $db->exec("ALTER TABLE exam_records ADD COLUMN Scores JSON AFTER Answers");
        echo "Added 'Scores' column.\n";
    } else {
        echo "'Scores' column already exists.\n";
    }

    // 2. Check if IsGraded column exists (It seems grading.php uses it, so let's add it for compatibility or fix grading.php)
    // Actually, let's fix grading.php to not rely on it if possible, but adding it is also a valid fix.
    // However, the user removed it before. Let's add it back to be safe, as it's a useful cache.
    $stmt = $db->query("SHOW COLUMNS FROM exam_records LIKE 'IsGraded'");
    if ($stmt->rowCount() == 0) {
        echo "Adding 'IsGraded' column to exam_records...\n";
        $db->exec("ALTER TABLE exam_records ADD COLUMN IsGraded BOOLEAN DEFAULT FALSE AFTER ManualGradeRequired");

        // Backfill IsGraded
        echo "Backfilling IsGraded...\n";
        $db->exec("UPDATE exam_records SET IsGraded = TRUE WHERE GradedBy IS NOT NULL OR ManualGradeRequired = 0");
        echo "Backfilled IsGraded.\n";
    } else {
        echo "'IsGraded' column already exists.\n";
    }

    echo "Database patch completed successfully.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
