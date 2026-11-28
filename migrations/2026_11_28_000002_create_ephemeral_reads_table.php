<?php

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

/*
 * "From reading" mode: each recipient's own countdown, started the first time they saw the message. Their
 * copy goes when it runs out; the message itself goes when every recipient's has.
 */
return Migration::createTable('ephemeral_reads', function (Blueprint $table) {
    $table->unsignedInteger('message_id');
    $table->foreign('message_id')->references('id')->on('dialog_messages')->cascadeOnDelete();
    $table->unsignedInteger('user_id');
    $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
    $table->dateTime('expires_at');

    $table->primary(['message_id', 'user_id']);
});
