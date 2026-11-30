<?php

declare(strict_types=1);

// Usage: docker compose exec php php tests/validator_test.php

require __DIR__ . '/../src/Validators/UserValidator.php';
require __DIR__ . '/../src/Validators/CommentValidator.php';
require __DIR__ . '/../src/helpers.php';

$failures = 0;

function check(string $label, bool $condition): void
{
    global $failures;
    echo ($condition ? '  ok   ' : '  FAIL ') . $label . PHP_EOL;
    if (!$condition) {
        $failures++;
    }
}

echo "username\n";
check('accepte lettres, chiffres et _', UserValidator::username('bob_42') === null);
check('accepte 3 caractères', UserValidator::username('bob') === null);
check('accepte 30 caractères', UserValidator::username(str_repeat('a', 30)) === null);
check('refuse 2 caractères', UserValidator::username('bo') !== null);
check('refuse 31 caractères', UserValidator::username(str_repeat('a', 31)) !== null);
check('refuse vide', UserValidator::username('') !== null);
check('refuse espace', UserValidator::username('bob marley') !== null);
check('refuse HTML', UserValidator::username('<script>') !== null);
check('refuse accent', UserValidator::username('élodie') !== null);
check('refuse retour à la ligne final', UserValidator::username("bob\n") !== null);

echo "email\n";
check('accepte email valide', UserValidator::email('bob@example.com') === null);
check('refuse sans @', UserValidator::email('bob.example.com') !== null);
check('refuse vide', UserValidator::email('') !== null);
check('refuse trop long', UserValidator::email(str_repeat('a', 250) . '@ex.com') !== null);
check('refuse injection d\'en-tête', UserValidator::email("bob@example.com\r\nBcc: x@y.z") !== null);

echo "password\n";
check('accepte mot de passe correct', UserValidator::password('Password1') === null);
check('refuse 7 caractères', UserValidator::password('Passwo1') !== null);
check('refuse sans majuscule', UserValidator::password('password1') !== null);
check('refuse sans minuscule', UserValidator::password('PASSWORD1') !== null);
check('refuse sans chiffre', UserValidator::password('Password') !== null);
check('accepte 72 octets', UserValidator::password('Aa1' . str_repeat('x', 69)) === null);
check('refuse 73 octets', UserValidator::password('Aa1' . str_repeat('x', 70)) !== null);

echo "registration\n";
check('aucune erreur si tout est valide', UserValidator::registration('bob', 'bob@example.com', 'Password1', 'Password1') === []);
$errors = UserValidator::registration('b', 'nope', 'weak', 'other');
check('une erreur par champ invalide', array_keys($errors) === ['username', 'email', 'password', 'password_confirm']);
check('erreur si confirmation différente', isset(UserValidator::registration('bob', 'bob@example.com', 'Password1', 'Password2')['password_confirm']));

echo "comment\n";
check('accepte un commentaire', CommentValidator::content('Belle photo !') === null);
check('refuse vide', CommentValidator::content('') !== null);
check('accepte 1000 caractères', CommentValidator::content(str_repeat('a', 1000)) === null);
check('refuse 1001 caractères', CommentValidator::content(str_repeat('a', 1001)) !== null);
check('compte les caractères, pas les octets', CommentValidator::content(str_repeat('é', 1000)) === null);
check('refuse 1001 caractères accentués', CommentValidator::content(str_repeat('é', 1001)) !== null);
check('refuse UTF-8 invalide', CommentValidator::content("abc\xff") !== null);
check('accepte HTML (échappé à l\'affichage)', CommentValidator::content('<b>hey</b>') === null);

echo "is_uuid\n";
check('accepte un uuid v4', is_uuid('0f6b6520-dcd6-4d05-99d6-78d0c61b603a'));
check('accepte uuid_v4()', is_uuid(uuid_v4()));
check('refuse vide', !is_uuid(''));
check('refuse sans tirets', !is_uuid('0f6b6520dcd64d0599d678d0c61b603a'));
check('refuse caractère hors hexa', !is_uuid('0f6b6520-dcd6-4d05-99d6-78d0c61b603g'));
check('refuse retour à la ligne final', !is_uuid("0f6b6520-dcd6-4d05-99d6-78d0c61b603a\n"));
check('refuse injection SQL', !is_uuid("' OR 1=1 --"));

echo PHP_EOL . ($failures === 0 ? "Tous les tests passent.\n" : "$failures test(s) en échec.\n");
exit($failures === 0 ? 0 : 1);
