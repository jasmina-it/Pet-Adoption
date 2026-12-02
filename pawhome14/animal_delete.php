<?php
require_once __DIR__ . '/includes/functions.php';
require_admin(); // тек әкімші

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = db()->prepare('DELETE FROM animals WHERE id = :id');
    $stmt->execute([':id' => $id]);
    if ($stmt->rowCount() > 0) {
        flash('success', 'Жануар жойылды. Оған қатысты өтінімдер тарихта сақталды.');
    } else {
        flash('error', 'Жануар табылмады.');
    }
} else {
    flash('error', 'Сұраныс қабылданбады.');
}
redirect('manage.php');
