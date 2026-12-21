<?php

use App\Support\SamplePlan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $table->string('specimen', 80);
            $table->unsignedInteger('sequence')->default(1);
            $table->json('tests');
            $table->timestamps();
            $table->unique(['visit_id', 'specimen', 'sequence']);
        });

        DB::table('visits')->orderBy('id')->chunkById(100, function ($visits) {
            foreach ($visits as $visit) {
                SamplePlan::createForVisit($visit->id, json_decode($visit->order_data, true));
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('samples');
    }
};
