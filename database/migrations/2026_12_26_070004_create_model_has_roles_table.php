<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('permission.table_names.model_has_roles'), function (Blueprint $table) {
            $pivotKey = config('permission.column_names.role_pivot_key') ?? 'role_id';
            $morphKey = config('permission.column_names.model_morph_key');

            $table->unsignedBigInteger($pivotKey);
            $table->string('model_type');
            $table->unsignedBigInteger($morphKey);
            $table->index([$morphKey, 'model_type'], 'model_has_roles_model_id_model_type_index');
            $table->foreign($pivotKey)->references('id')->on(config('permission.table_names.roles'))->cascadeOnDelete();
            $table->primary([$pivotKey, $morphKey, 'model_type'], 'model_has_roles_role_model_type_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('permission.table_names.model_has_roles'));
    }
};
