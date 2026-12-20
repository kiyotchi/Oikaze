<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);



// Seed the migration version in the file name: rename to M<timestamp>_create_auth_tables.php.



final class CreateAuthTables extends \Oikaze\Db\Migration

{

    public function up(): void

    {

        $this->createTable('users', [

            'id' => $this->primaryKey(),

            'name' => $this->string(120)->notNull(),

            'email' => $this->string(180)->notNull(),

            'password_hash' => $this->string(255)->notNull(),

            'auth_key' => $this->string(64)->defaultValue(''),

            'created_at' => $this->dateTime(),

        ]);

        $this->createIndex('uk_users_email', 'users', ['email'], unique: true);



        $this->createTable('session', [

            'id' => $this->stringPrimaryKey()->unique(),

            'expire' => $this->integer()->notNull(),

            'data' => $this->text()->notNull()->defaultValue(''),

        ]);

    }



    public function down(): void

    {

        $this->dropTable('session');

        $this->dropTable('users');

    }

}

