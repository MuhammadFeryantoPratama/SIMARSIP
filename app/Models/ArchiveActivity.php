<?php

namespace App\Models;

use Database\Factories\ArchiveActivityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArchiveActivity extends Model
{
    /** @use HasFactory<ArchiveActivityFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'actor_name', 'username', 'archive_id', 'archive_name', 'action'];

    public static function record(DataArsip $archive, string $action): void
    {
        $actor = auth()->user();
        if ($actor === null) {
            return;
        }

        static::create([
            'user_id' => $actor->id,
            'actor_name' => $actor->name,
            'username' => $actor->username,
            'archive_id' => $archive->id,
            'archive_name' => $archive->document_name,
            'action' => $action,
        ]);
    }
}
