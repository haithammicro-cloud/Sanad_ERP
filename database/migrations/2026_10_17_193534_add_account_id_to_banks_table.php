<?php

use App\Models\Account;
use App\Models\Bank;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * T-36: حسابات فرعية للبنوك تحت حساب 1101
     */
    public function up(): void
    {
        if (Schema::hasTable('banks') && ! Schema::hasColumn('banks', 'account_id')) {
            Schema::table('banks', function (Blueprint $table) {
                $table->foreignId('account_id')
                    ->nullable()
                    ->after('current_balance')
                    ->constrained('accounts')
                    ->restrictOnDelete();
            });

            // Backfill existing banks
            if (Schema::hasTable('accounts')) {
                $parentAccount = Account::where('code', '1101')->first();
                if ($parentAccount) {
                    $banks = Bank::whereNull('account_id')->get();
                    foreach ($banks as $index => $bank) {
                        $code = '1101'.str_pad($index + 1, 2, '0', STR_PAD_LEFT);
                        $subAccount = Account::firstOrCreate(
                            ['code' => $code],
                            [
                                'name' => $bank->name.' - '.$bank->branch,
                                'type' => 'asset',
                                'parent_id' => $parentAccount->id,
                            ]
                        );
                        $bank->update(['account_id' => $subAccount->id]);
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('banks') && Schema::hasColumn('banks', 'account_id')) {
            Schema::table('banks', function (Blueprint $table) {
                $table->dropForeign(['account_id']);
                $table->dropColumn('account_id');
            });
        }
    }
};
