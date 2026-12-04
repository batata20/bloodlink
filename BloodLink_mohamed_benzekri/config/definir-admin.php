<?php
// Usage (terminal XAMPP) : C:\xampp\php\php.exe config\definir-admin.php
// Change l'e-mail et le mot de passe de l'administrateur du Back Office (écrit config.admin.local.php).
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$email = strtolower(trim((string) readline('Nouvelle adresse e-mail administrateur : ')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "Adresse e-mail invalide.\n"); exit(1); }
$mdp = (string) readline('Nouveau mot de passe (12 à 72 caractères) : ');
if (strlen($mdp) < 12 || strlen($mdp) > 72) { fwrite(STDERR, "Le mot de passe doit faire 12 à 72 caractères.\n"); exit(1); }
$hash = password_hash($mdp, PASSWORD_DEFAULT);
$contenu = "<?php\nreturn [\n    'email' => " . var_export($email, true) . ",\n    'hash'  => " . var_export($hash, true) . ",\n];\n";
file_put_contents(__DIR__ . '/config.admin.local.php', $contenu);
echo "OK : identifiants administrateur mis à jour.\n";
