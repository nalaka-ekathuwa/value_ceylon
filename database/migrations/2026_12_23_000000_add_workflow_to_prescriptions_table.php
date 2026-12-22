<?php

use App\Models\Prescription;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('prescriptions', 'files')) {
            Schema::table('prescriptions', function (Blueprint $table) {
                $table->text('files')->nullable();
                $table->string('status', 20)->default('new');
                $table->text('seller_note')->nullable();
                $table->timestamp('seller_viewed_at')->nullable();
            });
        }

        // Rows from the old form: seller_id holds a shop id, and the image sits under public/.
        foreach (DB::table('prescriptions')->whereNull('files')->get() as $row) {
            $files = [];
            $old = public_path((string) $row->prescription);

            if ($row->prescription && is_file($old)) {
                $path = $row->id . '/' . basename($old);
                Prescription::disk()->put($path, file_get_contents($old));
                $files[] = $path;
            }

            DB::table('prescriptions')->where('id', $row->id)->update([
                'files' => json_encode($files),
                'seller_id' => DB::table('shops')->where('id', $row->seller_id)->value('user_id'),
                'prescription' => $files[0] ?? $row->prescription,
            ]);

            if ($files) {
                unlink($old);
                @rmdir(dirname($old));
            }
        }
    }

    public function down()
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn(['files', 'status', 'seller_note', 'seller_viewed_at']);
        });
    }
};
