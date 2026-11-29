<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    public const STATUS_TRANSITIONS = [
        'submitted' => ['under_review', 'rejected'],
        'under_review' => ['verified', 'action_taken', 'resolved', 'rejected'],
        'verified' => ['action_taken', 'resolved', 'rejected'],
        'action_taken' => ['resolved'],
        'resolved' => ['under_review', 'closed'],
        'rejected' => ['under_review', 'closed'],
        'closed' => [],
    ];

    public const CATEGORIES = [
        'Corruption and bribery',
        'Misuse of public funds',
        'Public service misconduct',
        'Healthcare',
        'Education',
        'Roads and infrastructure',
        'Security and human rights',
        'Environmental issues',
        'Electricity and water services',
        'Employment and labour concerns',
        'Electoral concerns',
        'Fraud and financial misconduct',
        'Local government issues',
        'Other public concerns',
    ];

    protected $fillable = [
        'user_id',
        'reference',
        'title',
        'category',
        'description',
        'country_code',
        'region',
        'incident_date',
        'status',
        'publication_requested',
        'tracking_secret_hash',
    ];

    protected $hidden = [
        'tracking_secret_hash',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'encrypted',
            'description' => 'encrypted',
            'incident_date' => 'date',
            'publication_requested' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(ReportEvidence::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ReportStatusHistory::class)->orderBy('created_at');
    }
}
