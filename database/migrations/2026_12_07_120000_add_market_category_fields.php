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
            $table->unsignedSmallInteger('level')->nullable()->after('parent_id');
            $table->unsignedInteger('source_id')->nullable()->after('level');
            $table->unique(['module', 'source_id']);
        });

        foreach (['properties', 'classifieds', 'vacancies'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->json('legacy')->nullable();
            });
        }

        Schema::table('vacancies', function (Blueprint $table) {
            $table->string('kind', 16)->default('offer')->after('category_id');
        });

        $this->remember('classifieds', function (object $row): array {
            $category = DB::table('categories')->where('id', $row->category_id)->first(['id', 'slug']);

            return [
                'category_id' => $row->category_id,
                'category_slug' => $category->slug ?? null,
            ];
        });

        $this->remember('properties', fn (object $row): array => [
            'type' => $row->type,
            'deal' => $row->deal,
            'condition' => $row->condition,
            'vacation_type' => $row->vacation_type,
        ]);

        $this->remember('vacancies', fn (object $row): array => [
            'category_id' => $row->category_id,
            'employment_type' => $row->employment_type,
        ]);
    }

    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropColumn(['kind', 'legacy']);
        });

        Schema::table('classifieds', function (Blueprint $table) {
            $table->dropColumn('legacy');
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('legacy');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['module', 'source_id']);
            $table->dropColumn(['level', 'source_id']);
        });
    }

    /**
     * @param  callable(object): array<string, mixed>  $payload
     */
    private function remember(string $table, callable $payload): void
    {
        DB::table($table)->orderBy('id')->chunkById(200, function ($rows) use ($table, $payload): void {
            foreach ($rows as $row) {
                DB::table($table)->where('id', $row->id)->update([
                    'legacy' => json_encode($payload($row), JSON_UNESCAPED_UNICODE),
                ]);
            }
        });
    }
};
