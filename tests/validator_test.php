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
check('accepts letters, digits and _', UserValidator::username('bob_42') === null);
check('accepts 3 characters', UserValidator::username('bob') === null);
check('accepts 30 characters', UserValidator::username(str_repeat('a', 30)) === null);
check('rejects 2 characters', UserValidator::username('bo') !== null);
check('rejects 31 characters', UserValidator::username(str_repeat('a', 31)) !== null);
check('rejects empty', UserValidator::username('') !== null);
check('rejects space', UserValidator::username('bob marley') !== null);
check('rejects HTML', UserValidator::username('<script>') !== null);
check('rejects accent', UserValidator::username('élodie') !== null);
check('rejects trailing newline', UserValidator::username("bob\n") !== null);

echo "email\n";
check('accepts valid email', UserValidator::email('bob@example.com') === null);
check('rejects missing @', UserValidator::email('bob.example.com') !== null);
check('rejects empty', UserValidator::email('') !== null);
check('rejects too long', UserValidator::email(str_repeat('a', 250) . '@ex.com') !== null);
check('rejects header injection', UserValidator::email("bob@example.com\r\nBcc: x@y.z") !== null);

echo "password\n";
check('accepts valid password', UserValidator::password('Password1') === null);
check('rejects 7 characters', UserValidator::password('Passwo1') !== null);
check('rejects missing uppercase', UserValidator::password('password1') !== null);
check('rejects missing lowercase', UserValidator::password('PASSWORD1') !== null);
check('rejects missing digit', UserValidator::password('Password') !== null);
check('accepts 72 bytes', UserValidator::password('Aa1' . str_repeat('x', 69)) === null);
check('rejects 73 bytes', UserValidator::password('Aa1' . str_repeat('x', 70)) !== null);

echo "registration\n";
check('no error when everything is valid', UserValidator::registration('bob', 'bob@example.com', 'Password1', 'Password1') === []);
$errors = UserValidator::registration('b', 'nope', 'weak', 'other');
check('one error per invalid field', array_keys($errors) === ['username', 'email', 'password', 'password_confirm']);
check('error when confirmation differs', isset(UserValidator::registration('bob', 'bob@example.com', 'Password1', 'Password2')['password_confirm']));

echo "comment\n";
check('accepts a comment', CommentValidator::content('Nice photo!') === null);
check('rejects empty', CommentValidator::content('') !== null);
check('accepts 1000 characters', CommentValidator::content(str_repeat('a', 1000)) === null);
check('rejects 1001 characters', CommentValidator::content(str_repeat('a', 1001)) !== null);
check('counts characters, not bytes', CommentValidator::content(str_repeat('é', 1000)) === null);
check('rejects 1001 accented characters', CommentValidator::content(str_repeat('é', 1001)) !== null);
check('rejects invalid UTF-8', CommentValidator::content("abc\xff") !== null);
check('accepts HTML (escaped on display)', CommentValidator::content('<b>hey</b>') === null);

echo "is_uuid\n";
check('accepts a v4 uuid', is_uuid('0f6b6520-dcd6-4d05-99d6-78d0c61b603a'));
check('accepts uuid_v4()', is_uuid(uuid_v4()));
check('rejects empty', !is_uuid(''));
check('rejects missing dashes', !is_uuid('0f6b6520dcd64d0599d678d0c61b603a'));
check('rejects non-hex character', !is_uuid('0f6b6520-dcd6-4d05-99d6-78d0c61b603g'));
check('rejects trailing newline', !is_uuid("0f6b6520-dcd6-4d05-99d6-78d0c61b603a\n"));
check('rejects SQL injection', !is_uuid("' OR 1=1 --"));

echo PHP_EOL . ($failures === 0 ? "All tests passed.\n" : "$failures test(s) failed.\n");
exit($failures === 0 ? 0 : 1);
