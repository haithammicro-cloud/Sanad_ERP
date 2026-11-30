<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Bank extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'branch', 'account_number', 'account_type',
        'swift_code', 'iban', 'current_balance', 'account_id', 'is_active',
    ];

    protected $casts = [
        'current_balance' => 'float',
    ];

    /**
     * احتساب رصيد البنك الفعلي المشتق من واقع قيود اليومية العامة بالدفاتر
     * يعتبر دفتر الأستاذ العام (General Ledger) هو المصدر الوحيد المعتمد للحقيقة (Single Source of Truth)
     * لرصيد البنك المحاسبي، بينما يمثل عمود current_balance السجل البنكي المستقل الذي يُطابق عبر مذكرة التسوية (BNK-01).
     */
    public function balanceAsOf($asOfDate = null): float
    {
        $accountId = $this->account_id;
        if (! $accountId) {
            $account = $this->account;
            $accountId = $account?->id;
        }

        if (! $accountId) {
            $accountId = Account::where('code', 'like', '1101%')
                ->where(function ($q) {
                    $q->where('name', 'like', "%{$this->name}%")
                        ->orWhere('id', $this->account_id);
                })
                ->value('id');
        }

        if (! $accountId && self::count() === 1) {
            $accountId = Account::where('code', '1101')->value('id');
        }

        if ($accountId) {
            $query = DB::table('journal_entry_lines')
                ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
                ->where('journal_entry_lines.account_id', $accountId);

            if ($asOfDate) {
                $date = $asOfDate instanceof Carbon ? $asOfDate->format('Y-m-d') : (string) $asOfDate;
                $query->whereDate('journal_entries.date', '<=', $date);
            }

            $balance = $query->selectRaw('SUM(journal_entry_lines.debit) - SUM(journal_entry_lines.credit) as bal')
                ->value('bal');

            return round((float) ($balance ?? 0), 2);
        }

        return (float) ($this->attributes['current_balance'] ?? 0);
    }

    /**
     * رصيد الحساب البنكي الحالي المشتق من دفتر الأستاذ العام
     */
    public function getCurrentBalanceAttribute(): float
    {
        return $this->balanceAsOf();
    }

    /**
     * إنشاء أو جلب الحساب المحاسبي الفرعي للبنك تحت حساب 1101 (T-36)
     */
    public function ensureAccount(): Account
    {
        if ($this->account_id) {
            $existing = Account::find($this->account_id);
            if ($existing) {
                return $existing;
            }
        }

        $parent = Account::where('code', '1101')->first();
        $nextNum = Account::where('parent_id', $parent?->id)->count() + 1;
        $code = '1101'.str_pad($nextNum, 2, '0', STR_PAD_LEFT);

        while (Account::where('code', $code)->exists()) {
            $nextNum++;
            $code = '1101'.str_pad($nextNum, 2, '0', STR_PAD_LEFT);
        }

        $account = Account::create([
            'code' => $code,
            'name' => $this->name.' - '.$this->branch,
            'type' => 'asset',
            'parent_id' => $parent?->id,
        ]);

        $this->updateQuietly(['account_id' => $account->id]);

        return $account;
    }

    /**
     * استرجاع معرف الحساب المحاسبي المرتبط بالبنك بشكل حتمي وموثوق
     */
    public function getResolvedAccountId(): ?int
    {
        if ($this->account_id) {
            return (int) $this->account_id;
        }

        if (self::count() === 1) {
            return fund_account_id('default_bank', '1101');
        }

        return null;
    }

    // الحساب المحاسبي الفرعي للبنك في شجرة الحسابات (T-36)
    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    // البنك يملك عدة دفاتر شيكات
    public function checkbooks()
    {
        return $this->hasMany(Checkbook::class);
    }

    // البنك يملك عدة شيكات مباشرة
    public function checks()
    {
        return $this->hasMany(Check::class);
    }

    // سجل تغيرات العائد والفائدة الدورية
    public function returnRates()
    {
        return $this->hasMany(BankReturnRate::class)->orderBy('effective_from', 'desc');
    }

    // العائد النشط حالياً
    public function currentReturnRate()
    {
        return $this->hasOne(BankReturnRate::class)
            ->whereDate('effective_from', '<=', now())
            ->where(function ($q) {
                $q->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', now());
            })
            ->latest('effective_from');
    }
}
