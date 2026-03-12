<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create demo users
        $alice = User::create([
            'name'     => 'Alice Silva',
            'email'    => 'alice@labzz.com',
            'password' => Hash::make('password'),
            'locale'   => 'pt',
        ]);

        $bob = User::create([
            'name'     => 'Bob Santos',
            'email'    => 'bob@labzz.com',
            'password' => Hash::make('password'),
            'locale'   => 'pt',
        ]);

        $carol = User::create([
            'name'     => 'Carol Oliveira',
            'email'    => 'carol@labzz.com',
            'password' => Hash::make('password'),
        ]);

        // Create a direct conversation
        $direct = Conversation::create([
            'type'       => 'direct',
            'created_by' => $alice->id,
        ]);

        $direct->participants()->attach([
            $alice->id => ['joined_at' => now(), 'last_read_at' => now()],
            $bob->id   => ['joined_at' => now(), 'last_read_at' => now()],
        ]);

        // Seed some messages
        $msgs = [
            ['user_id' => $alice->id, 'content' => 'Oi Bob! Tudo bem?'],
            ['user_id' => $bob->id,   'content' => 'Oi Alice! Tudo ótimo! E você?'],
            ['user_id' => $alice->id, 'content' => 'Bem também! Vamos testar o chat? 🚀'],
            ['user_id' => $bob->id,   'content' => 'Claro! Parece incrível esse sistema!'],
        ];

        foreach ($msgs as $msg) {
            $direct->messages()->create(array_merge($msg, ['type' => 'text']));
        }

        // Create a group conversation
        $group = Conversation::create([
            'name'        => 'Equipe Labzz 🚀',
            'type'        => 'group',
            'description' => 'Canal geral da equipe Labzz',
            'created_by'  => $alice->id,
        ]);

        $group->participants()->attach([
            $alice->id => ['joined_at' => now(), 'is_admin' => true, 'last_read_at' => now()],
            $bob->id   => ['joined_at' => now(), 'last_read_at' => now()],
            $carol->id => ['joined_at' => now(), 'last_read_at' => now()],
        ]);

        $group->messages()->create([
            'user_id' => $alice->id,
            'content' => 'Bem-vindos ao canal da equipe! 👋',
            'type'    => 'text',
        ]);

        $this->command->info('✅ Seeded demo users: alice@labzz.com, bob@labzz.com, carol@labzz.com (password: password)');
    }
}
