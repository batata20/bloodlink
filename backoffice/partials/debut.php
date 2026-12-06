<?php
// Les pages du Back Office ouvrent leur contenu avec ce fichier et le ferment avec fin.php :
// tout ce qu'elles affichent entre les deux est capturé dans $content, puis injecté dans
// backoffice/layout.php (le seul fichier qui assemble head, sidebar, header, footer, scripts).
ob_start();
