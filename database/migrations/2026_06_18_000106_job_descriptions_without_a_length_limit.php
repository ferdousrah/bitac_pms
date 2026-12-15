<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A job's description — often a numbered list of what is to be supplied —
 * travels RFQ → quotation line → work order line. Those columns were
 * VARCHAR(500) / (255) / (255), so a long description could not be quoted
 * (RFQ #64: the form refused it with an error nobody saw) and would have
 * failed again when the work order copied it. All three are TEXT now; the
 * forms' only cap (max:20000) keeps a submission inside what TEXT holds
 * (65,535 bytes = ~21,800 Bangla characters).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE rfq_items MODIFY job_description TEXT NULL');
        DB::statement('ALTER TABLE quotation_items MODIFY description TEXT NOT NULL');
        DB::statement('ALTER TABLE work_order_items MODIFY description TEXT NULL');
    }

    public function down(): void
    {
        // Narrowing cuts anything longer; shorten those rows first so the ALTER succeeds.
        DB::statement('UPDATE rfq_items SET job_description = LEFT(job_description, 500) WHERE CHAR_LENGTH(job_description) > 500');
        DB::statement('UPDATE quotation_items SET description = LEFT(description, 255) WHERE CHAR_LENGTH(description) > 255');
        DB::statement('UPDATE work_order_items SET description = LEFT(description, 255) WHERE CHAR_LENGTH(description) > 255');
        DB::statement('ALTER TABLE rfq_items MODIFY job_description VARCHAR(500) NULL');
        DB::statement('ALTER TABLE quotation_items MODIFY description VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE work_order_items MODIFY description VARCHAR(255) NULL');
    }
};
