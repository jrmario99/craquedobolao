<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // PostgreSQL: converte integer → varchar preservando valores existentes
        DB::statement('ALTER TABLE leagues ALTER COLUMN api_id TYPE varchar(50) USING api_id::varchar');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE leagues ALTER COLUMN api_id TYPE integer USING api_id::integer');
    }
};
