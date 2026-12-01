<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddRegistrationSettingsToMagasinsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('magasins', function (Blueprint $table) {
            $table->boolean('registration_open')->default(false);
            $table->string('registration_season')->nullable();
            $table->dateTime('registration_opens_at')->nullable();
            $table->dateTime('registration_closes_at')->nullable();
            $table->text('registration_closed_message')->nullable();
        });

        // The registration page used to be closed through the maintenance switch: keep the current state.
        DB::table('magasins')
            ->where(function ($q) {
                $q->where('website_under_maintenance', false)->orWhereNull('website_under_maintenance');
            })
            ->update(['registration_open' => true]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('magasins', function (Blueprint $table) {
            $table->dropColumn([
                'registration_open',
                'registration_season',
                'registration_opens_at',
                'registration_closes_at',
                'registration_closed_message',
            ]);
        });
    }
}
