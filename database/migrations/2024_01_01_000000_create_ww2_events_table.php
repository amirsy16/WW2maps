<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ww2_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('title');
            $table->date('date');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->string('type');
            $table->string('side');
            $table->unsignedTinyInteger('importance');
            $table->text('description');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ww2_events');
    }
};
