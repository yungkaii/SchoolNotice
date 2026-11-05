<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'content',
        'image',
        'published_at',
        'expired_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'date',
            'expired_at' => 'date',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::saving(function (Announcement $announcement) {
            if (empty($announcement->slug)) {
                $announcement->slug = static::generateUniqueSlug($announcement->title, $announcement->id);
            }
        });
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $slug = Str::slug($title);
        if (empty($slug)) {
            $slug = 'pengumuman-'.Str::random(6);
        }

        $originalSlug = $slug;
        $counter = 1;

        while (static::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$originalSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereDate('published_at', '<=', now()->toDateString())
            ->where(function ($q) {
                $q->whereNull('expired_at')
                    ->orWhereDate('expired_at', '>', now()->toDateString());
            });
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('status', 'expired')
                ->orWhere(function ($sub) {
                    $sub->where('status', 'published')
                        ->whereNotNull('expired_at')
                        ->whereDate('expired_at', '<=', now()->toDateString());
                });
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $this->scopeActive($query);
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        return $query->when($search, function ($q, $term) {
            $q->where(function ($sub) use ($term) {
                $sub->where('title', 'like', "%{$term}%")
                    ->orWhere('content', 'like', "%{$term}%");
            });
        });
    }

    public function scopeCategory(Builder $query, ?int $categoryId): Builder
    {
        return $query->when($categoryId, function ($q, $catId) {
            $q->where('category_id', $catId);
        });
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->image && Storage::disk('public')->exists($this->image)) {
                    return Storage::disk('public')->url($this->image);
                }

                return asset('images/defaults/announcement-default.svg');
            }
        );
    }

    protected function excerpt(): Attribute
    {
        return Attribute::make(
            get: fn () => Str::limit(strip_tags($this->content), 120)
        );
    }

    protected function isExpired(): Attribute
    {
        return Attribute::make(
            get: function (): bool {
                if ($this->status === 'expired') {
                    return true;
                }

                if ($this->expired_at && $this->expired_at->toDateString() <= now()->toDateString()) {
                    return true;
                }

                return false;
            }
        );
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                if ($this->status === 'draft') {
                    return 'Draf';
                }

                if ($this->is_expired) {
                    return 'Arsip';
                }

                return 'Aktif';
            }
        );
    }
}
