<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportEvidence extends Model
{
    protected $table = 'report_evidence';

    protected $fillable = [
        'storage_path',
        'mime_type',
        'size_bytes',
        'sha256',
        'status',
    ];

    protected $hidden = [
        'storage_path',
        'sha256',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}
