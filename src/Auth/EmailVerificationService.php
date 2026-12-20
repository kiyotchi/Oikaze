<?php

declare(strict_types=1);

namespace Oikaze\Auth;

use Oikaze\Base\InvalidConfigException;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Column;
use Oikaze\Db\Connection;
use Oikaze\Db\SchemaBuilder;
use Oikaze\Mail\LogMailer;
use Oikaze\Mail\MailerInterface;
use Oikaze\Mail\Message;

/**
 * Email verification flow (M30): send a confirmation link, the verified
 * column is stamped when the token is confirmed:
 *
 *   $service = new EmailVerificationService($connection, $mailer, User::class);
 *   $service->request($user);
 *   $service->confirm($_GET['token']);   // → email_verified_at set
 *
 * Verified columns: `email_verified_at` (users) + the `email_verification_token`
 * table (auto-created when missing). Re-sending revokes previous tokens.
 */
final class EmailVerificationService
{
    /** token lifetime in seconds */
    public int $ttlSeconds = 86400;

    public const TABLE = 'email_verification_token';

    public const USERS_COLUMN = 'email_verified_at';

    /** @var class-string<ActiveRecord> */
    private ?string $identityClass = null;

    public function __construct(
        private readonly Connection $db,
        private readonly MailerInterface $mailer = new LogMailer(),
        ?string $identityClass = null,
    ) {
        if ($identityClass === null) {
            throw new InvalidConfigException(
                'EmailVerificationService requires an identity class (ActiveRecord implementing findIdentity()).',
            );
        }
        if (!is_subclass_of($identityClass, ActiveRecord::class)) {
            throw new InvalidConfigException("Identity class \"$identityClass\" must be an ActiveRecord subclass.");
        }
        $this->identityClass = $identityClass;
    }

    /**
     * Mails the verification URL for a freshly registered (or re-mailing)
     * user. Returns the plain token; null when the user has no email.
     */
    public function request(ActiveRecord $user, \Closure $linkTemplate): ?string
    {
        $email = $user->getAttributeValue('email');
        if (!is_string($email) || $email === '') {
            return null;
        }

        $this->ensureTable();

        // 監査修正: 再送時に旧トークンを失効させる(docblock とコードの不整合解消、
        // 有効期間中の複数トークン残留を防ぐ)
        $this->db->createCommand()
            ->setSql('UPDATE ' . $this->db->quoteTableName(self::TABLE)
                . ' SET used_at = :now WHERE user_id = :user AND used_at IS NULL')
            ->bindValues(['now' => time(), 'user' => $user->getPrimaryKey()])
            ->execute();

        $token = PasswordResetService::randomToken();
        $this->db->createCommand()
            ->setSql('INSERT INTO ' . $this->db->quoteTableName(self::TABLE)
                . ' (user_id, email, token_hash, expires_at, used_at, created_at)'
                . ' VALUES (:user, :email, :hash, :expires, NULL, :created)')
            ->bindValues([
                'user' => $user->getPrimaryKey(),
                'email' => $email,
                'hash' => PasswordResetService::hashToken($token),
                'expires' => time() + $this->ttlSeconds,
                'created' => time(),
            ])
            ->execute();

        $url = (string) $linkTemplate($token);
        $this->mailer->send((new Message($email))
            ->from('no-reply@' . ($_SERVER['SERVER_NAME'] ?? 'localhost'))
            ->subject(\Oikaze\Base\I18N::translate('mail', 'emailVerify.subject'))
            ->text(\Oikaze\Base\I18N::translate('mail', 'emailVerify.body', ['url' => $url])));

        return $token;
    }

    /**
     * Confirms a token: stamps `email_verified_at` on the user and marks the
     * token used. False for unknown / expired / used tokens.
     */
    public function confirm(string $token): bool
    {
        $row = $this->db->createCommand()
            ->setSql('SELECT id, user_id, email FROM ' . $this->db->quoteTableName(self::TABLE)
                . ' WHERE token_hash = :hash AND used_at IS NULL AND expires_at > :now')
            ->bindValues(['hash' => PasswordResetService::hashToken($token), 'now' => time()])
            ->queryOne();

        if ($row === null) {
            return false;
        }

        $claimed = $this->db->createCommand()
            ->setSql('UPDATE ' . $this->db->quoteTableName(self::TABLE)
                . ' SET used_at = :now WHERE id = :id AND used_at IS NULL')
            ->bindValues(['now' => time(), 'id' => $row['id']])
            ->execute();
        if ($claimed === 0) {
            return false;
        }

        \assert($this->identityClass !== null);
        /** @var class-string<\Oikaze\Auth\IdentityInterface> $identityClass */
        $identityClass = $this->identityClass;
        $user = $identityClass::findIdentity((string) $row['user_id']);
        if (!($user instanceof ActiveRecord)) {
            return false;
        }

        // 監査修正: トークンを発行した email とユーザーの現在 email が一致する
        // ときのみ verified とする(発行後にメール変更された旧トークンを防ぐ)
        if ((string) ($user->getAttributeValue('email') ?? '') !== (string) $row['email']) {
            return false;
        }

        $user->setAttribute(self::USERS_COLUMN, time());
        $user->save();

        return true;
    }

    /** Whether the user's email is verified (attribute-based duck check). */
    public function isVerified(ActiveRecord $user): bool
    {
        if (!in_array(self::USERS_COLUMN, $user->tableSchema()->getColumnNames(), true)) {
            return true; // no verification column configured — never gate access
        }
        $value = $user->getAttributeValue(self::USERS_COLUMN);

        return is_numeric($value) && (int) $value > 0;
    }

    /** Creates users.email_verified_at / the token table when missing. */
    public function ensureSchema(?ActiveRecord $user = null): void
    {
        $builder = new SchemaBuilder($this->db);

        \assert($this->identityClass !== null);
        $usersTable = ($this->identityClass)::tableName();
        $schema = $this->db->getSchema()->getTableSchema($usersTable);
        if ($schema !== null && !in_array(self::USERS_COLUMN, $schema->getColumnNames(), true)) {
            $builder->addColumns($usersTable, [
                self::USERS_COLUMN => new Column('integer'),
            ]);
        }

        $this->ensureTable();
    }

    public function ensureTable(): void
    {
        if (in_array(self::TABLE, $this->db->getSchema()->getTableNames(), true)) {
            return;
        }

        $builder = new SchemaBuilder($this->db);
        $builder->createTable(self::TABLE, [
            'id' => new Column('pk'),
            'user_id' => new Column('integer', notNull: true),
            'email' => new Column('string', length: 180, notNull: true),
            'token_hash' => new Column('string', length: 64, notNull: true),
            'expires_at' => new Column('integer', notNull: true),
            'used_at' => new Column('integer'),
            'created_at' => new Column('integer', notNull: true),
        ]);
        $builder->createIndex('idx_email_verification_token', self::TABLE, ['token_hash']);
    }
}
