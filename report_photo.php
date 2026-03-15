<?php
require_once "db.php";
require_login();

if(!csrf_validate()) die("Invalid");

$user=current_user($pdo);

$pdo->prepare("
INSERT INTO photo_reports(photo_id,cafe_id,reporter_user_id,reason)
VALUES(?,?,?,?)
")->execute([
$_POST["photo_id"],
$_POST["cafe_id"],
$user["id"],
"Inappropriate"
]);

header("Location: cafe_detail.php?id=".$_POST["cafe_id"]);
