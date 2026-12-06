<?php
require_once __DIR__ . '/../includes/init.php';
redirect(AuthC::isAuthenticated() ? 'backoffice/tableau_de_bord.php' : 'backoffice/connexion.php');
