<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tags')) {
            Schema::create('tags', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('users')->cascadeOnDelete();
                $table->string('name');
                $table->string('slug', 191);
                $table->string('color', 16)->default('#6366f1');
                $table->boolean('is_auto')->default(false); // criada pelo sistema (não-removível pelo user)
                $table->timestamps();
                $table->unique(['tenant_id', 'slug']);
            });
        }

        if (! Schema::hasTable('customer_tags')) {
            Schema::create('customer_tags', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['tag_id', 'user_id']);
                $table->index(['user_id']);
            });
        }

        if (! Schema::hasTable('customer_events')) {
            Schema::create('customer_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('type', 64); // ex: cadastrou, comprou, concluiu_aula
                $table->uuid('product_id')->nullable();
                $table->json('payload')->nullable();
                $table->timestamps();
                $table->index(['tenant_id', 'user_id', 'type']);
                $table->index(['tenant_id', 'type', 'created_at']);
                $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
            });
        }

        Schema::create('crm_boards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->uuid('product_id')->nullable(); // board pode ser por produto ou geral
            $table->timestamps();
            $table->index(['tenant_id', 'position']);
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
        });

        Schema::create('crm_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained('crm_boards')->cascadeOnDelete();
            $table->string('name');
            $table->string('color', 16)->default('#6366f1');
            $table->unsignedInteger('position')->default(0);
            $table->string('auto_event', 64)->nullable(); // se setado, cards são movidos automaticamente quando o usuário aciona este evento
            $table->timestamps();
            $table->index(['board_id', 'position']);
        });

        Schema::create('crm_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained('crm_boards')->cascadeOnDelete();
            $table->foreignId('stage_id')->constrained('crm_stages')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('last_moved_at')->nullable();
            $table->timestamps();
            $table->unique(['board_id', 'user_id']); // 1 card por user por board
            $table->index(['stage_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_cards');
        Schema::dropIfExists('crm_stages');
        Schema::dropIfExists('crm_boards');
        Schema::dropIfExists('customer_events');
        Schema::dropIfExists('customer_tags');
        Schema::dropIfExists('tags');
    }
};
