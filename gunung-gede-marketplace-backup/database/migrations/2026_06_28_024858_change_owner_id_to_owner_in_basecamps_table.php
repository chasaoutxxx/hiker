<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::table('basecamps', function (Blueprint $table) {
            $table->dropForeign(['owner_id']);
            $table->dropIndex(['owner_id', 'status']);
        });

        Schema::table('basecamps', function (Blueprint $table) {
            $table->string('owner', 255)->nullable()->after('name');
        });

        DB::statement('UPDATE basecamps SET owner = (SELECT name FROM users WHERE users.id = basecamps.owner_id) WHERE owner_id IS NOT NULL');

        Schema::table('basecamps', function (Blueprint $table) {
            $table->dropColumn('owner_id');
            $table->index(['status']);
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::table('basecamps', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        Schema::table('basecamps', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('trail_id')->constrained('users')->onDelete('set null');
        });

        DB::statement('UPDATE basecamps SET owner_id = (SELECT id FROM users WHERE users.name = basecamps.owner) WHERE owner IS NOT NULL');

        Schema::table('basecamps', function (Blueprint $table) {
            $table->dropColumn('owner');
            $table->index(['owner_id', 'status']);
        });

        Schema::enableForeignKeyConstraints();
    }
};
