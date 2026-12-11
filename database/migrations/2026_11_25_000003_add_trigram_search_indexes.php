<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::statement('CREATE INDEX events_name_trgm_index ON events USING gin (lower(name) gin_trgm_ops)');
        DB::statement('CREATE INDEX orders_order_number_trgm_index ON orders USING gin (lower(order_number) gin_trgm_ops)');
        DB::statement('CREATE INDEX events_title_trgm_index ON events USING gin (lower(title) gin_trgm_ops)');
        DB::statement('DROP INDEX IF EXISTS events_title_trgm_index');
        }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS events_name_trgm_index');
        DB::statement('DROP INDEX IF EXISTS orders_order_number_trgm_index');
    }
};
