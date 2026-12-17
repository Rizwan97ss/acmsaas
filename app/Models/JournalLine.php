<?php

namespace App\Models;

use App\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $journal_entry_id
 * @property int $account_id
 * @property int $debit
 * @property int $credit
 */
#[Fillable(['school_id', 'journal_entry_id', 'account_id', 'debit', 'credit'])]
class JournalLine extends Model
{
    use BelongsToSchool;

    public $timestamps = false;

    protected static function booted(): void
    {
        // A line always belongs to the school of its parent, whatever school is active.
        static::creating(function (JournalLine $line): void {
            $line->school_id = (int) JournalEntry::query()->withoutGlobalScopes()->whereKey($line->journal_entry_id)->value('school_id');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'debit' => 'integer',
            'credit' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<JournalEntry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
