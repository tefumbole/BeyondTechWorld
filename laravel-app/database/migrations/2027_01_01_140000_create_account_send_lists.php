<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAccountSendLists extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('account_send_lists')) {
            Schema::create('account_send_lists', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('cloud_tenant_id')->default(0)->index();
                $table->unsignedInteger('mai_session_id')->default(0)->index();
                $table->string('name', 191);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('account_send_list_members')) {
            Schema::create('account_send_list_members', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('send_list_id')->index();
                $table->string('phone', 32);
                $table->timestamps();
                $table->unique(['send_list_id', 'phone'], 'account_send_list_phone');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('account_send_list_members');
        Schema::dropIfExists('account_send_lists');
    }
}
