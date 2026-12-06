<?php
require_once __DIR__ . '/../../includes/init.php';
AuthC::requireRole('admin');

// Une adresse doit toujours être créée en même temps que son centre (cardinalité 1,1).
flash('error', 'Une adresse ne peut pas être créée seule. Ajoutez-la depuis le formulaire « Ajouter un centre ».');
redirect(url('backoffice/centres/ajouter_centre.php'));
