<?php
require_once __DIR__ . '/../../init.php';

if (isPost() && AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    (new AuthC())->logout();
}
redirect('Views/front/connexion.php');
