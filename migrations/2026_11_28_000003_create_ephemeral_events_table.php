<?php

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

/*
 * "Ana set messages to disappear after 1 day": shown in the conversation where it happened. Kept apart
 * from dialog_messages, so a timer change sends no notification or email and is never a message itself.
 */
return Migration::createTable('ephemeral_events', function (Blueprint $table) {
    $table->increments('id');
    $table->unsignedInteger('dialog_id');
    $table->foreign('dialog_id')->references('id')->on('dialogs')->cascadeOnDelete();
    $table->unsignedInteger('user_id')->nullable();
    $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
    $table->unsignedInteger('seconds');
    $table->string('mode', 8);
    // The conversation's last message when the timer changed: the note goes after it. Not a foreign key,
    // because that message may itself disappear.
    $table->unsignedInteger('after_message_id')->nullable();
    $table->dateTime('created_at');

    $table->index(['dialog_id', 'created_at']);
});
