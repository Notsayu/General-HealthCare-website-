<?php
require 'includes/db.php';
try {
    $pdo->exec("ALTER TABLE appointments ADD COLUMN reminder_sent TINYINT(1) DEFAULT 0;");
    echo "Migration Success!";
} catch (Exception $e) {
    echo "Migration Failed: " . $e->getMessage();
}
?>
