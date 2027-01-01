<?php

/*
 * This file is part of datlechin/flarum-mail-health.
 *
 * Copyright (c) 2027 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

return Migration::createTable('mail_failures', function (Blueprint $table): void {
    $table->increments('id');
    $table->unsignedInteger('user_id')->nullable();
    $table->text('reason');
    $table->char('fingerprint', 40)->index();
    $table->dateTime('created_at')->index();
    $table->dateTime('resolved_at')->nullable()->index();

    $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
});
