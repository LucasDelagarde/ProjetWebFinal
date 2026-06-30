<?php

declare(strict_types=1);

/*
 * Fonctions SQL du projet.
 *
 * Les vues n'executent pas de requetes directement : elles appellent ces
 * fonctions pour lire ou modifier les utilisateurs, classes et comptes eleves.
 */

// Role : cherche un utilisateur par identifiant. Entree : id utilisateur. Sortie : utilisateur ou null.
function find_user_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

// Role : cherche un utilisateur par login. Entree : login. Sortie : utilisateur ou null.
function find_user_by_login(string $login): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE login = ?');
    $stmt->execute([$login]);
    return $stmt->fetch() ?: null;
}

// Role : cree un compte avec mot de passe hashe. Entree : login, mot de passe, role, nom. Sortie : id cree.
function create_user(string $login, string $motDePasse, string $role, string $nomComplet = ''): int
{
    $stmt = db()->prepare('INSERT INTO users (login, password_hash, role, full_name) VALUES (?, ?, ?, ?)');
    $stmt->execute([$login, password_hash($motDePasse, PASSWORD_DEFAULT), $role, $nomComplet]);
    return (int) db()->lastInsertId();
}

// Role : liste les enseignants et leurs classes. Entree : aucune. Sortie : tableau d'enseignants.
function teachers(): array
{
    return db()->query(
        "SELECT u.*, GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR ', ') AS classes
         FROM users u
         LEFT JOIN teacher_classes tc ON tc.teacher_id = u.id
         LEFT JOIN classes c ON c.id = tc.class_id
         WHERE u.role = 'teacher'
         GROUP BY u.id
         ORDER BY u.login"
    )->fetchAll();
}

// Role : liste les classes avec compteurs et responsables. Entree : aucune. Sortie : tableau de classes.
function classes(): array
{
    return db()->query(
        "SELECT c.*,
                COUNT(DISTINCT sa.id) AS student_count,
                GROUP_CONCAT(DISTINCT u.full_name ORDER BY u.full_name SEPARATOR ', ') AS teachers
         FROM classes c
         LEFT JOIN student_accounts sa ON sa.class_id = c.id
         LEFT JOIN teacher_classes tc ON tc.class_id = c.id
         LEFT JOIN users u ON u.id = tc.teacher_id
         GROUP BY c.id
         ORDER BY c.name"
    )->fetchAll();
}

// Role : retrouve une classe par identifiant. Entree : id classe. Sortie : classe ou null.
function class_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM classes WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

// Role : liste les classes d'un enseignant. Entree : id enseignant. Sortie : ids de classes.
function teacher_class_ids(int $enseignantId): array
{
    $stmt = db()->prepare('SELECT class_id FROM teacher_classes WHERE teacher_id = ?');
    $stmt->execute([$enseignantId]);
    return array_map('intval', array_column($stmt->fetchAll(), 'class_id'));
}

// Role : liste les enseignants responsables d'une classe. Entree : id classe. Sortie : ids enseignants.
function class_teacher_ids(int $classeId): array
{
    $stmt = db()->prepare('SELECT teacher_id FROM teacher_classes WHERE class_id = ?');
    $stmt->execute([$classeId]);
    return array_map('intval', array_column($stmt->fetchAll(), 'teacher_id'));
}

// Role : verifie le droit d'un enseignant sur une classe. Entree : ids enseignant/classe. Sortie : booleen.
function teacher_can_access_class(int $enseignantId, int $classeId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM teacher_classes WHERE teacher_id = ? AND class_id = ?');
    $stmt->execute([$enseignantId, $classeId]);
    return (bool) $stmt->fetchColumn();
}

// Role : liste les eleves d'une classe. Entree : id classe. Sortie : comptes eleves.
function students_for_class(int $classeId): array
{
    $stmt = db()->prepare(
        "SELECT sa.*, u.login, u.full_name, c.name AS class_name
         FROM student_accounts sa
         JOIN users u ON u.id = sa.user_id
         JOIN classes c ON c.id = sa.class_id
         WHERE sa.class_id = ?
         ORDER BY u.login"
    );
    $stmt->execute([$classeId]);
    return $stmt->fetchAll();
}

// Role : liste tous les eleves pour Docker. Entree : aucune. Sortie : comptes eleves.
function all_students(): array
{
    return db()->query(
        "SELECT sa.*, u.login, u.full_name, c.name AS class_name
         FROM student_accounts sa
         JOIN users u ON u.id = sa.user_id
         JOIN classes c ON c.id = sa.class_id
         ORDER BY c.name, u.login"
    )->fetchAll();
}

// Role : retrouve le compte eleve lie a un utilisateur. Entree : id utilisateur. Sortie : compte eleve ou null.
function student_by_user_id(int $utilisateurId): ?array
{
    $stmt = db()->prepare(
        "SELECT sa.*, u.login, u.full_name, c.name AS class_name
         FROM student_accounts sa
         JOIN users u ON u.id = sa.user_id
         JOIN classes c ON c.id = sa.class_id
         WHERE sa.user_id = ?"
    );
    $stmt->execute([$utilisateurId]);
    return $stmt->fetch() ?: null;
}

// Role : genere un login eleve disponible. Entree : nom de classe et numero. Sortie : login unique.
function next_student_login(string $nomClasse, int $numero): string
{
    $base = slugify($nomClasse);
    $login = $base . '-' . sprintf('%02d', $numero);
    $suffix = 1;

    while (find_user_by_login($login)) {
        $login = $base . '-' . sprintf('%02d', $numero) . '-' . $suffix;
        $suffix++;
    }

    return $login;
}

// Role : cree une classe, ses eleves et ses responsables. Entree : nom, nombre, enseignants. Sortie : id classe.
function create_class_with_students(string $nom, int $nombreComptes, array $enseignantIds): int
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('INSERT INTO classes (name, account_count) VALUES (?, ?)');
        $stmt->execute([$nom, $nombreComptes]);
        $classeId = (int) $pdo->lastInsertId();

        sync_class_teachers($classeId, $enseignantIds);

        for ($i = 1; $i <= $nombreComptes; $i++) {
            $login = next_student_login($nom, $i);
            $motDePasse = random_password();
            $utilisateurId = create_user($login, $motDePasse, 'student', $login);
            $hash = ensure_student_site($login, $nom);

            $stmt = $pdo->prepare(
                'INSERT INTO student_accounts (user_id, class_id, initial_password, site_path, default_page_hash)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$utilisateurId, $classeId, $motDePasse, student_site_dir($login), $hash]);
        }

        $pdo->commit();
        return $classeId;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

// Role : remplace les responsables d'une classe. Entree : id classe et ids enseignants. Sortie : aucune.
function sync_class_teachers(int $classeId, array $enseignantIds): void
{
    db()->prepare('DELETE FROM teacher_classes WHERE class_id = ?')->execute([$classeId]);

    $stmt = db()->prepare('INSERT INTO teacher_classes (teacher_id, class_id) VALUES (?, ?)');
    foreach (array_unique(array_map('intval', $enseignantIds)) as $enseignantId) {
        if ($enseignantId > 0) {
            $stmt->execute([$enseignantId, $classeId]);
        }
    }
}

// Role : supprime un compte enseignant. Entree : id enseignant. Sortie : aucune.
function delete_teacher(int $enseignantId): void
{
    $stmt = db()->prepare("DELETE FROM users WHERE id = ? AND role = 'teacher'");
    $stmt->execute([$enseignantId]);
}

// Role : supprime les eleves et dossiers d'une classe. Entree : id classe. Sortie : nombre supprime.
function delete_class_students(int $classeId): int
{
    $eleves = students_for_class($classeId);
    $stmt = db()->prepare('DELETE FROM users WHERE id = ? AND role = "student"');

    foreach ($eleves as $eleve) {
        remove_directory(student_site_dir($eleve['login']));
        $stmt->execute([(int) $eleve['user_id']]);
    }

    return count($eleves);
}

// Role : supprime une classe apres ses eleves. Entree : id classe. Sortie : aucune.
function delete_class(int $classeId): void
{
    delete_class_students($classeId);
    db()->prepare('DELETE FROM classes WHERE id = ?')->execute([$classeId]);
}
