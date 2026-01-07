<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('users', function (Blueprint $table) {
        $table->string('distributor_code')->nullable()->unique();
        $table->foreignId('linked_distributor_id')->nullable()->constrained('users');
    });
}

public function down()
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropForeign(['linked_distributor_id']);
        $table->dropColumn(['distributor_code', 'linked_distributor_id']);
    });
}
};
