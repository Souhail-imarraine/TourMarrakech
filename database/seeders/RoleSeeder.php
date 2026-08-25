<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Roles, permissions and the starting staff accounts (master prompt §15).
 *
 * Permissions are per-resource verbs so policies can stay declarative, and each role is
 * granted the narrowest set that lets it do its job.
 */
class RoleSeeder extends Seeder
{
    private const RESOURCES = [
        'activity', 'place', 'tour', 'restaurant', 'accommodation',
        'event', 'post', 'category', 'location', 'seo', 'redirect', 'user',
    ];

    private const VERBS = ['view', 'create', 'update', 'delete', 'publish'];

    public function run(): void
    {
        foreach (self::RESOURCES as $resource) {
            foreach (self::VERBS as $verb) {
                Permission::findOrCreate("{$verb} {$resource}", 'web');
            }
        }

        $admin = Role::findOrCreate('admin', 'web');
        $admin->syncPermissions(Permission::all());

        // Editors run the site day to day but cannot touch accounts.
        $editor = Role::findOrCreate('editor', 'web');
        $editor->syncPermissions(
            Permission::whereNot('name', 'like', '% user')->pluck('name')->all()
        );

        // Authors write and edit their own drafts; publishing is someone else's call.
        $author = Role::findOrCreate('author', 'web');
        $author->syncPermissions(['view post', 'create post', 'update post', 'view category', 'view location']);

        $moderator = Role::findOrCreate('moderator', 'web');
        $moderator->syncPermissions(['view post', 'update post', 'view activity', 'view place']);

        // Reserved for the partner portal; no admin permissions until that ships.
        Role::findOrCreate('partner', 'web');

        $this->createUser('Site Admin', 'admin@marrakech.test', 'admin');
        $this->createUser('Yasmine Editor', 'editor@marrakech.test', 'editor');
    }

    private function createUser(string $name, string $email, string $role): void
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                // Development credentials only. Change before any deployment.
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $user->syncRoles([$role]);
    }
}
