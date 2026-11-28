<?php

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

/*
 * One row per message sent while a timer was on: the timer it was sent with (a later change never touches
 * it), when it goes (`expires_at`: at sending in "from sending" mode, once every recipient has read it in
 * "from reading" mode) and the safety cap (`max_at`). A message without a row never disappears.
 */
return Migration::createTable('ephemeral_message_expiry', function (Blueprint $table) {
    $table->unsignedInteger('message_id')->primary();
    $table->foreign('message_id')->references('id')->on('dialog_messages')->cascadeOnDelete();
    $table->unsignedInteger('dialog_id');
    $table->foreign('dialog_id')->references('id')->on('dialogs')->cascadeOnDelete();
    $table->unsignedInteger('author_id')->nullable();
    $table->foreign('author_id')->references('id')->on('users')->nullOnDelete();
    $table->unsignedInteger('seconds');
    $table->string('mode', 8);
    $table->dateTime('expires_at')->nullable();
    $table->dateTime('max_at');

    // A read looks up the conversation's messages still waiting to be read (expires_at null).
    $table->index(['dialog_id', 'expires_at']);
    $table->index('expires_at');
    $table->index('max_at');
});
