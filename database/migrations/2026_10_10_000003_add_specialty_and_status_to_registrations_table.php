<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AddSpecialtyAndStatusToRegistrationsTable extends Migration
{
    /**
     * The old hard-coded categories, converted into specialties so that
     * existing registrations keep their category.
     */
    private $legacyCategories = [
        'Category N°01' => [9, 11, 'mdi-puzzle-outline', '#14b8a6'],
        'Category N°02' => [12, 15, 'mdi-chip', '#8b5cf6'],
        'Category N°03' => [16, 18, 'mdi-rocket-launch-outline', '#f59e0b'],
    ];

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('reference', 20)->nullable()->unique()->after('id');
            $table->foreignId('specialty_id')->nullable()->after('reference')
                ->constrained('specialties')->nullOnDelete();
            $table->string('season', 20)->nullable()->after('specialty_id');
            $table->string('status', 20)->default('pending')->after('season');
            $table->string('student_gender', 10)->nullable()->after('student_birth_date');
            $table->string('student_school')->nullable()->after('student_gender');
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->index(['season', 'specialty_id', 'status']);
        });

        $this->migrateLegacyData();
    }

    private function migrateLegacyData()
    {
        $now = now();
        $position = 0;
        $specialtyIds = [];

        foreach ($this->legacyCategories as $name => [$minAge, $maxAge, $icon, $color]) {
            $position++;
            $specialtyIds[$name] = DB::table('specialties')->insertGetId([
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => "Age between $minAge and $maxAge years.",
                'icon' => $icon,
                'color' => $color,
                'min_age' => $minAge,
                'max_age' => $maxAge,
                'capacity' => 25,
                'is_active' => true,
                'lft' => $position * 2,
                'rgt' => $position * 2 + 1,
                'depth' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('registrations')->orderBy('id')->each(function ($row) use ($specialtyIds) {
            $created = $row->created_at ? Carbon::parse($row->created_at) : now();
            // A season runs from September to June: anything created from July on belongs to the next one.
            $startYear = $created->month >= 7 ? $created->year : $created->year - 1;

            DB::table('registrations')->where('id', $row->id)->update([
                'reference' => 'SF-' . str_pad($row->id, 5, '0', STR_PAD_LEFT),
                'specialty_id' => $specialtyIds[$row->student_category] ?? null,
                'season' => $startYear . '/' . ($startYear + 1),
                'status' => $row->is_accepted == '1' ? 'accepted' : 'pending',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropForeign(['specialty_id']);
            $table->dropIndex(['season', 'specialty_id', 'status']);
            $table->dropUnique(['reference']);
            $table->dropColumn([
                'reference',
                'specialty_id',
                'season',
                'status',
                'student_gender',
                'student_school',
                'notes',
                'admin_notes',
            ]);
        });
    }
}
