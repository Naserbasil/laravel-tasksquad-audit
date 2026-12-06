<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->index('owner_id', 'tasks_owner_id_idx');
            $table->index('user_id', 'tasks_user_id_idx');
            $table->index('status_id', 'tasks_status_id_idx');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->index('owner_id', 'projects_owner_id_idx');
            $table->index('user_id', 'projects_user_id_idx');
            $table->index('status_id', 'projects_status_id_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('is_staff', 'users_is_staff_idx');
            $table->index('group_id', 'users_group_id_idx');
            $table->index('role_id', 'users_role_id_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex('tasks_owner_id_idx');
            $table->dropIndex('tasks_user_id_idx');
            $table->dropIndex('tasks_status_id_idx');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex('projects_owner_id_idx');
            $table->dropIndex('projects_user_id_idx');
            $table->dropIndex('projects_status_id_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_is_staff_idx');
            $table->dropIndex('users_group_id_idx');
            $table->dropIndex('users_role_id_idx');
        });
    }
};
