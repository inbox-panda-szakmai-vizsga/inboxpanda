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
        Schema::create('attachment_chat_message', function (Blueprint $table) {
            $table->foreignId('chat_message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attachment_id')->index()->constrained()->cascadeOnDelete();

            $table->primary(['chat_message_id', 'attachment_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attachment_chat_message');
    }
};
