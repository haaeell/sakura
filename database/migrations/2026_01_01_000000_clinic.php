<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('role')->default('disabled'));
        Schema::create('catalog', function (Blueprint $t) {
            $t->id();
            $t->string('kind');
            $t->string('name');
            $t->json('data');
            $t->boolean('active')->default(true);
            $t->unique(['kind', 'name']);
        });
        Schema::create('patients', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('nik')->unique()->nullable();
            $t->date('birth');
            $t->string('sex');
            $t->json('profile');
        });
        Schema::create('visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('patient_id')->constrained();
            $t->string('type');
            $t->json('order_data');
            $t->timestamps();
        });
        Schema::create('tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('visit_id')->constrained();
            $t->string('unit');
            $t->string('status')->default('Belum');
            $t->json('results')->nullable();
            $t->string('photo')->nullable();
            $t->integer('version')->default(0);
            $t->foreignId('author')->nullable()->constrained('users');
            $t->timestamps();
            $t->unique(['visit_id', 'unit']);
        });
        Schema::create('task_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained('tasks');
            $t->integer('version');
            $t->foreignId('author')->constrained('users');
            $t->json('results');
            $t->string('photo')->nullable();
            $t->string('status');
            $t->timestamp('created_at');
            $t->unique(['task_id', 'version']);
        });
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('action');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['events', 'task_versions', 'tasks', 'visits', 'patients', 'catalog'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};
