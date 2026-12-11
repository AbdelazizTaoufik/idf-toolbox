<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The original `create_submissions_table` migration never declared `id`
     * as the primary key, so on any database that already ran it before this
     * fix, the column has no unique/primary index. That silently worked
     * until now because nothing referenced `submissions.id` via a foreign
     * key. The new submission_marks/comments/comment_views tables need to,
     * so the missing primary key is added here for already-migrated
     * databases. The `create_submissions_table` migration itself has also
     * been fixed to declare the primary key directly, so fresh databases
     * (including the SQLite test database, which cannot alter a primary key
     * in after table creation) already have it and this is a no-op there.
     *
     * @return void
     */
    public function up()
    {
        if ($this->submissionsAlreadyHasPrimaryKey()) {
            return;
        }

        Schema::table('submissions', function (Blueprint $table) {
            $table->primary('id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }

    private function submissionsAlreadyHasPrimaryKey(): bool
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return true;
        }

        return count(DB::select("SHOW KEYS FROM submissions WHERE Key_name = 'PRIMARY'")) > 0;
    }
};
