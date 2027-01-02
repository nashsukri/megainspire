<?php

use App\Modules\Identity\Support\PermissionCatalogue;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Expenses: companies, who may use them, and personal/company expenses.
 */
return new class extends Migration
{
    private const PERMISSIONS = ['expenses.use', 'expenses.manage_companies'];

    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160)->unique();
            $table->string('registration_no', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('company_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('member');
            $table->timestamps();

            $table->unique(['company_id', 'user_id']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // Empty = personal expense, visible to its owner only.
            $table->foreignId('company_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('spent_on');
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3)->default('MYR');
            $table->string('category', 40);
            $table->string('merchant', 160)->nullable();
            $table->string('payment_method', 20)->default('cash');
            $table->boolean('paid_personally')->default(false);
            $table->date('reimbursed_on')->nullable();
            $table->foreignId('reimbursed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('receipt_name')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'spent_on']);
            $table->index(['company_id', 'spent_on']);
        });

        $this->grantPermissionsToExistingRoles();
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('company_user');
        Schema::dropIfExists('companies');
        Permission::query()->whereIn('name', self::PERMISSIONS)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Live sites are seeded only on their first deploy, so the new permissions are added here. Other
     * permissions are left alone: roles may have been customised. New sites get them from the seeder.
     */
    private function grantPermissionsToExistingRoles(): void
    {
        if (! Role::query()->exists()) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        foreach (PermissionCatalogue::matrix() as $name => $permissions) {
            Role::query()->where('name', $name)->where('guard_name', 'web')->first()
                ?->givePermissionTo(array_values(array_intersect(self::PERMISSIONS, $permissions)));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
