<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->increments('prod_cod');
                $table->unsignedInteger('usu_cod')->nullable();
                $table->string('prod_name')->nullable();
                $table->text('prod_description')->nullable();
                $table->decimal('prod_price', 15, 2)->nullable();
                $table->tinyInteger('prod_status')->default(1);
                $table->integer('prod_quantity')->default(0);
                $table->timestamp('prod_date_created')->useCurrent();

                $table->string('name', 150)->nullable();
                $table->string('description', 2000)->nullable();
                $table->string('sku', 50)->nullable()->unique();
                $table->string('barcode', 30)->nullable()->unique();
                $table->unsignedBigInteger('product_category_id')->nullable();
                $table->unsignedBigInteger('measurement_unit_id')->nullable();
                $table->decimal('cost_price', 15, 2)->default(0);
                $table->decimal('sale_price', 15, 2)->default(0);
                $table->decimal('minimum_stock', 15, 3)->default(0);
                $table->text('notes')->nullable();
                $table->boolean('status')->default(true);
                $table->unsignedInteger('created_by')->nullable();
                $table->unsignedInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index('name');
                $table->index('sku');
                $table->index('barcode');
                $table->index('status');

                $table->foreign('product_category_id')->references('id')->on('product_categories')->restrictOnDelete();
                $table->foreign('measurement_unit_id')->references('id')->on('measurement_units')->restrictOnDelete();
                $table->foreign('created_by')->references('usu_cod')->on('users')->nullOnDelete();
                $table->foreign('updated_by')->references('usu_cod')->on('users')->nullOnDelete();
            });

            return;
        }

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'name')) {
                $table->string('name', 150)->nullable();
            }

            if (! Schema::hasColumn('products', 'description')) {
                $table->string('description', 2000)->nullable();
            }

            if (! Schema::hasColumn('products', 'sku')) {
                $table->string('sku', 50)->nullable()->unique();
            }

            if (! Schema::hasColumn('products', 'barcode')) {
                $table->string('barcode', 30)->nullable()->unique();
            }

            if (! Schema::hasColumn('products', 'product_category_id')) {
                $table->unsignedBigInteger('product_category_id')->nullable();
            }

            if (! Schema::hasColumn('products', 'measurement_unit_id')) {
                $table->unsignedBigInteger('measurement_unit_id')->nullable();
            }

            if (! Schema::hasColumn('products', 'cost_price')) {
                $table->decimal('cost_price', 15, 2)->default(0);
            }

            if (! Schema::hasColumn('products', 'sale_price')) {
                $table->decimal('sale_price', 15, 2)->default(0);
            }

            if (! Schema::hasColumn('products', 'minimum_stock')) {
                $table->decimal('minimum_stock', 15, 3)->default(0);
            }

            if (! Schema::hasColumn('products', 'notes')) {
                $table->text('notes')->nullable();
            }

            if (! Schema::hasColumn('products', 'status')) {
                $table->boolean('status')->default(true);
            }

            if (! Schema::hasColumn('products', 'created_by')) {
                $table->unsignedInteger('created_by')->nullable();
            }

            if (! Schema::hasColumn('products', 'updated_by')) {
                $table->unsignedInteger('updated_by')->nullable();
            }

            if (! Schema::hasColumn('products', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }

            if (! Schema::hasColumn('products', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }

            if (! Schema::hasColumn('products', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (! $this->hasIndex('products', 'products_name_index') && Schema::hasColumn('products', 'name')) {
                $table->index('name');
            }

            if (! $this->hasIndex('products', 'products_sku_index') && Schema::hasColumn('products', 'sku')) {
                $table->index('sku');
            }

            if (! $this->hasIndex('products', 'products_barcode_index') && Schema::hasColumn('products', 'barcode')) {
                $table->index('barcode');
            }

            if (! $this->hasIndex('products', 'products_status_index') && Schema::hasColumn('products', 'status')) {
                $table->index('status');
            }

            if (Schema::hasColumn('products', 'product_category_id') && ! $this->hasForeignKey('products', 'products_product_category_id_foreign')) {
                $table->foreign('product_category_id')->references('id')->on('product_categories')->restrictOnDelete();
            }

            if (Schema::hasColumn('products', 'measurement_unit_id') && ! $this->hasForeignKey('products', 'products_measurement_unit_id_foreign')) {
                $table->foreign('measurement_unit_id')->references('id')->on('measurement_units')->restrictOnDelete();
            }

            if (Schema::hasColumn('products', 'created_by') && ! $this->hasForeignKey('products', 'products_created_by_foreign')) {
                $table->foreign('created_by')->references('usu_cod')->on('users')->nullOnDelete();
            }

            if (Schema::hasColumn('products', 'updated_by') && ! $this->hasForeignKey('products', 'products_updated_by_foreign')) {
                $table->foreign('updated_by')->references('usu_cod')->on('users')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            if ($this->hasForeignKey('products', 'products_product_category_id_foreign')) {
                $table->dropForeign('products_product_category_id_foreign');
            }

            if ($this->hasForeignKey('products', 'products_measurement_unit_id_foreign')) {
                $table->dropForeign('products_measurement_unit_id_foreign');
            }

            if ($this->hasForeignKey('products', 'products_created_by_foreign')) {
                $table->dropForeign('products_created_by_foreign');
            }

            if ($this->hasForeignKey('products', 'products_updated_by_foreign')) {
                $table->dropForeign('products_updated_by_foreign');
            }

            foreach (['name', 'sku', 'barcode', 'status'] as $column) {
                $indexName = 'products_' . $column . '_index';
                if ($this->hasIndex('products', $indexName)) {
                    $table->dropIndex($indexName);
                }
            }
        });

        Schema::table('products', function (Blueprint $table) {
            $columns = [
                'name',
                'description',
                'sku',
                'barcode',
                'product_category_id',
                'measurement_unit_id',
                'cost_price',
                'sale_price',
                'minimum_stock',
                'notes',
                'status',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
                'deleted_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('products', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $indexes = DB::select('SHOW INDEX FROM ' . $table . ' WHERE Key_name = ?', [$indexName]);

        return count($indexes) > 0;
    }

    private function hasForeignKey(string $table, string $constraint): bool
    {
        $database = DB::getDatabaseName();
        $result = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_TYPE = ? AND CONSTRAINT_NAME = ?',
            [$database, $table, 'FOREIGN KEY', $constraint]
        );

        return count($result) > 0;
    }
};
