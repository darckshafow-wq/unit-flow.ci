<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__.'/../../app/bootstrap.php';

fwrite(STDOUT,"Création du compte propriétaire Super Admin\n");
fwrite(STDOUT,"Identifiant de connexion unique : ");
$email=trim((string)fgets(STDIN));
fwrite(STDOUT,"Nom affiché : ");
$name=trim((string)fgets(STDIN));
fwrite(STDOUT,"Mot de passe (12 caractères minimum) : ");
system('stty -echo 2>/dev/null');
$password=rtrim((string)fgets(STDIN),"\r\n");
system('stty echo 2>/dev/null');
fwrite(STDOUT,"\n");

if ($email===''||strlen($email)>150||$name===''||strlen($name)>100||strlen($password)<12) {
    fwrite(STDERR,"Identifiant, nom ou mot de passe invalide.\n");
    exit(1);
}

$db=Database::getInstance()->getConnection();
$stmt=$db->prepare("INSERT INTO users (name,email,password,role,is_active) VALUES (?,?,?,'super_admin',1)");
$stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
fwrite(STDOUT,"Compte Super Admin créé. Connectez-vous depuis /auth/login.php.\n");
