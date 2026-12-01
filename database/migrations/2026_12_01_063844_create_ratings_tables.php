<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_ratings', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('attendee_id');
            $table->integer('event_id');
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->unique(['attendee_id', 'event_id'], 'uq_attendee_event_rating');
            $table->foreign('attendee_id', 'fk_event_ratings_attendee')
                ->references('id')->on('attendees')->onDelete('cascade');
            $table->foreign('event_id', 'fk_event_ratings_event')
                ->references('id')->on('events')->onDelete('cascade');
        });

        Schema::create('session_ratings', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('attendee_id');
            $table->integer('session_id');
            $table->unsignedTinyInteger('rating');
            $table->dateTime('created_at')->useCurrent();

            $table->unique(['attendee_id', 'session_id'], 'uq_attendee_session_rating');
            $table->foreign('attendee_id', 'fk_session_ratings_attendee')
                ->references('id')->on('attendees')->onDelete('cascade');
            $table->foreign('session_id', 'fk_session_ratings_session')
                ->references('id')->on('sessions')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_ratings');
        Schema::dropIfExists('event_ratings');
    }
};
