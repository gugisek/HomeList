<?php
// „Dodaj ponownie” z archiwum listy: nowe zadanie z tym samym tytułem, opisem i linkiem (bez terminu),
// np. rzecz z listy zakupów kupowana co jakiś czas.
header('Content-Type: application/json');

$SECURITY_REQUIRED_MODULE = ['dashboard', 'add'];
include '../security_scripts.php';
include "../conn_db.php";
include "../planner/planner_lib.php";
include "../access.php";

$user_id = (int)$_SESSION['login_id'];
$element = hl_element_access($conn, $user_id, (int)($_POST['id'] ?? 0));
if (!$element) {
    hl_json_exit('error', 'Nie znaleziono zadania albo nie masz do niego dostępu');
}
if ($element['list_type'] !== 'normal') {
    hl_json_exit('warning', 'Na liście rutyn nie da się dodać zadania ponownie');
}

$list_id = (int)$element['list_id'];
$title = (string)$element['title'];
$label = trim($title);

// ta sama rzecz czeka już na liście – nie dublujemy
$stmt = $conn->prepare('SELECT COUNT(*) AS c FROM list_elements WHERE list_id = ? AND LOWER(TRIM(title)) = LOWER(TRIM(?)) AND status_id IN (1, 3)');
$stmt->bind_param('is', $list_id, $title);
$stmt->execute();
$exists = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();
if ($exists > 0) {
    hl_json_exit('warning', '„'.$label.'” jest już na liście');
}

$description = (string)($element['description'] ?? '');
$link_url = $element['link_url'] ?: null;
$create_date = date('Y-m-d H:i:s');
$stmt = $conn->prepare('INSERT INTO list_elements (title, description, deadline_date, list_id, status_id, creator_id, create_date, link_url) VALUES (?, ?, NULL, ?, 1, ?, ?, ?)');
$stmt->bind_param('ssiiss', $title, $description, $list_id, $user_id, $create_date, $link_url);
if ($stmt->execute()) {
    //log
    $before = '';
    $after = 'Nazwa: '.$title.' <br/>Opis: '.$description.' <br/>Deadline: brak <br/>Lista: '.$list_id.' <br/>Z archiwum (zadanie '.(int)$element['id'].')';
    $object_id = $stmt->insert_id;
    $object_type = "ListElement";
    $action_type = '2';
    $desc = 'Dodano ponownie zadanie z archiwum listy';
    include "../log_stripped_without_conn.php";
    //log
    hl_json_exit('success', 'Dodano ponownie „'.$label.'”');
}
hl_json_exit('error', 'Błąd dodawania zadania');
