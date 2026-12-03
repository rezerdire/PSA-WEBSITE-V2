<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_attempts', function (Blueprint $table): void {
            $table->id();
            $table->string('psa_id', 100);
            $table->string('psa_id_normalized', 100);
            $table->text('attendee_name');
            $table->string('action', 20);
            $table->string('status', 20);
            $table->string('failure_stage', 20)->nullable();
            $table->timestamps();
            $table->index(['psa_id_normalized', 'action', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_attempts');
    }
};
