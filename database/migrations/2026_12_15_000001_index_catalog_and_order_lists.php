<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEXES = [
        'products' => [['status', 'id'], ['category_id', 'status', 'id']],
        'orders' => [['deleted_at', 'id']],
        'order_items' => [['order_id', 'deleted_at', 'product_id']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $name => $indexes) {
            Schema::table($name, function (Blueprint $table) use ($indexes) {
                foreach ($indexes as $columns) {
                    $table->index($columns);
                }
            });
        }
    }

    public function down(): void
    {
        // InnoDB can discard the implicit foreign key index when a composite index covers it.
        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach (['products' => 'category_id', 'order_items' => 'order_id'] as $name => $column) {
                if (! Schema::hasIndex($name, [$column])) {
                    Schema::table($name, fn (Blueprint $table) => $table->index($column));
                }
            }
        }

        foreach (self::INDEXES as $name => $indexes) {
            Schema::table($name, function (Blueprint $table) use ($indexes) {
                foreach ($indexes as $columns) {
                    $table->dropIndex($columns);
                }
            });
        }
    }
};
