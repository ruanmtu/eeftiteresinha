<?php
require __DIR__ . '/app/carregar.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    session_regenerate_id(true);
}
redirecionar('login.php');
