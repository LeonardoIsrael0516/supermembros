<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_domains', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->string('domain'); // ex: minhaplataforma.com
            $table->enum('status', ['pending', 'active', 'invalid'])->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique('domain');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_domains');
    }
};
