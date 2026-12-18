<?php
/** auth/logout.php — Encerra a sessão. Aceita apenas POST com token CSRF. */
require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('index.php');
}
csrf_check();
logout_usuario();

// Nova sessão limpa só para mostrar a mensagem de saída
session_start();
flash('sucesso', 'Você saiu da sua conta com segurança.');
redirecionar('index.php');
