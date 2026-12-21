<?php

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

/*
 * A conversation's timer, one row per dialog, so core's own table is left alone. No row means no timer,
 * unless the admin forces one on every conversation.
 */
return Migration::createTable('ephemeral_dialogs', function (Blueprint $table) {
    $table->unsignedInteger('dialog_id')->primary();
    $table->foreign('dialog_id')->references('id')->on('dialogs')->cascadeOnDelete();
    $table->unsignedInteger('seconds');
    $table->string('mode', 8);
    $table->unsignedInteger('set_by_user_id')->nullable();
    $table->foreign('set_by_user_id')->references('id')->on('users')->nullOnDelete();
    $table->dateTime('set_at');
});
