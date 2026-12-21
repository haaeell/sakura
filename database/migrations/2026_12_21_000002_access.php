<?php

use Database\Seeders\AccessSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('username')->nullable()->unique();
            $t->string('phone')->nullable();
            $t->boolean('active')->default(true);
            $t->boolean('must_change_password')->default(false);
            $t->unsignedInteger('session_version')->default(0);
            $t->timestamp('last_login_at')->nullable();
            $t->ipAddress('last_login_ip')->nullable();
        });
        Schema::table('roles', function (Blueprint $t) {
            $t->boolean('active')->default(true);
            $t->string('legacy_key')->nullable()->unique();
            $t->text('description')->nullable();
        });
        Schema::table('events', function (Blueprint $t) {
            $t->string('actor')->nullable();
            $t->text('roles')->nullable();
            $t->string('module')->nullable();
            $t->unsignedBigInteger('subject')->nullable();
            $t->ipAddress('ip')->nullable();
            $t->json('changes')->nullable();
        });
        (new AccessSeeder)->run();
    }

    public function down(): void
    {
        Schema::table('events', fn (Blueprint $t) => $t->dropColumn(['actor', 'roles', 'module', 'subject', 'ip', 'changes']));
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['username']);
            $t->dropColumn(['username', 'phone', 'active', 'must_change_password', 'session_version', 'last_login_at', 'last_login_ip']);
        });
        Schema::table('roles', function (Blueprint $t) {
            $t->dropUnique(['legacy_key']);
            $t->dropColumn(['active', 'legacy_key', 'description']);
        });
    }
};
