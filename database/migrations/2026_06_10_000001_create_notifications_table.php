<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->enum('channel', ['sms', 'email']);
            $table->string('recipient')->index();

            $table->text('message');

            $table->enum('priority', ['transactional', 'marketing'])->default('marketing');
            $table->enum('status', ['queued', 'sent', 'delivered', 'failed'])->default('queued');

            $table->string('idempotency_key')->nullable()->unique();

            $table->unsignedInteger('attempts')->default(0);
            $table->jsonb('provider_response')->nullable();

            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['recipient', 'status']);
            $table->index(['priority', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
