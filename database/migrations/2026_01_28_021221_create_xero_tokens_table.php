<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('xero_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->text('access_token');
            $table->text('refresh_token');
            $table->integer('expires_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xero_tokens');
    }
};
