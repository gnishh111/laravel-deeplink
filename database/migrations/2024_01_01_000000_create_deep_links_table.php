<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = config('deeplink.table', 'deep_links');

        if (Schema::hasTable($tableName)) {
            return;
        }

        Schema::create($tableName, function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique('deep_links_code_unique');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('target', 255);
            $table->string('screen', 200)->nullable();
            $table->text('full_url')->nullable();
            $table->json('params')->nullable();
            $table->string('campaign', 100)->nullable();
            $table->string('source', 100)->nullable();
            $table->string('medium', 100)->nullable();
            $table->unsignedInteger('clicks')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();

            $table->index(['created_by', 'target'], 'deep_links_created_by_target_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('deeplink.table', 'deep_links'));
    }
};
