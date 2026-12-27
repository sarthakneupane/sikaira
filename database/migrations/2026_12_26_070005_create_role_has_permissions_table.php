<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('permission.table_names.role_has_permissions'), function (Blueprint $table) {
            $permissionKey = config('permission.column_names.permission_pivot_key') ?? 'permission_id';
            $roleKey = config('permission.column_names.role_pivot_key') ?? 'role_id';

            $table->unsignedBigInteger($permissionKey);
            $table->unsignedBigInteger($roleKey);
            $table->foreign($permissionKey)->references('id')->on(config('permission.table_names.permissions'))->cascadeOnDelete();
            $table->foreign($roleKey)->references('id')->on(config('permission.table_names.roles'))->cascadeOnDelete();
            $table->primary([$permissionKey, $roleKey], 'role_has_permissions_permission_id_role_id_primary');
        });

        app('cache')
            ->store(config('permission.cache.store') !== 'default' ? config('permission.cache.store') : null)
            ->forget(config('permission.cache.key'));
    }

    public function down(): void
    {
        Schema::dropIfExists(config('permission.table_names.role_has_permissions'));
    }
};
