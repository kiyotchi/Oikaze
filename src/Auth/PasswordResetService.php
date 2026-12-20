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
 * Password reset flow (M30): request → single-use expiring token by mail →
 * confirm. Tokens are stored hashed (sha256) in the `password_reset_token`
 * table; the plain token only lives in the reset URL.
 *
 *   $service = new PasswordResetService($connection, $mailer, User::class);
 *   $token = $service->request('user@example.com', fn ($t) => '/auth/reset?token=' . $t);
 *   $service->confirm($token, 'new-password-string');
 *
 * The identity class must be an ActiveRecord implementing findIdentity() with
 * email / password_hash attributes (the M30 `soyokaze auth` scaffold).
 */
final class PasswordResetService
{
    /** token lifetime in seconds */
    public int $ttlSeconds = 3600;

    /** @var class-string<ActiveRecord> */
    private ?string $identityClass = null;

    public function __construct(
        private readonly Connection $db,
        private readonly MailerInterface $mailer = new LogMailer(),
        ?string $identityClass = null,
    ) {
        if ($identityClass === null) {
            throw new InvalidConfigException(
                'PasswordResetService requires an identity class (ActiveRecord implementing findIdentity()).',
            );
        }
        if (!is_subclass_of($identityClass, ActiveRecord::class)) {
            throw new InvalidConfigException("Identity class \"$identityClass\" must be an ActiveRecord subclass.");
        }
        $this->identityClass = $identityClass;
    }

    /**
     * Creates a reset token for $email and mails its URL. $linkTemplate
     * receives the plain token and returns the reset URL/text body fragment.
     * Returns the plain token (null when no such user — callers should not
     * disclose that fact; see the i18n message in the generated views).
     */
    public function request(string $email, \Closure $linkTemplate): ?string
    {
        $user = $this->findUser($email);
        if ($user === null) {
            return null;
        }

        $this->ensureTable();

        $token = self::randomToken();
        $this->db->createCommand()
            ->setSql('INSERT INTO ' . $this->db->quoteTableName(self::TABLE)
                . ' (user_id, token_hash, expires_at, used_at, created_at)'
                . ' VALUES (:user, :hash, :expires, NULL, :created)')
            ->bindValues([
                'user' => $user->getPrimaryKey(),
                'hash' => self::hashToken($token),
                'expires' => time() + $this->ttlSeconds,
                'created' => time(),
            ])
            ->execute();

        $url = (string) $linkTemplate($token);
        $this->mailer->send((new Message($email))
            ->from('no-reply@' . ($_SERVER['SERVER_NAME'] ?? 'localhost'))
            ->subject(\Oikaze\Base\I18N::translate('mail', 'passwordReset.subject'))
            ->text(\Oikaze\Base\I18N::translate('mail', 'passwordReset.body', ['url' => $url])));

        return $token;
    }

    /**
     * Validates $token, sets the user's password and marks the token used.
     * False for unknown / expired / already-used tokens and empty passwords.
     */
    public function confirm(string $token, string $newPassword): bool
    {
        if ($newPassword === '') {
            return false;
        }
        $this->ensureTable();

        $row = $this->db->createCommand()
            ->setSql('SELECT id, user_id FROM ' . $this->db->quoteTableName(self::TABLE)
                . ' WHERE token_hash = :hash AND used_at IS NULL AND expires_at > :now')
            ->bindValues(['hash' => self::hashToken($token), 'now' => time()])
            ->queryOne();

        if ($row === null) {
            return false;
        }

        \assert($this->identityClass !== null);
        /** @var class-string<\Oikaze\Auth\IdentityInterface> $identityClass */
        $identityClass = $this->identityClass;
        $user = $identityClass::findIdentity((string) $row['user_id']);
        if (!($user instanceof ActiveRecord)) {
            return false;
        }

        // single use: claim the row first (atomic on the primary key)
        $claimed = $this->db->createCommand()
            ->setSql('UPDATE ' . $this->db->quoteTableName(self::TABLE)
                . ' SET used_at = :now WHERE id = :id AND used_at IS NULL')
            ->bindValues(['now' => time(), 'id' => $row['id']])
            ->execute();
        if ($claimed === 0) {
            return false;
        }

        $user->setAttribute('password_hash', password_hash($newPassword, \PASSWORD_DEFAULT));

        if (!$user->save()) {
            return false;
        }

        if (method_exists($user, 'regenerateAuthKey')) {
            $user->regenerateAuthKey(); // invalidate other devices' auto-login
        }

        return true;
    }

    /**
     * Housekeeping: removes used and expired tokens older than $keepDays.
     */
    public function prune(int $keepDays = 7): int
    {
        $this->ensureTable();
        $boundary = time() - $keepDays * 86400;

        return $this->db->createCommand()
            ->setSql('DELETE FROM ' . $this->db->quoteTableName(self::TABLE)
                . ' WHERE (used_at IS NOT NULL AND used_at < :boundary) OR expires_at < :boundary')
            ->bindValues(['boundary' => $boundary])
            ->execute();
    }

    private function findUser(string $email): ?ActiveRecord
    {
        \assert($this->identityClass !== null);
        $found = ($this->identityClass)::find()->where(['email' => $email])->one();

        return $found instanceof ActiveRecord ? $found : null;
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
            'token_hash' => new Column('string', length: 64, notNull: true),
            'expires_at' => new Column('integer', notNull: true),
            'used_at' => new Column('integer'),
            'created_at' => new Column('integer', notNull: true),
        ]);
        $builder->createIndex('idx_password_reset_token', self::TABLE, ['token_hash']);
    }

    public const TABLE = 'password_reset_token';

    public static function randomToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** @return list<Message> messages the default mailer captured when none was injected */
    public function sentMessages(): array
    {
        $mailer = $this->mailer;

        return $mailer instanceof LogMailer ? $mailer->sentMessages : [];
    }
}
