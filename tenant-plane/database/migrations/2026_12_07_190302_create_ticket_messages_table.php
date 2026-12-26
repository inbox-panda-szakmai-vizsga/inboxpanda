<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->index()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->string('sender_type', 50)->default('system');
            $table->text('content');
            $table->string('message_type')->default('public');
            $table->foreignId('reply_to')->nullable()->index()->constrained('ticket_messages')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_messages');
    }
};
