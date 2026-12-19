<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->string('gloss')->nullable();
            $table->string('category', 20);
            $table->string('level', 8)->default('L1');
            $table->text('description')->nullable();
            $table->string('model_class', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sign_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sign_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('disk', 32)->default('local');
            $table->string('path');
            $table->string('mime')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['sign_id', 'kind']);
        });

        Schema::create('model_registry', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('version', 16);
            $table->string('task', 32);
            $table->string('vocabulary', 64)->nullable();
            $table->string('model', 32);
            $table->string('quant', 16);
            $table->string('path');
            $table->string('sha256', 64);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->float('temperature')->nullable();
            $table->json('metrics')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_registry');
        Schema::dropIfExists('sign_assets');
        Schema::dropIfExists('signs');
    }
};
