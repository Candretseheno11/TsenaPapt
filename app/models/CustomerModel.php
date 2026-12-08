<?php
/** Étape 2 : accès aux données et règles de validation des clients. */
class CustomerModel extends Model
{
    public const TYPES = [
        'particulier' => 'Particulier',
        'ecole'       => 'École',
        'entreprise'  => 'Entreprise',
        'association' => 'Association',
    ];

    /** @return array [données nettoyées, erreurs par champ] */
    public static function validate(array $in): array
    {
        $d = [
            'name'    => trim($in['name'] ?? ''),
            'type'    => $in['type'] ?? 'particulier',
            'email'   => trim($in['email'] ?? ''),
            'phone'   => trim($in['phone'] ?? ''),
            'address' => trim($in['address'] ?? ''),
            'notes'   => trim($in['notes'] ?? ''),
        ];
        $errors = [];
        $len = mb_strlen($d['name']);
        if ($len < 2 || $len > 120) $errors['name'] = 'Le nom doit contenir entre 2 et 120 caractères.';
        if (!isset(self::TYPES[$d['type']])) $errors['type'] = 'Type de client invalide.';
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Adresse e-mail invalide (exemple : nom@domaine.com).';
        if ($d['phone'] !== '' && !preg_match('/^[0-9 +().-]{6,20}$/', $d['phone'])) $errors['phone'] = 'Téléphone invalide (6 à 20 caractères : chiffres, espaces, + . - ( ) ).';
        foreach (['email', 'phone', 'address', 'notes'] as $k) {
            if ($d[$k] === '') $d[$k] = null;             // le schéma attend NULL, pas ''
        }
        return [$d, $errors];
    }

    /** E-mail déjà porté par un client ACTIF ? (index unique partiel du schéma) */
    public static function emailTaken(string $email): bool
    {
        $st = self::db()->prepare('SELECT 1 FROM customers WHERE email = ? AND deleted_at IS NULL');
        $st->execute([$email]);
        return (bool) $st->fetchColumn();
    }

    public static function create(array $d, int $userId): int
    {
        $st = self::db()->prepare('INSERT INTO customers (name, type, email, phone, address, notes, created_by)
                                   VALUES (:name, :type, :email, :phone, :address, :notes, :by)');
        $st->execute($d + ['by' => $userId]);
        return (int) self::db()->lastInsertId();
    }

    public static function findActive(int $id): ?array
    {
        $st = self::db()->prepare('SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Pour la liste déroulante du formulaire de commande. */
    public static function allForSelect(): array
    {
        return self::db()->query('SELECT id, name FROM customers WHERE deleted_at IS NULL ORDER BY name COLLATE NOCASE')->fetchAll();
    }

    public static function forUserAccount(int $userId): ?array
    {
        $st = self::db()->prepare(
            'SELECT c.id, c.name
             FROM customers c
             JOIN users u ON u.customer_id = c.id
             WHERE u.id = ? AND u.role = \'utilisateur\' AND u.is_active = 1
               AND c.deleted_at IS NULL'
        );
        $st->execute([$userId]);
        return $st->fetch() ?: null;
    }
}
