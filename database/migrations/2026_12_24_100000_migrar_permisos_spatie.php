<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $teams = config('permission.teams');
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $pivotRole = $columnNames['role_pivot_key'] ?? 'role_id';
        $pivotPermission = $columnNames['permission_pivot_key'] ?? 'permission_id';

        throw_if(empty($tableNames), Exception::class, 'Error: config/permission.php not loaded. Run [php artisan config:clear] and try again.');
        throw_if($teams && empty($columnNames['team_foreign_key'] ?? null), Exception::class, 'Error: team_foreign_key on config/permission.php not loaded. Run [php artisan config:clear] and try again.');

        Schema::create($tableNames['permissions'], static function (Blueprint $table) {
            // $table->engine('InnoDB');
            $table->bigIncrements('id'); // permission id
            $table->string('name');       // For MyISAM use string('name', 225); // (or 166 for InnoDB with Redundant/Compact row format)
            $table->string('guard_name'); // For MyISAM use string('guard_name', 25);
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        Schema::table('roles', fn (Blueprint $t) => $t->renameColumn('nombre', 'name'));
        Schema::table('roles', fn (Blueprint $t) => $t->string('guard_name', 40)->default('web'));

        Schema::create($tableNames['model_has_permissions'], static function (Blueprint $table) use ($tableNames, $columnNames, $pivotPermission, $teams) {
            $table->unsignedBigInteger($pivotPermission);

            $table->string('model_type');
            $table->unsignedBigInteger($columnNames['model_morph_key']);
            $table->index([$columnNames['model_morph_key'], 'model_type'], 'model_has_permissions_model_id_model_type_index');

            $table->foreign($pivotPermission)
                ->references('id') // permission id
                ->on($tableNames['permissions'])
                ->onDelete('cascade');
            if ($teams) {
                $table->unsignedBigInteger($columnNames['team_foreign_key']);
                $table->index($columnNames['team_foreign_key'], 'model_has_permissions_team_foreign_key_index');

                $table->primary([$columnNames['team_foreign_key'], $pivotPermission, $columnNames['model_morph_key'], 'model_type'],
                    'model_has_permissions_permission_model_type_primary');
            } else {
                $table->primary([$pivotPermission, $columnNames['model_morph_key'], 'model_type'],
                    'model_has_permissions_permission_model_type_primary');
            }

        });

        Schema::create($tableNames['model_has_roles'], static function (Blueprint $table) use ($tableNames, $columnNames, $pivotRole, $teams) {
            $table->unsignedBigInteger($pivotRole);

            $table->string('model_type');
            $table->unsignedBigInteger($columnNames['model_morph_key']);
            $table->index([$columnNames['model_morph_key'], 'model_type'], 'model_has_roles_model_id_model_type_index');

            $table->foreign($pivotRole)
                ->references('id') // role id
                ->on($tableNames['roles'])
                ->onDelete('cascade');
            if ($teams) {
                $table->unsignedBigInteger($columnNames['team_foreign_key']);
                $table->index($columnNames['team_foreign_key'], 'model_has_roles_team_foreign_key_index');

                $table->primary([$columnNames['team_foreign_key'], $pivotRole, $columnNames['model_morph_key'], 'model_type'],
                    'model_has_roles_role_model_type_primary');
            } else {
                $table->primary([$pivotRole, $columnNames['model_morph_key'], 'model_type'],
                    'model_has_roles_role_model_type_primary');
            }
        });

        Schema::create($tableNames['role_has_permissions'], static function (Blueprint $table) use ($tableNames, $pivotRole, $pivotPermission) {
            $table->unsignedBigInteger($pivotPermission);
            $table->unsignedBigInteger($pivotRole);

            $table->foreign($pivotPermission)
                ->references('id') // permission id
                ->on($tableNames['permissions'])
                ->onDelete('cascade');

            $table->foreign($pivotRole)
                ->references('id') // role id
                ->on($tableNames['roles'])
                ->onDelete('cascade');

            $table->primary([$pivotPermission, $pivotRole], 'role_has_permissions_permission_id_role_id_primary');
        });

        DB::transaction(function () {
            $claves = array_merge(array_keys(Role::PERMISOS), Role::ADMIN);
            foreach ($claves as $clave) {
                DB::table('permissions')->insert(['name' => $clave, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
            }
            $ids = DB::table('permissions')->pluck('id', 'name');
            foreach (DB::table('roles')->get() as $rol) {
                $permisos = $rol->administrador ? $claves : Role::efectivos(json_decode($rol->permisos, true, 512, JSON_THROW_ON_ERROR));
                foreach ($permisos as $clave) {
                    DB::table('role_has_permissions')->insert(['permission_id' => $ids[$clave], 'role_id' => $rol->id]);
                }
            }
            $usuarios = DB::table('users')->whereNotNull('role_id');
            DB::table('model_has_roles')->insertUsing(['role_id', 'model_type', 'model_id'],
                (clone $usuarios)->selectRaw('role_id, ? as model_type, id', [User::class]));
            if ($usuarios->count() !== DB::table('model_has_roles')->count()) {
                throw new RuntimeException('Faltan usuarios por migrar.');
            }
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('role_id'));
        Schema::table('roles', fn (Blueprint $table) => $table->dropColumn('permisos'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableNames = config('permission.table_names');

        throw_if(empty($tableNames), Exception::class, 'Error: config/permission.php not found and defaults could not be merged. Please publish the package configuration before proceeding, or drop the tables manually.');

        if (DB::table('model_has_roles')->select('model_id')->groupBy('model_id')->havingRaw('COUNT(*) > 1')->exists()
            || DB::table('model_has_permissions')->exists()) {
            throw new RuntimeException('La versión previa no admite roles múltiples ni permisos directos.');
        }
        Schema::table('roles', fn (Blueprint $t) => $t->json('permisos')->nullable());
        Schema::table('users', fn (Blueprint $t) => $t->foreignId('role_id')->nullable()->constrained('roles')->restrictOnDelete());
        foreach (DB::table('roles')->get() as $rol) {
            $permisos = DB::table('role_has_permissions')->join('permissions', 'permission_id', '=', 'permissions.id')->where('role_id', $rol->id)->pluck('permissions.name');
            DB::table('roles')->where('id', $rol->id)->update(['permisos' => $rol->administrador ? '[]' : $permisos->toJson()]);
        }
        foreach (DB::table('model_has_roles')->get() as $row) {
            DB::table('users')->where('id', $row->model_id)->update(['role_id' => $row->role_id]);
        }
        Schema::drop($tableNames['role_has_permissions']);
        Schema::drop($tableNames['model_has_roles']);
        Schema::drop($tableNames['model_has_permissions']);
        Schema::table('roles', fn (Blueprint $t) => $t->dropColumn('guard_name'));
        Schema::table('roles', fn (Blueprint $t) => $t->renameColumn('name', 'nombre'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Schema::drop($tableNames['permissions']);
    }
};
