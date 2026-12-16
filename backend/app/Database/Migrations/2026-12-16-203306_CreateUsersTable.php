<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUsersTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'first_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'last_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            // VARCHAR, not ENUM: allowed values live in App\Enums\Gender so
            // changing them never needs a migration.
            'gender' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            // A string keeps "+" and leading zeros that a number would drop.
            'telephone' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            // 0-255 fits any human age; the 1-120 range is a validation rule.
            'age' => [
                'type'     => 'TINYINT',
                'unsigned' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        // The database enforces uniqueness even if application code is bypassed
        // or two requests race past the validation check at the same time.
        $this->forge->addUniqueKey('email', 'users_email_unique');

        $this->forge->createTable('users');
    }

    public function down(): void
    {
        $this->forge->dropTable('users');
    }
}
