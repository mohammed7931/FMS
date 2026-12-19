<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('roles', function(Blueprint $t){ $t->id(); $t->string('code',30)->unique(); $t->string('name',100); $t->timestamps(); });
        Schema::create('users', function(Blueprint $t){ $t->id(); $t->foreignId('role_id')->constrained()->restrictOnDelete(); $t->string('name',150); $t->string('email',254)->unique(); $t->string('password'); $t->boolean('is_active')->default(true); $t->rememberToken(); $t->timestamps(); });
        Schema::create('fuel_types', function(Blueprint $t){ $t->id(); $t->string('code',20)->unique(); $t->string('name',50); $t->timestamps(); });
        Schema::create('locations', function(Blueprint $t){ $t->id(); $t->string('name',150); $t->string('name_key',150)->unique(); $t->string('address'); $t->boolean('is_active')->default(true); $t->timestamps(); });
        Schema::create('vehicles', function(Blueprint $t){ $t->id(); $t->foreignId('location_id')->constrained()->restrictOnDelete(); $t->foreignId('fuel_type_id')->constrained()->restrictOnDelete(); $t->string('plate_number',50); $t->string('plate_key',50)->unique(); $t->string('responsible_person',150); $t->boolean('is_active')->default(true); $t->timestamps(); });
        Schema::create('generators', function(Blueprint $t){ $t->id(); $t->foreignId('location_id')->constrained()->restrictOnDelete(); $t->foreignId('fuel_type_id')->constrained()->restrictOnDelete(); $t->string('name',150); $t->string('name_key',150); $t->unique(['location_id','name_key']); $t->boolean('is_active')->default(true); $t->timestamps(); });
        Schema::create('funding_sources', function(Blueprint $t){ $t->id(); $t->string('name',150); $t->string('name_key',150)->unique(); $t->boolean('is_self')->default(false); $t->boolean('is_active')->default(true); $t->timestamps(); });
        Schema::create('funding_balances', function(Blueprint $t){ $t->id(); $t->foreignId('funding_source_id')->constrained()->restrictOnDelete(); $t->foreignId('fuel_type_id')->constrained()->restrictOnDelete(); $t->bigInteger('balance_cl')->default(0); $t->unique(['funding_source_id','fuel_type_id']); $t->timestamps(); });
        Schema::create('fuel_operations', function(Blueprint $t){ $t->id(); $t->string('operation_no',40)->unique(); $t->string('kind',12); $t->foreignId('created_by')->constrained('users')->restrictOnDelete(); $t->string('creator_snapshot',150); $t->timestamp('created_at'); });
        Schema::create('operation_versions', function(Blueprint $t){
            $t->id(); $t->foreignId('operation_id')->constrained('fuel_operations')->restrictOnDelete(); $t->unsignedInteger('revision'); $t->unique(['operation_id','revision']); $t->uuid('request_key')->unique(); $t->string('request_hash',64);
            $t->foreignId('funding_balance_id')->constrained()->restrictOnDelete(); $t->date('effective_date'); $t->bigInteger('quantity_cl'); $t->string('supply_method',12)->nullable();
            $t->foreignId('location_id')->nullable()->constrained()->restrictOnDelete(); $t->foreignId('vehicle_id')->nullable()->constrained()->restrictOnDelete(); $t->foreignId('generator_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('location_snapshot',150)->nullable(); $t->string('asset_snapshot',150)->nullable(); $t->string('responsible_snapshot',150)->nullable(); $t->string('source_snapshot',150); $t->text('notes')->nullable(); $t->text('correction_reason')->nullable(); $t->boolean('duplicate_confirmed')->default(false); $t->json('duplicate_refs')->nullable();
            $t->foreignId('posted_by')->constrained('users')->restrictOnDelete(); $t->string('poster_snapshot',150); $t->timestamp('created_at');
            foreach (['funding_balance_id','location_id','vehicle_id','generator_id'] as $column) $t->index([$column,'effective_date']);
        });
        Schema::create('stock_movements', function(Blueprint $t){ $t->id(); $t->foreignId('version_id')->constrained('operation_versions')->restrictOnDelete(); $t->foreignId('funding_balance_id')->constrained()->restrictOnDelete(); $t->string('movement_kind',12); $t->foreignId('reversal_of_id')->nullable()->unique()->constrained('stock_movements')->restrictOnDelete(); $t->bigInteger('delta_cl'); $t->date('effective_date'); $t->timestamp('created_at'); $t->unique(['version_id','movement_kind']); $t->index(['funding_balance_id','effective_date','id']); });
        Schema::create('audit_logs', function(Blueprint $t){ $t->id(); $t->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete(); $t->string('actor_snapshot',150); $t->string('event',60); $t->string('entity_type',60); $t->unsignedBigInteger('entity_id')->nullable(); $t->json('before_data')->nullable(); $t->json('after_data')->nullable(); $t->text('reason')->nullable(); $t->timestamp('created_at'); $t->index(['actor_id','created_at']); $t->index(['entity_type','entity_id']); });
        Schema::create('settings', function(Blueprint $t){ $t->id(); $t->string('key',100)->unique(); $t->json('value')->nullable(); $t->string('category',40); $t->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete(); $t->timestamps(); });
        Schema::create('sessions', function(Blueprint $t){ $t->string('id')->primary(); $t->foreignId('user_id')->nullable()->index(); $t->string('ip_address',45)->nullable(); $t->text('user_agent')->nullable(); $t->longText('payload'); $t->integer('last_activity')->index(); });
        Schema::create('cache', function(Blueprint $t){ $t->string('key')->primary(); $t->mediumText('value'); $t->integer('expiration'); });
        Schema::create('cache_locks', function(Blueprint $t){ $t->string('key')->primary(); $t->string('owner'); $t->integer('expiration'); });
    }
    public function down(): void {
        foreach (['cache_locks','cache','sessions','settings','audit_logs','stock_movements','operation_versions','fuel_operations','funding_balances','funding_sources','generators','vehicles','locations','fuel_types','users','roles'] as $table) Schema::dropIfExists($table);
    }
};
