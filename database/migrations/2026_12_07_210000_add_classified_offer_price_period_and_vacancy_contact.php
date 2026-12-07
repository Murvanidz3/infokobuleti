<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('classified_offer', 16)->nullable();
        });

        Schema::table('classifieds', function (Blueprint $table) {
            $table->string('price_period', 16)->nullable();
        });

        Schema::table('vacancies', function (Blueprint $table) {
            $table->string('contact_name', 120)->nullable();
        });

        DB::table('categories')->whereIn('slug', ['momsaxureba', 'services'])->update(['classified_offer' => 'service']);
        DB::table('categories')->where('slug', 'gaqiraveba')->update(['classified_offer' => 'rental']);
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('classified_offer');
        });

        Schema::table('classifieds', function (Blueprint $table) {
            $table->dropColumn('price_period');
        });

        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropColumn('contact_name');
        });
    }
};
